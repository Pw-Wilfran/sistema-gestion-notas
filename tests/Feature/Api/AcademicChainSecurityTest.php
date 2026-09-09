<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicChainSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA;
    private User $teacherUserB;
    private Teacher $teacherA;
    private Teacher $teacherB;
    private User $studentUserA;
    private Student $studentA;
    private AcademicYear $yearA;
    private AcademicYear $yearB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();
        $roleStudent = Role::where('name', 'ESTUDIANTE')->first();

        // 1. Instituciones
        $this->instA = Institution::factory()->create();
        $this->instB = Institution::factory()->create();

        // 2. Administradores
        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        // 3. Docentes
        $this->teacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA->roles()->attach($roleTeacher->id);
        $this->teacherA = Teacher::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->teacherUserA->id]);

        $this->teacherUserB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->teacherUserB->roles()->attach($roleTeacher->id);
        $this->teacherB = Teacher::factory()->create(['institution_id' => $this->instB->id, 'user_id' => $this->teacherUserB->id]);

        // 4. Estudiante
        $this->studentUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->studentUserA->roles()->attach($roleStudent->id);
        $this->studentA = Student::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->studentUserA->id]);

        // 5. Años académicos
        $gradingA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name' => 'Sistema A',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $this->yearA = AcademicYear::factory()->create([
            'institution_id' => $this->instA->id,
            'status' => 'ACTIVE',
            'grading_system_id' => $gradingA->id,
            'year' => 2026,
        ]);

        $gradingB = GradingSystem::create([
            'institution_id' => $this->instB->id,
            'name' => 'Sistema B',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $this->yearB = AcademicYear::factory()->create([
            'institution_id' => $this->instB->id,
            'status' => 'ACTIVE',
            'grading_system_id' => $gradingB->id,
            'year' => 2026,
        ]);
    }

    // ==========================================
    // 1. PRUEBAS DE COURSE (GRADO)
    // ==========================================

    public function test_admin_a_can_crud_own_courses(): void
    {
        $this->actingAs($this->adminA);

        // Create
        $response = $this->postJson('/api/courses', [
            'name' => 'Sexto A',
            'level' => 6,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);
        $response->assertCreated();
        $courseId = $response->json('data.id');

        // Show
        $this->getJson("/api/courses/{$courseId}")->assertOk();

        // Update
        $this->putJson("/api/courses/{$courseId}", ['name' => 'Sexto Modificado'])->assertOk();

        // Toggle
        $this->patchJson("/api/courses/{$courseId}/toggle")->assertOk();

        // Delete
        $this->deleteJson("/api/courses/{$courseId}")->assertOk();
    }

    public function test_admin_a_cannot_access_or_modify_course_of_institution_b(): void
    {
        $courseB = Course::factory()->create([
            'institution_id' => $this->instB->id,
            'level' => 7,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        $this->actingAs($this->adminA);

        $this->getJson("/api/courses/{$courseB->id}")->assertNotFound();
        $this->putJson("/api/courses/{$courseB->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->patchJson("/api/courses/{$courseB->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/courses/{$courseB->id}")->assertNotFound();
    }

    public function test_teacher_and_student_cannot_modify_courses(): void
    {
        $courseA = Course::factory()->create([
            'institution_id' => $this->instA->id,
            'level' => 8,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        // Docente solo lectura
        $this->actingAs($this->teacherUserA);
        $this->getJson("/api/courses/{$courseA->id}")->assertOk();
        $this->postJson('/api/courses', ['name' => 'Nuevo', 'level' => 9, 'academic_stage' => 'BASIC_SECONDARY'])->assertForbidden();
        $this->putJson("/api/courses/{$courseA->id}", ['name' => 'Modificado'])->assertForbidden();
        $this->deleteJson("/api/courses/{$courseA->id}")->assertForbidden();

        // Estudiante solo lectura
        $this->actingAs($this->studentUserA);
        $this->getJson("/api/courses/{$courseA->id}")->assertOk();
        $this->postJson('/api/courses', ['name' => 'Nuevo', 'level' => 9, 'academic_stage' => 'BASIC_SECONDARY'])->assertForbidden();
    }

    // ==========================================
    // 2. PRUEBAS DE SECTION (SECCIÓN)
    // ==========================================

    public function test_admin_a_cannot_create_section_with_course_or_year_from_institution_b(): void
    {
        $courseB = Course::factory()->create([
            'institution_id' => $this->instB->id,
            'level' => 6,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);
        $courseA = Course::factory()->create([
            'institution_id' => $this->instA->id,
            'level' => 6,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        $this->actingAs($this->adminA);

        // Intento con course_id de B
        $this->postJson('/api/sections', [
            'course_id' => $courseB->id,
            'academic_year_id' => $this->yearA->id,
            'name' => '6-1',
            'capacity' => 30,
            'shift' => 'MORNING',
        ])->assertUnprocessable()->assertJsonValidationErrors(['course_id']);

        // Intento con academic_year_id de B
        $this->postJson('/api/sections', [
            'course_id' => $courseA->id,
            'academic_year_id' => $this->yearB->id,
            'name' => '6-1',
            'capacity' => 30,
            'shift' => 'MORNING',
        ])->assertUnprocessable()->assertJsonValidationErrors(['academic_year_id']);
    }

    public function test_admin_a_cannot_access_or_modify_section_of_institution_b(): void
    {
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 7, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create([
            'institution_id' => $this->instB->id,
            'course_id' => $courseB->id,
            'academic_year_id' => $this->yearB->id,
        ]);

        $this->actingAs($this->adminA);

        $this->getJson("/api/sections/{$sectionB->id}")->assertNotFound();
        $this->putJson("/api/sections/{$sectionB->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->patchJson("/api/sections/{$sectionB->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/sections/{$sectionB->id}")->assertNotFound();
    }

    public function test_section_deletion_blocked_if_has_assignments_or_rotation_groups(): void
    {
        $courseA = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create([
            'institution_id' => $this->instA->id,
            'course_id' => $courseA->id,
            'academic_year_id' => $this->yearA->id,
        ]);
        $subjectA = Subject::factory()->create(['institution_id' => $this->instA->id]);
        $courseSubjectA = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id' => $courseA->id,
            'subject_id' => $subjectA->id,
            'is_active' => true,
        ]);

        // 1. Crear asignación académica en la sección
        AcademicAssignment::create([
            'institution_id' => $this->instA->id,
            'teacher_id' => $this->teacherA->id,
            'course_subject_id' => $courseSubjectA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id' => $sectionA->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA);

        // Intento de borrado con asignaciones activas -> 422
        $response = $this->deleteJson("/api/sections/{$sectionA->id}");
        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'No se puede eliminar una sección con asignaciones académicas activas.']);
    }

    // ==========================================
    // 3. PRUEBAS DE ACADEMIC ASSIGNMENT
    // ==========================================

    public function test_admin_a_accessing_assignment_of_institution_b_returns_404(): void
    {
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $this->yearB->id]);
        $subjectB = Subject::factory()->create(['institution_id' => $this->instB->id]);
        $courseSubjectB = CourseSubject::create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'subject_id' => $subjectB->id, 'is_active' => true]);

        $assignmentB = AcademicAssignment::create([
            'institution_id' => $this->instB->id,
            'teacher_id' => $this->teacherB->id,
            'course_subject_id' => $courseSubjectB->id,
            'academic_year_id' => $this->yearB->id,
            'section_id' => $sectionB->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA);

        // Show, update, destroy de asignación B por Admin A -> 404
        $this->getJson("/api/assignments/{$assignmentB->id}")->assertNotFound();
        $this->putJson("/api/assignments/{$assignmentB->id}", ['teacher_id' => $this->teacherA->id])->assertNotFound();
        $this->deleteJson("/api/assignments/{$assignmentB->id}")->assertNotFound();
    }

    public function test_assignment_catalog_with_foreign_academic_year_returns_404(): void
    {
        $this->actingAs($this->adminA);

        // Admin A consultando catálogo del año B -> 404
        $this->getJson("/api/academic-years/{$this->yearB->id}/assignment-catalogs")->assertNotFound();

        // Admin A consultando su propio catálogo -> 200 OK
        $this->getJson("/api/academic-years/{$this->yearA->id}/assignment-catalogs")->assertOk();
    }

    // ==========================================
    // 4. PRUEBAS DE ROTATION GROUP (GRUPOS DE ROTACIÓN)
    // ==========================================

    public function test_admin_a_cannot_create_rotation_group_with_section_from_institution_b(): void
    {
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $this->yearB->id]);

        $this->actingAs($this->adminA);

        $response = $this->postJson('/api/rotation-groups', [
            'section_id' => $sectionB->id,
            'name' => 'Grupo Cross Tenant',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['section_id']);
    }

    public function test_admin_a_cannot_access_rotation_group_of_institution_b(): void
    {
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $this->yearB->id]);
        $groupB = RotationGroup::create([
            'institution_id' => $this->instB->id,
            'section_id' => $sectionB->id,
            'name' => 'Grupo B',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA);

        $this->getJson("/api/rotation-groups/{$groupB->id}")->assertNotFound();
        $this->putJson("/api/rotation-groups/{$groupB->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->patchJson("/api/rotation-groups/{$groupB->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/rotation-groups/{$groupB->id}")->assertNotFound();
    }

    public function test_sync_group_students_rejects_foreign_or_invalid_enrollments(): void
    {
        $courseA = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $this->instA->id, 'course_id' => $courseA->id, 'academic_year_id' => $this->yearA->id]);
        $groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id' => $sectionA->id,
            'name' => 'Grupo A1',
            'is_active' => true,
        ]);

        // Matrícula legítima en A
        $enrollmentA = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA->id,
            'section_id' => $sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => now(),
            'is_active' => true,
        ]);

        // Matrícula ajena en B
        $studentUserB = User::factory()->create(['institution_id' => $this->instB->id]);
        $studentB = Student::factory()->create(['institution_id' => $this->instB->id, 'user_id' => $studentUserB->id]);
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $this->yearB->id]);
        $enrollmentB = Enrollment::create([
            'institution_id' => $this->instB->id,
            'student_id' => $studentB->id,
            'section_id' => $sectionB->id,
            'academic_year_id' => $this->yearB->id,
            'status' => 'ACTIVE',
            'enrollment_date' => now(),
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA);

        // 1. Intento de inyectar la matrícula de B en el grupo de A -> 422
        $resCross = $this->postJson("/api/rotation-groups/{$groupA->id}/students/sync", [
            'enrollment_ids' => [$enrollmentB->id],
        ]);
        $resCross->assertStatus(422)
            ->assertJsonFragment(['message' => 'Algunos estudiantes enviados no pertenecen a la sección y año de este grupo o no están activos.']);

        // Asegurar que NO se insertó en la base de datos
        $this->assertDatabaseMissing('enrollment_rotation_groups', [
            'rotation_group_id' => $groupA->id,
            'enrollment_id' => $enrollmentB->id,
        ]);

        // 2. Sincronización legítima con la matrícula de A -> 200 OK
        $resOk = $this->postJson("/api/rotation-groups/{$groupA->id}/students/sync", [
            'enrollment_ids' => [$enrollmentA->id],
        ]);
        $resOk->assertOk();

        $this->assertDatabaseHas('enrollment_rotation_groups', [
            'rotation_group_id' => $groupA->id,
            'enrollment_id' => $enrollmentA->id,
            'is_active' => true,
        ]);
    }

    public function test_rotation_group_subject_store_rejects_foreign_course_subject(): void
    {
        $courseA = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $this->instA->id, 'course_id' => $courseA->id, 'academic_year_id' => $this->yearA->id]);
        $groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id' => $sectionA->id,
            'name' => 'Grupo A1',
            'is_active' => true,
        ]);

        // Materia de B
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $subjectB = Subject::factory()->create(['institution_id' => $this->instB->id]);
        $courseSubjectB = CourseSubject::create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'subject_id' => $subjectB->id, 'is_active' => true]);

        $this->actingAs($this->adminA);

        // Intento de asociar materia de B al grupo de A -> 422
        $res = $this->postJson("/api/rotation-groups/{$groupA->id}/subjects", [
            'course_subject_id' => $courseSubjectB->id,
            'rotation_order' => 1,
        ]);
        $res->assertUnprocessable();
    }

    public function test_rotation_group_deletion_blocked_if_has_dependencies(): void
    {
        $courseA = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $this->instA->id, 'course_id' => $courseA->id, 'academic_year_id' => $this->yearA->id]);
        $groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id' => $sectionA->id,
            'name' => 'Grupo Con Alumnos',
            'is_active' => true,
        ]);

        $enrollmentA = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA->id,
            'section_id' => $sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => now(),
            'is_active' => true,
        ]);

        EnrollmentRotationGroup::create([
            'rotation_group_id' => $groupA->id,
            'enrollment_id' => $enrollmentA->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA);

        // Eliminación con alumnos inscritos -> 422
        $res = $this->deleteJson("/api/rotation-groups/{$groupA->id}");
        $res->assertStatus(422)
            ->assertJsonFragment(['message' => 'No se puede eliminar un grupo de rotación con estudiantes asignados.']);
    }

    public function test_docente_cannot_perform_rotation_group_administrative_operations(): void
    {
        $courseA = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $this->instA->id, 'course_id' => $courseA->id, 'academic_year_id' => $this->yearA->id]);
        $groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id' => $sectionA->id,
            'name' => 'Grupo A1',
            'is_active' => true,
        ]);

        $this->actingAs($this->teacherUserA);

        // Docente no puede crear, modificar, borrar ni sincronizar grupos
        $this->postJson('/api/rotation-groups', ['section_id' => $sectionA->id, 'name' => 'Grupo Docente'])->assertForbidden();
        $this->putJson("/api/rotation-groups/{$groupA->id}", ['name' => 'Modificado'])->assertForbidden();
        $this->deleteJson("/api/rotation-groups/{$groupA->id}")->assertForbidden();
        $this->postJson("/api/rotation-groups/{$groupA->id}/students/sync", ['enrollment_ids' => []])->assertForbidden();
    }
}
