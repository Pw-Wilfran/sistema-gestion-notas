<?php

namespace Tests\Feature\Api;

use App\Enums\RecoveryStatus;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\RecoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRUEBAS AUTOMATIZADAS - H-DES-GRUPO-04
 * Unificación segura de escalas en resultados finales y recuperaciones.
 */
class HDesGrupo04FinalResultsAndRecoveriesScaleResolutionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private GradingSystem $gradingSystem;
    private AcademicYear $academicYear;
    private Period $period1;
    private Period $period2;
    private Course $course;
    private Section $section;
    private Teacher $teacher;
    private Subject $subject1;
    private Subject $subject2;
    private CourseSubject $courseSubject1;
    private CourseSubject $courseSubject2;
    private AcademicAssignment $assignment1;
    private AcademicAssignment $assignment2;
    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test H-DES-GRUPO-04',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala Nacional 1-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Superior',
            'abbreviation'      => 'SUP',
            'min_score'         => 4.60,
            'max_score'         => 5.00,
            'is_passing'        => true,
        ]);
        GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'abbreviation'      => 'ALT',
            'min_score'         => 4.00,
            'max_score'         => 4.50,
            'is_passing'        => true,
        ]);
        GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BAS',
            'min_score'         => 3.00,
            'max_score'         => 3.90,
            'is_passing'        => true,
        ]);
        GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'BAJ',
            'min_score'         => 1.00,
            'max_score'         => 2.90,
            'is_passing'        => false,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // 2 periodos que suman 100% y cerrados para permitir cálculo final
        $this->period1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'number'           => 1,
            'name'             => 'Periodo 1',
            'percentage'       => 50.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-06-15',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'number'           => 2,
            'name'             => 'Periodo 2',
            'percentage'       => 50.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => '6°',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'A',
            'is_active'        => true,
        ]);

        $userTeacher = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Test',
            'username'       => 'docente.hdes04',
            'email'          => 'docente.hdes04@test.co',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userTeacher->id,
            'document'       => 'DOC-HDES04',
            'is_active'      => true,
        ]);

        $area = Area::create(['institution_id' => $this->institution->id, 'name' => 'Ciencias']);
        $this->subject1 = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Física', 'code' => 'FIS']);
        $this->subject2 = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Química', 'code' => 'QUI']);

        $this->courseSubject1 = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject1->id,
            'passing_score'  => 3.0,
            'weekly_hours'   => 3,
            'is_active'      => true,
        ]);
        $this->courseSubject2 = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject2->id,
            'passing_score'  => 3.0,
            'weekly_hours'   => 3,
            'is_active'      => true,
        ]);

        $this->assignment1 = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'course_subject_id' => $this->courseSubject1->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);
        $this->assignment2 = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'course_subject_id' => $this->courseSubject2->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        $userStudent = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'FinalTest',
            'username'       => 'estudiante.final',
            'email'          => 'estudiante.final@test.co',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent->id,
            'document'       => '1088888888',
        ]);
        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
            'is_active'        => true,
        ]);
    }

    /**
     * Requisito Fase 3: Promedio final de asignatura 3.9519 obtiene Alto (redondeado a 4.0).
     */
    public function test_final_subject_result_resolves_3_9519_to_alto(): void
    {
        // Periodo 1: 3.90, Periodo 2: 4.0038 -> Promedio ponderado 50/50 = 3.9519
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period1->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 3.90,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => 3, // Básico
        ]);
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period2->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 4.0038,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => 2, // Alto
        ]);

        $service = app(FinalSubjectResultService::class);
        $result = $service->calculateForStudentAndSubject($this->enrollment->id, $this->courseSubject1->id);

        $this->assertNotNull($result);
        $this->assertNotNull($result->grading_scale_id, 'grading_scale_id no debe ser null para 3.9519');
        $this->assertEquals('Alto', $result->gradingScale->name, '3.9519 debe resolver a la escala Alto');
        // Con decimal_places = 1, el promedio final almacenado se redondea a 1 decimal oficial (4.0)
        $this->assertEquals(4.0, (float) $result->final_average);
        $this->assertEquals('APPROVED', $result->approval_status);
        $this->assertFalse((bool) $result->is_failed);
    }

    /**
     * Requisito Fase 3: Promedio final de asignatura 4.55 obtiene Superior.
     */
    public function test_final_subject_result_resolves_4_55_to_superior(): void
    {
        // Periodo 1: 4.50, Periodo 2: 4.60 -> Promedio 50/50 = 4.55
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period1->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 4.50,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => 2,
        ]);
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period2->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 4.60,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => 1,
        ]);

        $service = app(FinalSubjectResultService::class);
        $result = $service->calculateForStudentAndSubject($this->enrollment->id, $this->courseSubject1->id);

        $this->assertNotNull($result);
        $this->assertNotNull($result->grading_scale_id);
        $this->assertEquals('Superior', $result->gradingScale->name, '4.55 debe resolver a Superior (redondeado a 4.6)');
        $this->assertEquals(4.6, (float) $result->final_average);
    }

    /**
     * Requisito Fase 3: FinalResult general anual de 3.95 obtiene Alto.
     */
    public function test_final_result_general_average_resolves_3_95_to_alto(): void
    {
        // Creamos resultados de asignatura 1 = 3.90 y asignatura 2 = 4.00 -> promedio general = 3.95
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'final_average'    => 3.90,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => 3,
        ]);
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject2->id,
            'final_average'    => 4.00,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => 2,
        ]);

        $service = app(FinalResultService::class);
        $result = $service->calculateForStudent($this->enrollment->id);

        $this->assertNotNull($result);
        $this->assertNotNull($result->grading_scale_id, 'grading_scale_id en FinalResult no debe ser null para 3.95');
        $this->assertEquals('Alto', $result->gradingScale->name, '3.95 debe resolver a Alto');
        $this->assertEquals(4.0, (float) $result->final_average);
        $this->assertTrue((bool) $result->is_promoted);
        $this->assertEquals('APPROVED', $result->final_status);
    }

    /**
     * Requisito Fase 3: FinalResult general anual de 4.55 obtiene Superior.
     */
    public function test_final_result_general_average_resolves_4_55_to_superior(): void
    {
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'final_average'    => 4.50,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => 2,
        ]);
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject2->id,
            'final_average'    => 4.60,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => 1,
        ]);

        $service = app(FinalResultService::class);
        $result = $service->calculateForStudent($this->enrollment->id);

        $this->assertNotNull($result);
        $this->assertNotNull($result->grading_scale_id);
        $this->assertEquals('Superior', $result->gradingScale->name, '4.55 debe resolver a Superior');
        $this->assertEquals(4.6, (float) $result->final_average);
    }

    /**
     * Requisito Fase 3: RecoveryService actualiza PeriodResult con escala correcta (ej. 3.95 resuelve a Alto).
     */
    public function test_recovery_service_sync_resolves_scale_without_null(): void
    {
        $periodResult = PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period1->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 2.50,
            'approval_status'  => 'FAILED',
            'grading_scale_id' => 4, // Bajo
        ]);

        // Invocamos syncWithPeriodResult a través de RecoveryService
        $recoveryService = app(RecoveryService::class);
        $reflection = new \ReflectionClass($recoveryService);
        $method = $reflection->getMethod('syncWithPeriodResult');
        $method->setAccessible(true);

        // Simulamos sincronización de recuperación con nota 3.95 (que antes caía en el hueco 3.90-4.00)
        $method->invoke($recoveryService, $periodResult, 3.95, $this->gradingSystem);

        $periodResult->refresh();
        $this->assertNotNull($periodResult->grading_scale_id, 'La escala en period_result tras recuperación no debe ser null');
        $this->assertEquals('Alto', $periodResult->gradingScale->name, '3.95 tras recuperación debe resolver a Alto');
        $this->assertEquals(4.0, (float) $periodResult->subject_average);
        $this->assertEquals('APPROVED', $periodResult->approval_status);
    }

    /**
     * Requisito Fase 3: Sistema configurado con 2 decimales almacena 3.95 exactos y resuelve a Alto.
     */
    public function test_two_decimal_system_preserves_two_decimals_and_resolves_scale(): void
    {
        $this->gradingSystem->update(['decimal_places' => 2]);

        $periodResult = PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period1->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'subject_average'  => 2.50,
            'approval_status'  => 'FAILED',
            'grading_scale_id' => 4,
        ]);

        $recoveryService = app(RecoveryService::class);
        $reflection = new \ReflectionClass($recoveryService);
        $method = $reflection->getMethod('syncWithPeriodResult');
        $method->setAccessible(true);

        $method->invoke($recoveryService, $periodResult, 3.95, $this->gradingSystem);

        $periodResult->refresh();
        $this->assertEquals('Alto', $periodResult->gradingScale->name);
        $this->assertEquals(3.95, (float) $periodResult->subject_average, 'Con decimal_places = 2 se preservan los dos decimales exactos');
    }

    /**
     * Requisito Fase 3: Valores nulos no reciben una escala inventada.
     */
    public function test_null_scores_do_not_invent_scales_in_final_services(): void
    {
        $scaleNull = GradingScale::resolveForScore($this->gradingSystem->id, null, 1);
        $this->assertNull($scaleNull);

        $scaleZero = GradingScale::resolveForScore($this->gradingSystem->id, 0.0, 1);
        $this->assertNull($scaleZero, '0.0 fuera del rango [1.0, 5.0] no debe inventar escala');
    }

    /**
     * Requisito Fase 3: Preservación de rankings y coherencia tras la unificación.
     */
    public function test_ranking_consistency_not_affected_by_scale_unification(): void
    {
        // Crear segundo estudiante en la misma sección
        $userStudent2 = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Dos',
            'username'       => 'estudiante.dos',
            'email'          => 'estudiante.dos@test.co',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student2 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent2->id,
            'document'       => '1077777777',
        ]);
        $enrollment2 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
            'is_active'        => true,
        ]);

        // Estudiante 1 tiene promedio 3.95 (Alto)
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'final_average'    => 3.95,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 3.95, 1)?->id,
        ]);
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'course_subject_id'=> $this->courseSubject2->id,
            'final_average'    => 3.95,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 3.95, 1)?->id,
        ]);

        // Estudiante 2 tiene promedio 4.55 (Superior)
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $enrollment2->id,
            'course_subject_id'=> $this->courseSubject1->id,
            'final_average'    => 4.55,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 4.55, 1)?->id,
        ]);
        FinalSubjectResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $enrollment2->id,
            'course_subject_id'=> $this->courseSubject2->id,
            'final_average'    => 4.55,
            'approval_status'  => 'APPROVED',
            'is_failed'        => false,
            'periods_failed'   => 0,
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 4.55, 1)?->id,
        ]);

        $finalService = app(FinalResultService::class);
        $final1 = $finalService->calculateForStudent($this->enrollment->id);
        $final2 = $finalService->calculateForStudent($enrollment2->id);

        $final1->refresh();
        $final2->refresh();

        // Estudiante 2 (4.55) debe ser puesto 1, Estudiante 1 (3.95) debe ser puesto 2
        $this->assertEquals(1, $final2->ranking_position);
        $this->assertEquals(2, $final1->ranking_position);
        $this->assertEquals('Superior', $final2->gradingScale->name);
        $this->assertEquals('Alto', $final1->gradingScale->name);
    }
}
