<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\Enrollment;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\User;
use App\Models\Role;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ResultAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    /**
     * Helper para crear un entorno institucional completo y coherente.
     */
    private function createInstitutionEnvironment(string $suffix = 'A'): array
    {
        $institution = Institution::create([
            'name'      => "Colegio Test {$suffix}",
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => "Tradicional {$suffix}",
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'B',
            'min_score'         => 0.0,
            'max_score'         => 2.99,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Aprobado',
            'abbreviation'      => 'A',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => "2026-{$suffix}",
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-12-31',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $period = Period::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 100,
            'start_date'       => '2026-01-01',
            'end_date'         => '2026-03-31',
            'status'           => 'CLOSED', // Requerido para permitir cálculo de FinalResult
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name'           => "Grado 10 {$suffix}",
            'level'          => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $academicYear->id,
            'course_id'        => $course->id,
            'name'             => "10-A-{$suffix}",
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => "Ciencias {$suffix}",
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'name'           => "Matemáticas {$suffix}",
            'code'           => "MAT-{$suffix}",
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        // Usuario Administrador
        $adminUser = User::factory()->create(['institution_id' => $institution->id]);
        $adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        // Docente Titular (con asignación académica en la sección)
        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => "DOC_T_{$suffix}",
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $academicYear->id,
            'section_id'        => $section->id,
            'course_subject_id' => $courseSubject->id,
            'teacher_id'        => $teacher->id,
            'is_active'         => true,
        ]);

        // Docente sin asignación en la sección
        $otherTeacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $otherTeacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $otherTeacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $otherTeacherUser->id,
            'document'       => "DOC_OT_{$suffix}",
            'is_active'      => true,
        ]);

        // Estudiante Principal (A)
        $studentUser = User::factory()->create(['institution_id' => $institution->id]);
        $studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $studentUser->id,
            'document'       => "DOC_S1_{$suffix}",
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'enrollment_date'  => '2026-01-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // Resultados para el estudiante A
        PeriodResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'period_id'         => $period->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        $fsr = FinalSubjectResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 4.5,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        $finalResult = FinalResult::create([
            'institution_id'   => $institution->id,
            'enrollment_id'    => $enrollment->id,
            'final_average'    => 4.5,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        // Acudiente Vinculado al Estudiante A
        $guardianUser = User::factory()->create(['institution_id' => $institution->id]);
        $guardianUser->roles()->attach(Role::where('name', 'ACUDIENTE')->first()->id);
        $guardian = Guardian::create([
            'institution_id' => $institution->id,
            'user_id'        => $guardianUser->id,
            'document'       => "DOC_G1_{$suffix}",
            'is_active'      => true,
        ]);
        $guardian->students()->attach($student->id, ['is_primary' => true, 'is_active' => true]);

        // Estudiante Secundario (B) de la misma sección
        $studentUserB = User::factory()->create(['institution_id' => $institution->id]);
        $studentUserB->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $studentB = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $studentUserB->id,
            'document'       => "DOC_S2_{$suffix}",
            'is_active'      => true,
        ]);

        $enrollmentB = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $studentB->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'enrollment_date'  => '2026-01-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentB->id,
            'course_subject_id' => $courseSubject->id,
            'period_id'         => $period->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalSubjectResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentB->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 3.8,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        // Acudiente NO Vinculado al Estudiante A (vinculado a B)
        $guardianUserB = User::factory()->create(['institution_id' => $institution->id]);
        $guardianUserB->roles()->attach(Role::where('name', 'ACUDIENTE')->first()->id);
        $guardianB = Guardian::create([
            'institution_id' => $institution->id,
            'user_id'        => $guardianUserB->id,
            'document'       => "DOC_G2_{$suffix}",
            'is_active'      => true,
        ]);
        $guardianB->students()->attach($studentB->id, ['is_primary' => true, 'is_active' => true]);

        return compact(
            'institution', 'academicYear', 'period', 'course', 'section', 'courseSubject',
            'adminUser', 'teacherUser', 'otherTeacherUser', 'studentUser', 'studentUserB',
            'guardianUser', 'guardianUserB', 'enrollment', 'enrollmentB', 'student', 'studentB'
        );
    }

    // =========================================================================
    // GRUPO 1: CONSULTA INDIVIDUAL (GET /api/results/final/{enrollment})
    // =========================================================================

    /**
     * 1. Administrador puede consultar resultado individual dentro de su institución.
     */
    public function test_admin_can_view_individual_final_result_within_same_institution(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'student',
                'section',
                'final' => ['average', 'status', 'ranking_position', 'is_promoted'],
                'subjects',
            ]
        ]);
    }

    /**
     * 2. Docente con asignación puede consultar resultado individual.
     */
    public function test_teacher_with_assignment_can_view_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(200);
        $this->assertEquals(4.5, (float) $response->json('data.final.average'));
    }

    /**
     * 3. Docente sin asignación recibe 403.
     */
    public function test_teacher_without_assignment_is_forbidden_to_view_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['otherTeacherUser']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(403);
    }

    /**
     * 4. Estudiante puede consultar su propio resultado.
     * [REPRODUCE H-RES-02: En código actual falla con 403 porque ResultPolicy no contempla estudiante]
     */
    public function test_student_can_view_own_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['studentUser']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(200);
        $this->assertEquals(4.5, (float) $response->json('data.final.average'));
    }

    /**
     * 5. Estudiante no puede consultar el resultado de otro estudiante.
     */
    public function test_student_cannot_view_other_student_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        // Estudiante B intenta consultar la matrícula del Estudiante A
        Sanctum::actingAs($env['studentUserB']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(403);
    }

    /**
     * 6. Acudiente puede consultar el resultado de un estudiante vinculado.
     * [REPRODUCE H-RES-02: En código actual falla con 403 porque ResultPolicy no contempla acudiente]
     */
    public function test_guardian_can_view_linked_student_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['guardianUser']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(200);
        $this->assertEquals(4.5, (float) $response->json('data.final.average'));
    }

    /**
     * 7. Acudiente no puede consultar el resultado de un estudiante no vinculado.
     */
    public function test_guardian_cannot_view_unlinked_student_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        // Acudiente B (vinculado a Estudiante B) intenta consultar Estudiante A
        Sanctum::actingAs($env['guardianUserB']);

        $response = $this->getJson("/api/results/final/{$env['enrollment']->id}");

        $response->assertStatus(403);
    }

    /**
     * 8. Usuario de otra institución no puede consultar el resultado.
     */
    public function test_user_from_different_institution_cannot_view_individual_final_result(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        // Admin de institución B intenta consultar matrícula de institución A
        Sanctum::actingAs($envB['adminUser']);

        $response = $this->getJson("/api/results/final/{$envA['enrollment']->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Usuario de otra institución debe ser denegado con 403 o 404 (recibido {$response->status()})"
        );
    }

    // =========================================================================
    // GRUPO 2: CÁLCULO INDIVIDUAL (POST /api/final-results/calculate)
    // =========================================================================

    /**
     * 9. Administrador puede calcular resultado individual dentro de su institución.
     */
    public function test_admin_can_calculate_individual_final_result_within_same_institution(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $response->assertStatus(200);
    }

    /**
     * 10. Docente con asignación puede calcular resultado individual.
     * [REPRODUCE H-RES-02: En código actual falla con 403 en RouteMiddleware porque la ruta solo tiene ADMINISTRADOR]
     */
    public function test_teacher_with_assignment_can_calculate_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $response->assertStatus(200);
    }

    /**
     * 11. Docente sin asignación recibe 403 (o 422 debido al catch general de FinalResultController).
     */
    public function test_teacher_without_assignment_is_forbidden_to_calculate_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['otherTeacherUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente sin asignación debe ser denegado con 403 o 422 (recibido {$response->status()})"
        );
        $response->assertJsonFragment(['message' => 'No tienes asignación en la sección de este estudiante.']);
    }

    /**
     * 12. Estudiante recibe 403.
     */
    public function test_student_is_forbidden_to_calculate_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['studentUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $response->assertStatus(403);
    }

    /**
     * 13. Acudiente recibe 403.
     */
    public function test_guardian_is_forbidden_to_calculate_individual_final_result(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['guardianUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $response->assertStatus(403);
    }

    /**
     * 14. Docente de otra institución no puede calcular el resultado de una matrícula ajena.
     */
    public function test_teacher_from_different_institution_cannot_calculate_individual_final_result(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        Sanctum::actingAs($envB['teacherUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $envA['enrollment']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404, 422]),
            "Docente de otra institución debe ser denegado con 403, 404 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    /**
     * 15. Administrador de otra institución no puede calcular el resultado de una matrícula ajena.
     */
    public function test_admin_from_different_institution_cannot_calculate_individual_final_result(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        Sanctum::actingAs($envB['adminUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $envA['enrollment']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404, 422]),
            "Admin de otra institución debe ser denegado con 403, 404 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    // =========================================================================
    // GRUPO 3: CÁLCULO POR SECCIÓN (POST /api/sections/{section}/calculate-final-results)
    // =========================================================================

    /**
     * 16. Administrador puede calcular una sección de su institución.
     */
    public function test_admin_can_calculate_section_final_results_within_same_institution(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results");

        $response->assertStatus(200);
    }

    /**
     * 17. Administrador de otra institución recibe 403, 404 o 422 al intentar calcular una sección ajena.
     */
    public function test_admin_from_different_institution_is_forbidden_to_calculate_other_institution_section(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        Sanctum::actingAs($envB['adminUser']);

        $response = $this->postJson("/api/sections/{$envA['section']->id}/calculate-final-results");

        $this->assertTrue(
            in_array($response->status(), [403, 404, 422]),
            "Admin de otra institución debe ser denegado con 403, 404 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    /**
     * 18. Docente con asignación puede calcular la sección.
     */
    public function test_teacher_with_assignment_can_calculate_section_final_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results");

        $response->assertStatus(200);
    }

    /**
     * 19. Docente sin asignación recibe 403 (o 422).
     */
    public function test_teacher_without_assignment_is_forbidden_to_calculate_section_final_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['otherTeacherUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results");

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente sin asignación debe ser denegado con 403 o 422 (recibido {$response->status()})"
        );
        $response->assertJsonFragment(['message' => 'No tienes permiso para calcular resultados de esta sección.']);
    }

    /**
     * 20. Estudiante recibe 403.
     */
    public function test_student_is_forbidden_to_calculate_section_final_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['studentUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results");

        $response->assertStatus(403);
    }

    /**
     * 21. Acudiente recibe 403.
     */
    public function test_guardian_is_forbidden_to_calculate_section_final_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['guardianUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results");

        $response->assertStatus(403);
    }

    // =========================================================================
    // GRUPO 4: POLÍTICA DIRECTA (ResultPolicy unit checks)
    // =========================================================================

    /**
     * 22. Verificación directa de ResultPolicy::calculateSection.
     */
    public function test_result_policy_calculate_section_enforces_tenant_and_assignment(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');
        $policy = app(\App\Policies\ResultPolicy::class);

        // Admin mismo tenant -> true
        $this->assertTrue($policy->calculateSection($envA['adminUser'], $envA['section']));

        // Admin otro tenant -> false
        $this->assertFalse($policy->calculateSection($envB['adminUser'], $envA['section']));

        // Docente con asignación -> true
        $this->assertTrue($policy->calculateSection($envA['teacherUser'], $envA['section']));

        // Docente sin asignación -> false
        $this->assertFalse($policy->calculateSection($envA['otherTeacherUser'], $envA['section']));

        // Estudiante -> false
        $this->assertFalse($policy->calculateSection($envA['studentUser'], $envA['section']));

        // Acudiente -> false
        $this->assertFalse($policy->calculateSection($envA['guardianUser'], $envA['section']));
    }

    /**
     * 23. Verificación directa de ResultPolicy::viewEnrollmentResults.
     */
    public function test_result_policy_view_enrollment_results_enforces_roles_and_tenant(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');
        $policy = app(\App\Policies\ResultPolicy::class);

        // Estudiante propio -> true
        $this->assertTrue($policy->viewEnrollmentResults($envA['studentUser'], $envA['enrollment']));

        // Estudiante ajeno -> false
        $this->assertFalse($policy->viewEnrollmentResults($envA['studentUserB'], $envA['enrollment']));

        // Acudiente vinculado -> true
        $this->assertTrue($policy->viewEnrollmentResults($envA['guardianUser'], $envA['enrollment']));

        // Acudiente no vinculado -> false
        $this->assertFalse($policy->viewEnrollmentResults($envA['guardianUserB'], $envA['enrollment']));

        // Admin mismo tenant -> true
        $this->assertTrue($policy->viewEnrollmentResults($envA['adminUser'], $envA['enrollment']));

        // Admin otro tenant -> false
        $this->assertFalse($policy->viewEnrollmentResults($envB['adminUser'], $envA['enrollment']));
    }

    // =========================================================================
    // GRUPO 5: CÁLCULO POR AÑO ACADÉMICO (FinalResult) - H-RES-03
    // =========================================================================

    /**
     * 24. Docente NO puede calcular el año académico completo de FinalResult.
     * [REPRODUCE H-RES-03: En código actual falla porque FinalResultController no valida isAdmin en academic_year_id]
     */
    public function test_teacher_is_forbidden_to_calculate_entire_academic_year_final_results_via_calculate_endpoint(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente debe ser denegado para calcular año académico completo (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "El cálculo de año académico no debe ser exitoso para un docente");
    }

    /**
     * 25. Administrador puede calcular año académico completo de FinalResult dentro de su institución.
     */
    public function test_admin_can_calculate_entire_academic_year_final_results_within_same_institution(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Resultados finales calculados para el año académico.', $response->json('message'));
    }

    /**
     * 26. Administrador de otra institución no puede calcular año académico ajeno de FinalResult.
     */
    public function test_admin_from_different_institution_cannot_calculate_academic_year_final_results(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        Sanctum::actingAs($envB['adminUser']);

        $response = $this->postJson('/api/final-results/calculate', [
            'academic_year_id' => $envA['academicYear']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404, 422]),
            "Admin de otra institución debe ser denegado con 403, 404 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    // =========================================================================
    // GRUPO 6: AUTORIZACIÓN FINAL SUBJECT RESULTS (H-RES-03)
    // =========================================================================

    /**
     * 27. Docente con asignación puede calcular FinalSubjectResult individual.
     * [REPRODUCE H-RES-03: En código actual falla con 403 por RoleMiddleware en routes/api.php que solo tiene ADMINISTRADOR]
     */
    public function test_teacher_with_assignment_can_calculate_individual_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson('/api/final-subject-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Resultados finales calculados para el estudiante.', $response->json('message'));
    }

    /**
     * 28. Docente sin asignación en la sección no puede calcular FinalSubjectResult individual.
     */
    public function test_teacher_without_assignment_is_forbidden_to_calculate_individual_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['otherTeacherUser']);

        $response = $this->postJson('/api/final-subject-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente sin asignación debe ser denegado con 403 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    /**
     * 29. Estudiante y acudiente no pueden calcular FinalSubjectResult.
     */
    public function test_student_and_guardian_are_forbidden_to_calculate_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        // Estudiante
        Sanctum::actingAs($env['studentUser']);
        $respStudent = $this->postJson('/api/final-subject-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);
        $respStudent->assertStatus(403);

        // Acudiente
        Sanctum::actingAs($env['guardianUser']);
        $respGuardian = $this->postJson('/api/final-subject-results/calculate', [
            'enrollment_id' => $env['enrollment']->id,
        ]);
        $respGuardian->assertStatus(403);
    }

    /**
     * 30. Docente NO puede calcular el año académico completo de FinalSubjectResult.
     * [REPRODUCE H-RES-03: Cuando la ruta permita docentes, no debe permitir academic_year_id]
     */
    public function test_teacher_is_forbidden_to_calculate_entire_academic_year_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson('/api/final-subject-results/calculate', [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente debe ser denegado para calcular año académico de materias (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "El cálculo de año académico no debe ser exitoso para un docente");
    }

    /**
     * 31. Administrador puede calcular año académico completo de FinalSubjectResult dentro de su institución.
     */
    public function test_admin_can_calculate_entire_academic_year_final_subject_results_within_same_institution(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->postJson('/api/final-subject-results/calculate', [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Resultados finales calculados para el año académico.', $response->json('message'));
    }

    /**
     * 32. Administrador de otra institución no puede calcular año académico ajeno de FinalSubjectResult.
     */
    public function test_admin_from_different_institution_cannot_calculate_academic_year_final_subject_results(): void
    {
        $envA = $this->createInstitutionEnvironment('A');
        $envB = $this->createInstitutionEnvironment('B');

        Sanctum::actingAs($envB['adminUser']);

        $response = $this->postJson('/api/final-subject-results/calculate', [
            'academic_year_id' => $envA['academicYear']->id,
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404, 422]),
            "Admin de otra institución debe ser denegado con 403, 404 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    /**
     * 33. Docente con asignación puede calcular FinalSubjectResult por sección.
     */
    public function test_teacher_with_assignment_can_calculate_section_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['teacherUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-subject-results");

        $response->assertStatus(200);
        $this->assertEquals('Resultados finales calculados para la sección.', $response->json('message'));
    }

    /**
     * 34. Docente sin asignación no puede calcular FinalSubjectResult por sección.
     */
    public function test_teacher_without_assignment_is_forbidden_to_calculate_section_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['otherTeacherUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-subject-results");

        $this->assertTrue(
            in_array($response->status(), [403, 422]),
            "Docente sin asignación debe ser denegado con 403 o 422 (recibido {$response->status()})"
        );
        $this->assertFalse($response->isSuccessful(), "La operación no debe ser exitosa");
    }

    // =========================================================================
    // GRUPO 7: PRECEDENCIA DE PARÁMETROS (PASO 2)
    // =========================================================================

    /**
     * 35. Demostración de precedencia: enviar academic_year_id en body a endpoint de sección de FinalResult.
     */
    public function test_precedence_section_endpoint_with_academic_year_in_body_for_final_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        // Llamar a endpoint de SECCIÓN pero enviando academic_year_id en el body
        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-results", [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $actualMessage = $response->json('message');

        $this->assertEquals(
            'Resultados finales y ranking calculados para la sección.',
            $actualMessage,
            "El endpoint de sección debe calcular la sección, no ser secuestrado por academic_year_id en el body (respondió: '{$actualMessage}')"
        );
    }

    /**
     * 36. Demostración de precedencia: enviar academic_year_id en body a endpoint de sección de FinalSubjectResult.
     */
    public function test_precedence_section_endpoint_with_academic_year_in_body_for_final_subject_results(): void
    {
        $env = $this->createInstitutionEnvironment('A');

        Sanctum::actingAs($env['adminUser']);

        $response = $this->postJson("/api/sections/{$env['section']->id}/calculate-final-subject-results", [
            'academic_year_id' => $env['academicYear']->id,
        ]);

        $actualMessage = $response->json('message');

        $this->assertEquals(
            'Resultados finales calculados para la sección.',
            $actualMessage,
            "El endpoint de sección debe calcular la sección, no ser secuestrado por academic_year_id en el body (respondió: '{$actualMessage}')"
        );
    }
}
