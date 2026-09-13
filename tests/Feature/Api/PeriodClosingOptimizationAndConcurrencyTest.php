<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Audit;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PeriodClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeriodClosingOptimizationAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createBaseAcademicEnvironment(): array
    {
        $institution = Institution::create(['name' => 'Colegio Paso 3', 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'decimal_places' => 2,
            'is_active' => true,
        ]);

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BAJO',
            'min_score' => 0.0,
            'max_score' => 2.99,
            'is_passing' => false,
        ]);

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BASICO',
            'min_score' => 3.0,
            'max_score' => 5.0,
            'is_passing' => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $period = Period::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Periodo 1',
            'number' => 1,
            'percentage' => 25,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name' => 'Grado 10',
            'level' => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $section = Section::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'name' => '10-A',
            'is_active' => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id' => $teacherUser->id,
            'document' => '10203040',
            'is_active' => true,
        ]);

        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Humanidades', 'is_active' => true]);
        $subject1 = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Español', 'code' => 'ESP10', 'is_active' => true]);
        $subject2 = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Inglés', 'code' => 'ING10', 'is_active' => true]);

        $cs1 = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject1->id,
            'weekly_hours' => 4,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $cs2 = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject2->id,
            'weekly_hours' => 3,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $assignment1 = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $cs1->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'is_active' => true,
        ]);

        $assignment2 = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $cs2->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'is_active' => true,
        ]);

        // Matricular 3 estudiantes
        $enrollments = [];
        for ($i = 1; $i <= 3; $i++) {
            $u = User::factory()->create(['institution_id' => $institution->id]);
            $st = Student::create([
                'institution_id' => $institution->id,
                'user_id' => $u->id,
                'document' => 'DOC10-' . $i,
                'is_active' => true,
            ]);
            $enr = Enrollment::create([
                'institution_id' => $institution->id,
                'student_id' => $st->id,
                'academic_year_id' => $academicYear->id,
                'section_id' => $section->id,
                'enrollment_date' => '2026-01-10',
                'status' => 'ACTIVE',
                'is_active' => true,
            ]);
            $enrollments[] = $enr;
        }

        return compact(
            'institution', 'gradingSystem', 'academicYear', 'period',
            'course', 'section', 'teacherUser', 'teacher',
            'cs1', 'cs2', 'assignment1', 'assignment2', 'enrollments'
        );
    }

    /**
     * Prueba el cierre de periodo normal completo:
     * - Validaciones de actividades y notas
     * - Generación de PeriodResult
     * - Creación de PeriodClosing
     * - Transición de estado de Period a CLOSED
     * - Registro de auditoría
     */
    public function test_normal_period_closing_completes_successfully()
    {
        $env = $this->createBaseAcademicEnvironment();

        // Crear actividades 100% para ambas asignaciones
        $act1 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment1']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen Español',
            'percentage' => 100,
            'is_active' => true,
        ]);

        $act2 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment2']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen Inglés',
            'percentage' => 100,
            'is_active' => true,
        ]);

        // Calificar a los 3 estudiantes en ambas asignaciones
        foreach ($env['enrollments'] as $enr) {
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act1->id, 'value' => 4.0, 'graded_by' => 1]);
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act2->id, 'value' => 3.5, 'graded_by' => 1]);
        }

        $service = app(PeriodClosingService::class);
        $result = $service->close($env['period']->id, $env['teacherUser']->id, 'Cierre exitoso P1');

        $this->assertEquals(3, $result['total_students']);
        $this->assertEquals(6, $result['period_results_generated']); // 3 estudiantes x 2 materias = 6
        $this->assertEquals(0, $result['failed_students']);

        // Verificar estado de Period en la base de datos
        $env['period']->refresh();
        $this->assertEquals('CLOSED', $env['period']->status);

        // Verificar registro PeriodClosing
        $closing = PeriodClosing::where('period_id', $env['period']->id)->first();
        $this->assertNotNull($closing);
        $this->assertEquals('Cierre exitoso P1', $closing->observations);
        $this->assertEquals($env['teacherUser']->id, $closing->closed_by);

        // Verificar auditoría
        $audit = Audit::where('affected_table', 'periods')->where('action', 'PERIOD CLOSED')->first();
        $this->assertNotNull($audit);
    }

    /**
     * Prueba el cierre de periodo con asignaciones en grupos de rotación.
     */
    public function test_period_closing_with_rotation_groups_succeeds()
    {
        $env = $this->createBaseAcademicEnvironment();

        // Convertir assignment2 en materia de rotación para estudiantes 0 y 1
        $rotGroup = RotationGroup::create([
            'institution_id' => $env['institution']->id,
            'section_id' => $env['section']->id,
            'name' => 'Rotación Idiomas',
            'is_active' => true,
        ]);

        EnrollmentRotationGroup::create(['enrollment_id' => $env['enrollments'][0]->id, 'rotation_group_id' => $rotGroup->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['enrollment_id' => $env['enrollments'][1]->id, 'rotation_group_id' => $rotGroup->id, 'is_active' => true]);

        $env['assignment2']->update(['rotation_group_id' => $rotGroup->id]);

        // Actividades 100%
        $act1 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment1']->id,
            'period_id' => $env['period']->id,
            'name' => 'Actividad General',
            'percentage' => 100,
            'is_active' => true,
        ]);
        $act2 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment2']->id,
            'period_id' => $env['period']->id,
            'name' => 'Actividad Rotación',
            'percentage' => 100,
            'is_active' => true,
        ]);

        // Calificar español a los 3 estudiantes
        foreach ($env['enrollments'] as $enr) {
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act1->id, 'value' => 4.0, 'graded_by' => 1]);
        }

        // Calificar inglés (rotación) solo a los 2 estudiantes del grupo
        Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $env['enrollments'][0]->id, 'activity_id' => $act2->id, 'value' => 4.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $env['enrollments'][1]->id, 'activity_id' => $act2->id, 'value' => 3.8, 'graded_by' => 1]);

        $service = app(PeriodClosingService::class);
        $result = $service->close($env['period']->id, $env['teacherUser']->id);

        $this->assertEquals('CLOSED', $env['period']->fresh()->status);
        // 3 de español + 2 de rotación inglés = 5 resultados en total
        $this->assertEquals(5, PeriodResult::where('period_id', $env['period']->id)->count());
    }

    /**
     * Prueba de integridad: Rollback atómico completo ante error a mitad del cierre.
     * Si falta la nota de un estudiante, la transacción debe retroceder completamente:
     * - El periodo permanece ACTIVE
     * - No se crea PeriodClosing
     * - No se crea registro de auditoría de cierre
     * - No se persisten resultados huérfanos
     */
    public function test_period_closing_rolls_back_cleanly_on_missing_grade()
    {
        $env = $this->createBaseAcademicEnvironment();

        $act1 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment1']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen Español',
            'percentage' => 100,
            'is_active' => true,
        ]);

        // Calificar solo al estudiante 0 y 1, dejando al estudiante 2 sin nota
        Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $env['enrollments'][0]->id, 'activity_id' => $act1->id, 'value' => 4.0, 'graded_by' => 1]);
        Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $env['enrollments'][1]->id, 'activity_id' => $act1->id, 'value' => 3.5, 'graded_by' => 1]);

        $service = app(PeriodClosingService::class);

        try {
            $service->close($env['period']->id, $env['teacherUser']->id);
            $this->fail('Se esperaba una ValidationException debido a notas faltantes.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('no tiene nota para la actividad', $e->getMessage());
        }

        // Verificar rollback total
        $this->assertEquals('ACTIVE', $env['period']->fresh()->status);
        $this->assertFalse(PeriodClosing::where('period_id', $env['period']->id)->exists());
        $this->assertFalse(Audit::where('affected_table', 'periods')->where('action', 'PERIOD CLOSED')->exists());
        $this->assertEquals(0, PeriodResult::where('period_id', $env['period']->id)->count());
    }

    /**
     * Prueba de concurrencia y lock pesimista:
     * Un segundo intento de cierre sobre un periodo cerrado o bajo cierre
     * es rechazado limpiamente con 422 (ValidationException) y no arroja error 500 por UNIQUE constraint.
     */
    public function test_concurrent_or_duplicate_close_attempt_fails_with_validation_exception()
    {
        $env = $this->createBaseAcademicEnvironment();

        $act1 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment1']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen Español',
            'percentage' => 100,
            'is_active' => true,
        ]);
        $act2 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment2']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen Inglés',
            'percentage' => 100,
            'is_active' => true,
        ]);

        foreach ($env['enrollments'] as $enr) {
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act1->id, 'value' => 4.0, 'graded_by' => 1]);
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act2->id, 'value' => 3.5, 'graded_by' => 1]);
        }

        $service = app(PeriodClosingService::class);

        // Primer cierre exitoso
        $service->close($env['period']->id, $env['teacherUser']->id);
        $this->assertEquals('CLOSED', $env['period']->fresh()->status);

        // Segundo intento de cierre (simula petición concurrente que llegó inmediatamente después)
        try {
            $service->close($env['period']->id, $env['teacherUser']->id);
            $this->fail('Se esperaba ValidationException por periodo ya cerrado.');
        } catch (ValidationException $e) {
            $this->assertTrue(
                str_contains($e->getMessage(), 'El periodo no está activo') ||
                str_contains($e->getMessage(), 'El periodo ya ha sido cerrado anteriormente.')
            );
        }

        // El registro de period_closing sigue siendo exactamente 1 (no hubo duplicados ni colisión 500)
        $this->assertEquals(1, PeriodClosing::where('period_id', $env['period']->id)->count());
    }

    /**
     * Prueba de reapertura con lock pesimista y protecciones de estado.
     */
    public function test_reopen_period_with_lock_and_guards()
    {
        $env = $this->createBaseAcademicEnvironment();

        // 1. Intentar reabrir un periodo que está ACTIVE debe fallar con 422
        $service = app(PeriodClosingService::class);
        try {
            $service->reopen($env['period']);
            $this->fail('Se esperaba ValidationException porque el periodo no está cerrado.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('El periodo no está cerrado', $e->getMessage());
        }

        // 2. Cerrar el periodo primero
        $env['period']->update(['status' => 'CLOSED']);
        PeriodClosing::create([
            'institution_id' => $env['institution']->id,
            'period_id' => $env['period']->id,
            'closed_by' => $env['teacherUser']->id,
            'total_students' => 3,
            'total_results_generated' => 6,
        ]);

        // 3. Reabrir exitosamente
        $service->reopen($env['period']);

        $this->assertEquals('ACTIVE', $env['period']->fresh()->status);
        $this->assertTrue((bool)$env['period']->fresh()->is_active);
        $this->assertFalse(PeriodClosing::where('period_id', $env['period']->id)->exists());

        // Verificar auditoría de reapertura
        $this->assertTrue(Audit::where('affected_table', 'periods')->where('action', 'PERIOD REOPENED')->exists());

        // 4. Si el año académico está cerrado, reabrir debe ser rechazado
        $period = $env['period']->fresh();
        $period->update(['status' => 'CLOSED']);
        PeriodClosing::create([
            'institution_id' => $env['institution']->id,
            'period_id' => $period->id,
            'closed_by' => $env['teacherUser']->id,
            'total_students' => 3,
            'total_results_generated' => 6,
        ]);
        $env['academicYear']->update(['status' => 'CLOSED']);

        try {
            $service->reopen($period);
            $this->fail('Se esperaba ValidationException por año académico cerrado.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('año académico cerrado', $e->getMessage());
        }

        // 5. Si existe otro período ACTIVE en el mismo año académico, reabrir debe ser rechazado
        $env['academicYear']->update(['status' => 'ACTIVE']);
        $otherPeriod = Period::create([
            'institution_id' => $env['institution']->id,
            'academic_year_id' => $env['academicYear']->id,
            'name' => 'P2',
            'number' => 2,
            'percentage' => 25,
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        try {
            $service->reopen($period);
            $this->fail('Se esperaba ValidationException porque ya existe otro período activo.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Ya existe un período activo', $e->getMessage());
        }
    }

    /**
     * Profiling de consultas en el cierre: verifica que la pre-carga de actividades
     * reduce las consultas repetitivas de activities a UNA SOLA consulta masiva.
     */
    public function test_period_closing_activities_query_reduction()
    {
        $env = $this->createBaseAcademicEnvironment();

        $act1 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment1']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen 1',
            'percentage' => 100,
            'is_active' => true,
        ]);
        $act2 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment2']->id,
            'period_id' => $env['period']->id,
            'name' => 'Examen 2',
            'percentage' => 100,
            'is_active' => true,
        ]);

        foreach ($env['enrollments'] as $enr) {
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act1->id, 'value' => 4.0, 'graded_by' => 1]);
            Grade::create(['institution_id' => $env['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act2->id, 'value' => 3.5, 'graded_by' => 1]);
        }

        $service = app(PeriodClosingService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $service->close($env['period']->id, $env['teacherUser']->id);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Filtrar consultas dirigidas a la tabla activities
        $activityQueries = array_filter($queries, function ($q) {
            return str_contains(strtolower($q['query']), 'from `activities`') ||
                   str_contains(strtolower($q['query']), 'from activities');
        });

        // En el código no optimizado, para 2 asignaciones se ejecutaban 2 x 3 = 6 consultas a activities.
        // Ahora, en la fase de validación de cierre se ejecuta EXACTAMENTE 1 consulta masiva whereIn.
        // (Nota: calculatePeriodResults llama a calculateForAssignment que ejecuta su 1 consulta de activities por asignación).
        // El número de consultas de activities para la validación del cierre es 1.
        $this->assertLessThanOrEqual(3, count($activityQueries), "Las consultas a activities durante el cierre deben estar unificadas.");
    }
}
