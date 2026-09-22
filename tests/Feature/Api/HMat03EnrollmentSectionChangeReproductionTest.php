<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Pruebas de Regresión para H-MAT-03:
 * Cambio de sección en Enrollment:
 * - H-MAT-03-A: Rechazo de traslado hacia sección inactiva (is_active = false)
 * - H-MAT-03-B: Reasignación automática de list_number (max + 1)
 * - H-MAT-03-C: Desactivación de membresías de rotación anteriores (is_active = false)
 * - Atomicidad y compatibilidad con sincronización de estado (H-MAT-02)
 */
class HMat03EnrollmentSectionChangeReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicYear $academicYear;
    private Course $course;
    private Section $sectionA;
    private Section $sectionB;
    private Section $sectionInactive;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución H-MAT-03',
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo HMAT03',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        // Sección A (Activa)
        $this->sectionA = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '9-A',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        // Sección B (Activa)
        $this->sectionB = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '9-B',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        // Sección Inactiva (is_active = false)
        $this->sectionInactive = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '9-INACTIVA',
            'capacity'         => 30,
            'is_active'        => false,
        ]);

        $this->adminUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'General',
            'email'          => 'admin.hmat03@test.com',
            'username'       => 'admin_hmat03',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);
    }

    private function createStudent(string $doc): Student
    {
        $user = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante ' . $doc,
            'last_name'      => 'Prueba',
            'email'          => strtolower($doc) . '@test.com',
            'username'       => strtolower($doc),
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $user->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        return Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);
    }

    /**
     * Caso 1: Traslado a sección inactiva debe ser rechazado con 422 y error en section_id.
     */
    public function test_h_mat_03_a_transfer_to_inactive_section_is_rejected_with_422(): void
    {
        $student = $this->createStudent('DOC-A1');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionInactive->id,
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['section_id']);
        $response->assertJsonFragment([
            'section_id' => ['No se puede transferir a una sección inactiva.'],
        ]);
    }

    /**
     * Caso 2: Matrícula permanece en la sección original después del rechazo por sección inactiva.
     */
    public function test_h_mat_03_a_enrollment_remains_in_original_section_after_rejection(): void
    {
        $student = $this->createStudent('DOC-A2');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionInactive->id,
            ]
        );

        $enrollment->refresh();
        $this->assertEquals($this->sectionA->id, $enrollment->section_id);
        $this->assertTrue($enrollment->is_active);
    }

    /**
     * Caso 3: Traslado a sección activa es permitido con 200 OK.
     */
    public function test_h_mat_03_transfer_to_active_section_is_successful(): void
    {
        $student = $this->createStudent('DOC-A3');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $response->assertOk();
        $enrollment->refresh();
        $this->assertEquals($this->sectionB->id, $enrollment->section_id);
    }

    /**
     * Caso 4: Traslado asigna nuevo list_number usando estrategia max + 1.
     */
    public function test_h_mat_03_b_transfer_assigns_new_list_number_as_max_plus_one(): void
    {
        $studentA1 = $this->createStudent('DOC-B-A1');
        $studentB1 = $this->createStudent('DOC-B-B1');
        $studentB2 = $this->createStudent('DOC-B-B2');

        // Sección A: list_number = 5
        $enrollmentA = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentA1->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 5,
            'is_active'        => true,
        ]);

        // Sección B: list_number = 1 y 2
        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentB1->id,
            'section_id'       => $this->sectionB->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentB2->id,
            'section_id'       => $this->sectionB->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 2,
            'is_active'        => true,
        ]);

        // Trasladar enrollmentA (tenía #5 en sección A) a sección B
        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollmentA->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $response->assertOk();
        $enrollmentA->refresh();

        // Debe recibir max(1, 2) + 1 = 3
        $this->assertEquals(3, $enrollmentA->list_number);
    }

    /**
     * Caso 5: Traslado no altera el list_number de otros estudiantes existentes.
     */
    public function test_h_mat_03_b_transfer_does_not_modify_list_number_of_existing_students(): void
    {
        $studentA1 = $this->createStudent('DOC-EX-A1');
        $studentA2 = $this->createStudent('DOC-EX-A2');
        $studentB1 = $this->createStudent('DOC-EX-B1');

        $enrollmentA1 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentA1->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $enrollmentA2 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentA2->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 2,
            'is_active'        => true,
        ]);

        $enrollmentB1 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentB1->id,
            'section_id'       => $this->sectionB->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        // Mover enrollmentA2 a Sección B
        $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollmentA2->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $enrollmentA1->refresh();
        $enrollmentB1->refresh();

        $this->assertEquals(1, $enrollmentA1->list_number, 'Estudiante restante en Sección A conserva su list_number');
        $this->assertEquals(1, $enrollmentB1->list_number, 'Estudiante existente en Sección B conserva su list_number');
    }

    /**
     * Caso 6: Actualización sin cambio de sección conserva list_number original.
     */
    public function test_h_mat_03_b_update_without_section_change_preserves_list_number(): void
    {
        $student = $this->createStudent('DOC-SAME-1');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 7,
            'is_active'        => true,
        ]);

        // Actualizar enviando la misma section_id y una observación
        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id'   => $this->sectionA->id,
                'observations' => 'Observación actualizada sin cambio de sección',
            ]
        );

        $response->assertOk();
        $enrollment->refresh();
        $this->assertEquals(7, $enrollment->list_number, 'list_number se conserva intacto si no cambia sección');
        $this->assertEquals('Observación actualizada sin cambio de sección', $enrollment->observations);
    }

    /**
     * Caso 7: Rotaciones activas anteriores pasan a is_active = false al cambiar de sección.
     */
    public function test_h_mat_03_c_active_rotations_are_deactivated_on_section_change(): void
    {
        $student = $this->createStudent('DOC-ROT-DEACT');

        $groupA = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Robótica 9-A',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $pivot = EnrollmentRotationGroup::create([
            'enrollment_id'     => $enrollment->id,
            'rotation_group_id' => $groupA->id,
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $response->assertOk();
        $pivot->refresh();

        $this->assertFalse($pivot->is_active, 'La membresía de rotación anterior debe quedar inactiva');
    }

    /**
     * Caso 8: Las filas del pivot enrollment_rotation_groups no se eliminan físicamente.
     */
    public function test_h_mat_03_c_pivot_rows_are_not_physically_deleted(): void
    {
        $student = $this->createStudent('DOC-ROT-HIST');

        $groupA = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Música 9-A',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $enrollment->id,
            'rotation_group_id' => $groupA->id,
            'is_active'         => true,
        ]);

        $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $this->assertEquals(
            1,
            EnrollmentRotationGroup::where('enrollment_id', $enrollment->id)->count(),
            'El registro histórico en el pivot debe conservarse físicamente'
        );
    }

    /**
     * Caso 9: El estudiante deja de ser miembro activo de la rotación anterior y no se crean grupos nuevos automáticamente.
     */
    public function test_h_mat_03_c_student_has_no_active_rotation_after_transfer_and_no_auto_assignment(): void
    {
        $student = $this->createStudent('DOC-ROT-NONE');

        $groupA = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Danza 9-A',
            'is_active'      => true,
        ]);

        // Existe un grupo en sección B, pero no debe auto-asignarse
        RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->sectionB->id,
            'name'           => 'Danza 9-B',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $enrollment->id,
            'rotation_group_id' => $groupA->id,
            'is_active'         => true,
        ]);

        $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $enrollment->refresh();

        $activeRotationsCount = $enrollment->enrollmentRotationGroups()
            ->where('is_active', true)
            ->count();

        $this->assertEquals(0, $activeRotationsCount, 'No debe tener ninguna rotación activa tras el traslado');
    }

    /**
     * Caso 10: Traslado con cambio de status respeta la invariante de sincronización de H-MAT-02.
     */
    public function test_h_mat_03_transfer_with_status_preserves_h_mat_02_sync(): void
    {
        $student = $this->createStudent('DOC-SYNC-1');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        // Traslado + status INACTIVE
        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
                'status'     => 'INACTIVE',
            ]
        );

        $response->assertOk();
        $enrollment->refresh();
        $this->assertEquals($this->sectionB->id, $enrollment->section_id);
        $this->assertEquals('INACTIVE', $enrollment->status);
        $this->assertFalse($enrollment->is_active, 'status=INACTIVE implica is_active=false');

        // Modificación a status ACTIVE en sección B
        $response2 = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status' => 'ACTIVE',
            ]
        );

        $response2->assertOk();
        $enrollment->refresh();
        $this->assertEquals('ACTIVE', $enrollment->status);
        $this->assertTrue($enrollment->is_active, 'status=ACTIVE implica is_active=true');
    }

    /**
     * Caso 11: Matrícula WITHDRAWN continúa completamente bloqueada para modificaciones.
     */
    public function test_h_mat_03_withdrawn_enrollment_cannot_change_section(): void
    {
        $student = $this->createStudent('DOC-WITHDRAWN-1');

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'WITHDRAWN',
            'list_number'      => 1,
            'is_active'        => false,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'section_id' => $this->sectionB->id,
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['enrollment']);
        $enrollment->refresh();
        $this->assertEquals($this->sectionA->id, $enrollment->section_id);
    }

    /**
     * Caso 12: Atomicidad: si una falla ocurre durante el proceso, ninguna mutación debe persistir.
     */
    public function test_h_mat_03_atomicity_transaction_rolls_back_all_changes_on_failure(): void
    {
        $student = $this->createStudent('DOC-ATOMIC-1');

        $groupA = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Artes 9-A',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $pivot = EnrollmentRotationGroup::create([
            'enrollment_id'     => $enrollment->id,
            'rotation_group_id' => $groupA->id,
            'is_active'         => true,
        ]);

        // Forzar un fallo simulado en el evento eloquent.updating del Enrollment
        Event::listen('eloquent.updating: ' . Enrollment::class, function () {
            throw new \RuntimeException('Fallo simulado para verificar atomicidad');
        });

        $service = app(EnrollmentService::class);

        try {
            $service->update($enrollment, [
                'section_id' => $this->sectionB->id,
            ]);
            $this->fail('Se esperaba una RuntimeException pero la operación continuó.');
        } catch (\RuntimeException $e) {
            $this->assertEquals('Fallo simulado para verificar atomicidad', $e->getMessage());
        }

        // Verificar que la transacción hizo rollback de todo:
        $enrollment->refresh();
        $pivot->refresh();

        $this->assertEquals(
            $this->sectionA->id,
            $enrollment->section_id,
            'La matrícula debe permanecer en Sección A tras rollback'
        );
        $this->assertEquals(
            1,
            $enrollment->list_number,
            'El list_number original debe conservarse tras rollback'
        );
        $this->assertTrue(
            $pivot->is_active,
            'La membresía de rotación debe permanecer is_active = true tras rollback'
        );
    }
}
