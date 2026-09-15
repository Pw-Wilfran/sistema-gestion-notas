<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\AcademicYear;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Models\Grade;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Services\PeriodClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class H4PeriodClosingRecoveryResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAcademicEnvironment(string $instName = 'Colegio H4'): array
    {
        $institution = Institution::create(['name' => $instName, 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => 'Sistema 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'BAJO',
            'min_score'         => 0.0,
            'max_score'         => 2.99,
            'is_passing'        => false,
        ]);
        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'BASICO',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'is_passing'        => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => '2026',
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
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name'           => 'Grado 10',
            'level'          => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $academicYear->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT-10',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser->roles()->attach(2); // DOCENTE

        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC-TEACHER-H4-' . uniqid(),
            'is_active'      => true,
        ]);

        $adminUser = User::factory()->create(['institution_id' => $institution->id]);
        $adminUser->roles()->attach(1); // ADMINISTRADOR

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $academicYear->id,
            'course_subject_id' => $courseSubject->id,
            'section_id'        => $section->id,
            'teacher_id'        => $teacher->id,
            'is_active'         => true,
        ]);

        $activity = Activity::create([
            'institution_id'   => $institution->id,
            'assignment_id'    => $assignment->id,
            'period_id'        => $period->id,
            'name'             => 'Examen Parcial',
            'type'             => 'INDIVIDUAL_TASK',
            'max_score'        => 5.0,
            'percentage'       => 100,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        $stdUser = User::factory()->create(['institution_id' => $institution->id]);
        $student = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $stdUser->id,
            'document'       => 'DOC-STD-H4-' . uniqid(),
            'student_code'   => 'COD-STD-H4-' . uniqid(),
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $student->id,
            'course_id'        => $course->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'enrollment_date'  => '2026-01-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // Calificar con 2.0 (reprobado)
        Grade::create([
            'institution_id' => $institution->id,
            'enrollment_id'  => $enrollment->id,
            'activity_id'    => $activity->id,
            'value'          => 2.0,
            'graded_by'      => $teacherUser->id,
            'is_late'        => false,
        ]);

        return compact(
            'institution', 'gradingSystem', 'academicYear', 'period',
            'course', 'section', 'courseSubject', 'teacherUser', 'adminUser',
            'teacher', 'assignment', 'activity', 'student', 'enrollment'
        );
    }

    /**
     * Caso 1: Período abierto -> Recovery bloqueado
     */
    public function test_case_1_recovery_blocked_when_period_is_open(): void
    {
        $env = $this->createAcademicEnvironment();

        // 1. Endpoint /form retorna 403 porque el período no está cerrado
        $response = $this->actingAs($env['teacherUser'])
            ->getJson("/api/assignments/{$env['assignment']->id}/recoveries/form?period_id={$env['period']->id}");

        $response->assertStatus(403);

        // 2. Intentar registrar recovery directo por POST retorna 422
        $postResponse = $this->actingAs($env['teacherUser'])
            ->postJson("/api/recoveries", [
                'enrollment_id'  => $env['enrollment']->id,
                'assignment_id'  => $env['assignment']->id,
                'period_id'      => $env['period']->id,
                'teacher_id'     => $env['teacher']->id,
                'recovery_score' => 3.5,
                'observations'   => 'Intento prematuro'
            ]);

        $postResponse->assertStatus(422);
    }

    /**
     * Caso 2 & Caso 3: ADMIN cierra período -> PeriodClosing creado con recoveries_enabled = true -> Recovery válido permitido
     */
    public function test_case_2_and_3_admin_closes_period_enables_recoveries(): void
    {
        $env = $this->createAcademicEnvironment();

        // Cerrar período mediante el servicio oficial
        $closingService = app(PeriodClosingService::class);
        $result = $closingService->close($env['period']->id, $env['adminUser']->id, 'Cierre formal P1');

        // Verificar en BD que PeriodClosing tiene recoveries_enabled = true y grades_closed = true
        $closing = PeriodClosing::where('period_id', $env['period']->id)->first();
        $this->assertNotNull($closing);
        $this->assertTrue((bool) $closing->grades_closed, 'grades_closed debe ser true');
        $this->assertTrue((bool) $closing->recoveries_enabled, 'recoveries_enabled debe ser true tras el cierre');

        // Endpoint form ya NO retorna 403, retorna 200 con students reprobados
        $eligibleResponse = $this->actingAs($env['teacherUser'])
            ->getJson("/api/assignments/{$env['assignment']->id}/recoveries/form?period_id={$env['period']->id}");

        $eligibleResponse->assertStatus(200);
        $this->assertNotEmpty($eligibleResponse->json('students'));

        // Registrar recuperación válida
        $postResponse = $this->actingAs($env['teacherUser'])
            ->postJson("/api/recoveries", [
                'enrollment_id'  => $env['enrollment']->id,
                'assignment_id'  => $env['assignment']->id,
                'period_id'      => $env['period']->id,
                'teacher_id'     => $env['teacher']->id,
                'recovery_score' => 3.5,
                'observations'   => 'Recuperación exitosa'
            ]);

        $postResponse->assertStatus(201);
        $this->assertDatabaseHas('recoveries', [
            'enrollment_id'  => $env['enrollment']->id,
            'assignment_id'  => $env['assignment']->id,
            'period_id'      => $env['period']->id,
            'recovery_score' => 3.5,
        ]);
    }

    /**
     * Caso 4: Recovery inválido continúa siendo rechazado (ej. nota fuera de rango o estudiante aprobado)
     */
    public function test_case_4_invalid_recovery_is_rejected(): void
    {
        $env = $this->createAcademicEnvironment();

        $closingService = app(PeriodClosingService::class);
        $closingService->close($env['period']->id, $env['adminUser']->id);

        // Intento con nota fuera de rango (5.5 en escala 0-5)
        $response = $this->actingAs($env['teacherUser'])
            ->postJson("/api/recoveries", [
                'enrollment_id'  => $env['enrollment']->id,
                'assignment_id'  => $env['assignment']->id,
                'period_id'      => $env['period']->id,
                'teacher_id'     => $env['teacher']->id,
                'recovery_score' => 5.5, // fuera de rango
            ]);

        $response->assertStatus(422);
    }

    /**
     * Caso 5: Usuario no autorizado (otro docente de otra asignación) recibe 403
     */
    public function test_case_5_unauthorized_user_is_forbidden(): void
    {
        $env = $this->createAcademicEnvironment();

        $closingService = app(PeriodClosingService::class);
        $closingService->close($env['period']->id, $env['adminUser']->id);

        // Otro docente de la misma institución pero sin asignación a este curso
        $otherTeacherUser = User::factory()->create(['institution_id' => $env['institution']->id]);
        $otherTeacherUser->roles()->attach(2);

        $response = $this->actingAs($otherTeacherUser)
            ->getJson("/api/assignments/{$env['assignment']->id}/recoveries/form?period_id={$env['period']->id}");

        $response->assertStatus(403);
    }

    /**
     * Caso 6: Aislamiento Multitenant (Tenant A no puede operar cierre ni recovery de Tenant B)
     */
    public function test_case_6_multitenant_isolation(): void
    {
        $envA = $this->createAcademicEnvironment('Colegio Tenant A');
        $envB = $this->createAcademicEnvironment('Colegio Tenant B');

        $closingService = app(PeriodClosingService::class);
        $closingService->close($envA['period']->id, $envA['adminUser']->id);

        // Admin de Tenant B no puede ver ni operar cierre de Tenant A
        $response = $this->actingAs($envB['adminUser'])
            ->getJson("/api/periods/{$envA['period']->id}/closing");

        $response->assertStatus(404);

        // Docente de Tenant B no puede consultar ni registrar recovery en asignación de Tenant A
        $responseRec = $this->actingAs($envB['teacherUser'])
            ->getJson("/api/assignments/{$envA['assignment']->id}/recoveries/form?period_id={$envA['period']->id}");

        $this->assertTrue(in_array($responseRec->status(), [403, 404]), 'Debe rechazar con 403 o 404 por aislamiento de tenant.');
    }

    /**
     * Caso 7: Reapertura de período: reabrir elimina PeriodClosing y bloquea recoveries.
     */
    public function test_case_7_reopen_period_cleans_closing_and_blocks_recoveries(): void
    {
        $env = $this->createAcademicEnvironment();

        $closingService = app(PeriodClosingService::class);
        $closingService->close($env['period']->id, $env['adminUser']->id);

        // Verificar que está habilitado
        $this->assertTrue((bool) PeriodClosing::where('period_id', $env['period']->id)->value('recoveries_enabled'));

        // Reabrir período
        $closingService->reopen($env['period']);

        // PeriodClosing debe haber sido eliminado y período en ACTIVE
        $this->assertFalse(PeriodClosing::where('period_id', $env['period']->id)->exists());
        $env['period']->refresh();
        $this->assertEquals('ACTIVE', $env['period']->status);

        // Intentar consultar recuperaciones ahora debe dar 403
        $response = $this->actingAs($env['teacherUser'])
            ->getJson("/api/assignments/{$env['assignment']->id}/recoveries/form?period_id={$env['period']->id}");

        $response->assertStatus(403);
    }
}
