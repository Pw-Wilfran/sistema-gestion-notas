<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicStage;
use App\Enums\SectionShift;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TEST DE REGRESIÓN - HALLAZGO H-AÑO-02
 *
 * Objetivo: Validar la protección contra UPDATE, TOGGLE y DELETE sobre
 * Secciones pertenecientes a un año académico con status = CLOSED,
 * preservando a la vez el comportamiento normal en años no cerrados (ACTIVE/INACTIVE).
 */
class HAno02SectionClosedYearReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicYear $closedYear;
    private AcademicYear $activeYear;
    private Course $course;
    private Section $closedSection;
    private Section $activeSection;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución H-AÑO-02 Test',
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo Test',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        // Año académico cerrado (histórico)
        $this->closedYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        // Año académico activo (vigente)
        $this->activeYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno Grado',
            'level'          => 9,
            'academic_stage' => AcademicStage::ACADEMIC,
            'is_active'      => true,
        ]);

        // Sección en año cerrado
        $this->closedSection = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->closedYear->id,
            'name'             => '9-A',
            'classroom'        => 'Aula Histórica 101',
            'capacity'         => 30,
            'shift'            => SectionShift::MORNING,
            'is_active'        => true,
        ]);

        // Sección en año activo
        $this->activeSection = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->activeYear->id,
            'name'             => '9-A',
            'classroom'        => 'Aula 201',
            'capacity'         => 35,
            'shift'            => SectionShift::MORNING,
            'is_active'        => true,
        ]);

        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
        ]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole->id);
        }
    }

    /**
     * 1. UPDATE en año CLOSED: Debe ser rechazado y mantener todos los campos intactos.
     */
    public function test_updating_section_in_closed_year_is_forbidden(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/sections/{$this->closedSection->id}", [
                'name'             => '9-A-Mod',
                'classroom'        => 'Aula Alterada 999',
                'capacity'         => 45,
                'shift'            => 'AFTERNOON',
                'academic_program' => 'Programa Modificado',
                'is_active'        => false,
            ]);

        $response->assertForbidden();

        // Verificar que la sección no sufrió cambios en BD
        $this->closedSection->refresh();
        $this->assertEquals('9-A', $this->closedSection->name);
        $this->assertEquals('Aula Histórica 101', $this->closedSection->classroom);
        $this->assertEquals(30, $this->closedSection->capacity);
        $this->assertEquals(SectionShift::MORNING, $this->closedSection->shift);
        $this->assertTrue($this->closedSection->is_active);
    }

    /**
     * 2. TOGGLE en año CLOSED: Debe ser rechazado y no alterar is_active.
     */
    public function test_toggling_section_in_closed_year_is_forbidden(): void
    {
        $this->assertTrue($this->closedSection->is_active);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/sections/{$this->closedSection->id}/toggle");

        $response->assertForbidden();

        $this->closedSection->refresh();
        $this->assertTrue($this->closedSection->is_active);
    }

    /**
     * 3. DELETE de sección vacía en año CLOSED: Debe ser rechazado por política de año cerrado
     * y el registro debe continuar existiendo.
     */
    public function test_deleting_empty_section_in_closed_year_is_forbidden(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/sections/{$this->closedSection->id}");

        $response->assertForbidden();

        // El registro sigue existiendo
        $this->assertDatabaseHas('sections', ['id' => $this->closedSection->id]);
    }

    /**
     * 4. DELETE de sección con matrícula en año CLOSED: Debe ser rechazado por año cerrado (403),
     * impidiendo cualquier eliminación independientemente de las matrículas.
     */
    public function test_deleting_section_with_enrollment_in_closed_year_is_forbidden(): void
    {
        $studentUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => '1000000001',
            'is_active'      => true,
        ]);

        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->closedSection->id,
            'academic_year_id' => $this->closedYear->id,
            'status'           => 'CLOSED',
            'enrollment_date'  => '2024-02-01',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/sections/{$this->closedSection->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('sections', ['id' => $this->closedSection->id]);
    }

    /**
     * 5. DELETE de sección con asignación académica en año CLOSED: Debe ser rechazado por año cerrado (403).
     */
    public function test_deleting_section_with_assignment_in_closed_year_is_forbidden(): void
    {
        $teacherUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '99999999',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas y Ciencias',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT01',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'teacher_id'       => $teacher->id,
            'course_subject_id'=> $courseSubject->id,
            'academic_year_id' => $this->closedYear->id,
            'section_id'       => $this->closedSection->id,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/sections/{$this->closedSection->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('sections', ['id' => $this->closedSection->id]);
    }

    /**
     * 6. Regresión: En un año que NO está CLOSED (ACTIVE), UPDATE continúa funcionando con normalidad.
     */
    public function test_updating_section_in_active_year_works_normally(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/sections/{$this->activeSection->id}", [
                'name'      => '9-B',
                'classroom' => 'Aula 202',
                'capacity'  => 40,
                'shift'     => 'AFTERNOON',
            ]);

        $response->assertOk();

        $this->activeSection->refresh();
        $this->assertEquals('9-B', $this->activeSection->name);
        $this->assertEquals('Aula 202', $this->activeSection->classroom);
        $this->assertEquals(40, $this->activeSection->capacity);
    }

    /**
     * 7. Regresión: En un año que NO está CLOSED (ACTIVE), TOGGLE continúa funcionando con normalidad.
     */
    public function test_toggling_section_in_active_year_works_normally(): void
    {
        $this->assertTrue($this->activeSection->is_active);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/sections/{$this->activeSection->id}/toggle");

        $response->assertOk();

        $this->activeSection->refresh();
        $this->assertFalse($this->activeSection->is_active);
    }

    /**
     * 8. Regresión: En un año que NO está CLOSED (ACTIVE), DELETE de sección vacía funciona con 200 OK.
     */
    public function test_deleting_empty_section_in_active_year_works_normally(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/sections/{$this->activeSection->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('sections', ['id' => $this->activeSection->id]);
    }

    /**
     * 9. Regresión: En un año que NO está CLOSED (ACTIVE), DELETE con matrículas se rechaza con 422
     * por integridad relacional (protección existente no rota).
     */
    public function test_deleting_section_with_enrollment_in_active_year_rejected_with_422(): void
    {
        $studentUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => '2000000002',
            'is_active'      => true,
        ]);

        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->activeSection->id,
            'academic_year_id' => $this->activeYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/sections/{$this->activeSection->id}");

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'No se puede eliminar una sección con estudiantes matriculados.',
        ]);

        $this->assertDatabaseHas('sections', ['id' => $this->activeSection->id]);
    }
}
