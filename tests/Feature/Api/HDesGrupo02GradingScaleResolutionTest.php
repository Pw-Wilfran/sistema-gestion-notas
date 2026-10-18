<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PeriodResultService;
use App\Services\StudentSummaryService;
use App\Services\ReportCardService;
use App\Enums\ReportType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRUEBAS AUTOMATIZADAS - H-DES-GRUPO-02
 * Corrección segura de escalas nulas y validación del promedio grupal.
 */
class HDesGrupo02GradingScaleResolutionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private GradingSystem $gradingSystem;
    private AcademicYear $academicYear;
    private Period $period;
    private Course $course;
    private Section $section;
    private Teacher $teacher;
    private Subject $subject;
    private CourseSubject $courseSubject;
    private AcademicAssignment $assignment;
    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test H-DES-GRUPO-02',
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

        // Escalas discretas a 1 decimal idénticas a BaseDataSeeder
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

        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'number'           => 4,
            'name'             => 'Cuarto Periodo',
            'percentage'       => 25.0,
            'start_date'       => '2026-09-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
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
            'username'       => 'docente.test',
            'email'          => 'docente@test.co',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userTeacher->id,
            'document'       => 'DOC-TEST-01',
            'is_active'      => true,
        ]);

        $area = Area::create(['institution_id' => $this->institution->id, 'name' => 'Matemáticas']);
        $this->subject = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Aritmética', 'code' => 'ARI']);
        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject->id,
            'passing_score'  => 3.0,
            'weekly_hours'   => 4,
        ]);

        $this->assignment = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'course_subject_id' => $this->courseSubject->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        $userStudent = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'username'       => 'estudiante.test',
            'email'          => 'estudiante@test.co',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent->id,
            'document'       => '1099999999',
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
     * Prueba los 9 casos frontera requeridos en la especificación Fase D.
     */
    public function test_phase_d_boundary_values_matrix(): void
    {
        $scales = GradingScale::where('grading_system_id', $this->gradingSystem->id)->get();

        $matrix = [
            ['calculated' => 2.90, 'expected_scale' => 'Bajo'],
            ['calculated' => 2.95, 'expected_scale' => 'Básico'],
            ['calculated' => 3.00, 'expected_scale' => 'Básico'],
            ['calculated' => 3.90, 'expected_scale' => 'Básico'],
            ['calculated' => 3.95, 'expected_scale' => 'Alto'],
            ['calculated' => 4.00, 'expected_scale' => 'Alto'],
            ['calculated' => 4.50, 'expected_scale' => 'Alto'],
            ['calculated' => 4.55, 'expected_scale' => 'Superior'],
            ['calculated' => 4.60, 'expected_scale' => 'Superior'],
        ];

        foreach ($matrix as $case) {
            $scale = GradingScale::matchFromCollection($scales, $case['calculated'], 1);
            $this->assertNotNull($scale, "Fallo al resolver escala para {$case['calculated']}");
            $this->assertEquals($case['expected_scale'], $scale->name, "Para valor {$case['calculated']} se esperaba {$case['expected_scale']}");
        }
    }

    /**
     * Requisito D.1: Valor 3.9519 resuelve oficialmente a 'Alto' (redondeado a 4.0).
     */
    public function test_value_3_9519_resolves_to_alto(): void
    {
        $scale = GradingScale::resolveForScore($this->gradingSystem->id, 3.9519, 1);
        $this->assertNotNull($scale);
        $this->assertEquals('Alto', $scale->name);
    }

    /**
     * Requisito D.2 y D.3: Promedio real de cero y valores nulos.
     */
    public function test_zero_and_null_scores_do_not_invent_scales(): void
    {
        // 0.0 está por debajo del min_value (1.0) => Debe retornar null (no inventa escala)
        $scaleZero = GradingScale::resolveForScore($this->gradingSystem->id, 0.0, 1);
        $this->assertNull($scaleZero, 'Un promedio de 0.0 fuera del rango no debe inventar una escala.');

        // null => Debe retornar null
        $scaleNull = GradingScale::resolveForScore($this->gradingSystem->id, null, 1);
        $this->assertNull($scaleNull, 'Un puntaje null debe retornar null.');
    }

    /**
     * Requisito D.4: El promedio numérico almacenado no cambia por la clasificación de la etiqueta.
     */
    public function test_stored_average_does_not_change_numeric_precision(): void
    {
        // Creamos un PeriodResult con promedio 3.95
        $pr = PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period->id,
            'course_subject_id'=> $this->courseSubject->id,
            'subject_average'  => 3.95,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 3.95, 1)?->id,
        ]);

        $pr->refresh();
        $this->assertEquals(3.95, (float) $pr->subject_average, 'subject_average debe conservar su valor numérico exacto.');
        $this->assertEquals('Alto', $pr->gradingScale->name, 'La escala asignada debe ser Alto.');
    }

    /**
     * Requisito D.5: La asignación de escala del estudiante y la del grupo usan el mismo criterio en StudentSummaryService.
     */
    public function test_student_and_group_scales_use_identical_classification_criterion(): void
    {
        // Crear 1 resultado para el estudiante con subject_average = 3.95
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period->id,
            'course_subject_id'=> $this->courseSubject->id,
            'subject_average'  => 3.95,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 3.95, 1)?->id,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $summary = $summaryService->make($this->enrollment, $this->period);

        // Tanto el estudiante como el grupo tienen promedio 3.95
        $this->assertEquals(3.95, $summary->average);
        $this->assertEquals(3.95, $summary->group_average);

        // Ambos deben recibir la misma escala descriptiva 'Alto'
        $this->assertEquals('Alto', $summary->performance, 'El desempeño individual debe ser Alto.');
        $this->assertEquals('Alto', $summary->group_performance, 'El desempeño grupal debe ser Alto.');
    }

    /**
     * Requisito D.6: Filtros multiinstitución y aislamiento de año académico.
     */
    public function test_multi_institution_and_academic_year_isolation(): void
    {
        // Crear otra institución con sistema diferente
        $otherInst = Institution::create(['name' => 'Otra Institución', 'is_active' => true]);
        $otherSystem = GradingSystem::create([
            'institution_id' => $otherInst->id,
            'name'           => 'Escala Diferente',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 10.0,
            'passing_score'  => 6.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);
        GradingScale::create([
            'institution_id'    => $otherInst->id,
            'grading_system_id' => $otherSystem->id,
            'name'              => 'Excelente',
            'abbreviation'      => 'EXC',
            'min_score'         => 9.0,
            'max_score'         => 10.0,
            'is_passing'        => true,
        ]);

        // La resolución no debe cruzar sistemas de otras instituciones
        $scaleInst1 = GradingScale::resolveForScore($this->gradingSystem->id, 9.5, 1);
        $this->assertNull($scaleInst1, 'Puntaje 9.5 no existe en sistema de Institución 1.');

        $scaleInst2 = GradingScale::resolveForScore($otherSystem->id, 9.5, 1);
        $this->assertNotNull($scaleInst2);
        $this->assertEquals('Excelente', $scaleInst2->name);
    }

    /**
     * Requisito D.7: Integración con ReportCardService en generación de sección.
     */
    public function test_report_card_service_section_generation_resolves_group_scale(): void
    {
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'period_id'        => $this->period->id,
            'course_subject_id'=> $this->courseSubject->id,
            'subject_average'  => 3.95,
            'approval_status'  => 'APPROVED',
            'grading_scale_id' => GradingScale::resolveForScore($this->gradingSystem->id, 3.95, 1)?->id,
        ]);

        $admin = User::whereHas('roles', fn($q) => $q->where('name', 'ADMINISTRADOR'))->first()
            ?? User::create([
                'institution_id' => $this->institution->id,
                'first_name'     => 'Admin',
                'last_name'      => 'Test',
                'username'       => 'admin.hdes02',
                'email'          => 'admin.hdes02@test.co',
                'password_hash'  => bcrypt('secret'),
                'is_active'      => true,
            ]);

        $reportCardService = app(ReportCardService::class);
        $reportCards = $reportCardService->generateForSection(
            $this->section->id,
            $this->period->id,
            ReportType::PERIOD,
            $admin
        );

        $this->assertNotEmpty($reportCards);
        $this->assertEquals('GENERATED', $reportCards[0]->status);

        // Validar que el DTO del boletín generado contiene el group_performance correcto
        $builder = app(\App\Services\ReportDataBuilder::class);
        $cardData = $builder->buildReportData(
            $this->enrollment,
            $this->period,
            ReportType::PERIOD
        );
        $this->assertEquals(3.95, $cardData->summary->group_average);
        $this->assertEquals('Alto', $cardData->summary->group_performance);
    }
}
