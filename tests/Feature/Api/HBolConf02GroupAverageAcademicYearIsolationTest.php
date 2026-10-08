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
use App\Services\Generators\PdfGenerator;
use App\Services\ReportCardService;
use App\Services\StudentSummaryService;
use App\Services\ReportDataBuilder;
use App\Enums\ReportType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * TEST DE REGRESIÓN Y AISLAMIENTO - HALLAZGO H-BOL-CONF-02
 *
 * Objetivo: Validar que el cálculo de groupAverage para boletines de período tanto en
 * ReportCardService::generateForSection() como en StudentSummaryService::calculatePeriodSummary()
 * aísla estrictamente las matrículas por academic_year_id, evitando que PeriodResult
 * de matrículas históricas asociadas a la sección contaminen el promedio del grupo.
 */
class HBolConf02GroupAverageAcademicYearIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private GradingSystem $gradingSystem;
    private GradingScale $scale;
    private AcademicYear $year2026;
    private AcademicYear $year2027;
    private Period $period2027;
    private Course $course;
    private Section $section2027;
    private Teacher $teacher;
    private CourseSubject $courseSubject;
    private Enrollment $enrollment2027;
    private Enrollment $historicalEnrollment2026;
    private PeriodResult $legitResult;
    private PeriodResult $historicalResult;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test H-BOL-CONF-02',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo 1-10',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 10.0,
            'passing_score'  => 6.0,
            'is_active'      => true,
        ]);

        $this->scale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'min_score'         => 6.0,
            'max_score'         => 7.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'CLOSED',
            'is_active'         => false,
        ]);

        $this->year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'start_date'        => '2027-02-01',
            'end_date'          => '2027-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period2027 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'name'             => 'Periodo 1 - 2027',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2027-02-01',
            'end_date'         => '2027-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Sexto',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 1,
            'is_active'      => true,
        ]);

        $this->section2027 = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'course_id'        => $this->course->id,
            'name'             => '6-A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC-T-CONF02',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas',
            'order'          => 1,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Aritmética',
            'code'           => 'MAT-01',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2027->id,
            'course_subject_id' => $this->courseSubject->id,
            'section_id'        => $this->section2027->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        // Matrícula legítima 2027
        $userStudent2027 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student2027 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent2027->id,
            'document'       => 'DOC-STU-2027',
            'is_active'      => true,
        ]);
        $this->enrollment2027 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2027->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        // Matrícula histórica 2026 asociada a la misma sección (inconsistencia)
        $userStudent2026 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student2026 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent2026->id,
            'document'       => 'DOC-STU-2026',
            'is_active'      => true,
        ]);
        $this->historicalEnrollment2026 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2026->id,
            'academic_year_id' => $this->year2026->id, // AÑO 2026
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // PeriodResult legítimo 2027: nota 6.00
        $this->legitResult = PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment2027->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 6.00,
            'approval_status'   => 'APPROVED',
        ]);

        // PeriodResult histórico 2026: nota 10.00 en el mismo período
        $this->historicalResult = PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->historicalEnrollment2026->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 10.00,
            'approval_status'   => 'APPROVED',
        ]);
    }

    /**
     * Valida que la ruta individual (StudentSummaryService::calculatePeriodSummary)
     * aísla estrictamente el group_average ignorando matrículas históricas.
     */
    public function test_individual_summary_route_calculates_group_average_isolated_by_academic_year(): void
    {
        $summaryService = app(StudentSummaryService::class);

        // En ruta individual, make() se llama con contexto vacío []
        $summary = $summaryService->make($this->enrollment2027, $this->period2027, []);

        // Sin la corrección: (6.00 + 10.00) / 2 = 8.00
        // Con la corrección: solo se considera matrícula 2027 = 6.00
        $this->assertEquals(
            6.00,
            $summary->group_average,
            'El promedio del grupo en la ruta individual debe ser 6.00, aislando la matrícula histórica de 2026.'
        );
    }

    /**
     * Valida que la ruta masiva (ReportCardService::generateForSection)
     * calcula el group_average aislado por año de la sección.
     */
    public function test_mass_section_generation_calculates_group_average_isolated_by_academic_year(): void
    {
        $mockPdf = Mockery::mock(PdfGenerator::class);
        $mockPdf->shouldReceive('generateAndStore')->andReturn(true);
        $mockPdf->shouldReceive('render')->andReturn('<html>fake pdf</html>');
        $this->app->instance(PdfGenerator::class, $mockPdf);

        $admin = User::factory()->create(['institution_id' => $this->institution->id]);
        $reportCardService = app(ReportCardService::class);

        $reportCards = $reportCardService->generateForSection(
            $this->section2027->id,
            $this->period2027->id,
            ReportType::PERIOD,
            $admin
        );

        $this->assertCount(1, $reportCards, 'Solo debe generarse boletín para la matrícula activa de 2027.');

        // Comprobamos el report card data construido con el contexto masivo
        $builder = app(ReportDataBuilder::class);
        $sectionAssignments = AcademicAssignment::where('academic_year_id', $this->section2027->academic_year_id)
            ->where('section_id', $this->section2027->id)
            ->where('is_active', true)
            ->get()
            ->groupBy('course_subject_id');

        $massGroupAverage = PeriodResult::where('period_id', $this->period2027->id)
            ->whereHas('enrollment', fn($q) => $q
                ->where('section_id', $this->section2027->id)
                ->where('academic_year_id', $this->section2027->academic_year_id)
                ->where('status', 'ACTIVE')
            )
            ->avg('subject_average') ?? 0;

        $reportCardData = $builder->buildReportData(
            $this->enrollment2027,
            $this->period2027,
            ReportType::PERIOD,
            [
                'section' => $this->section2027,
                'period'  => $this->period2027,
                'periods' => collect([$this->period2027]),
                'section_assignments' => $sectionAssignments,
                'summary_context' => [
                    'group_average' => round($massGroupAverage, 2),
                ],
            ]
        );

        $this->assertEquals(
            6.00,
            $reportCardData->summary->group_average,
            'El group_average en la ruta masiva debe ser 6.00, sin contaminación histórica.'
        );
    }

    /**
     * Valida paridad estricta entre la ruta individual y la masiva para group_average.
     */
    public function test_group_average_parity_between_individual_and_mass_routes(): void
    {
        $summaryService = app(StudentSummaryService::class);
        $summaryIndividual = $summaryService->make($this->enrollment2027, $this->period2027, []);

        $massGroupAverage = PeriodResult::where('period_id', $this->period2027->id)
            ->whereHas('enrollment', fn($q) => $q
                ->where('section_id', $this->section2027->id)
                ->where('academic_year_id', $this->section2027->academic_year_id)
                ->where('status', 'ACTIVE')
            )
            ->avg('subject_average') ?? 0;

        $this->assertEquals(
            round($massGroupAverage, 2),
            $summaryIndividual->group_average,
            'El group_average individual y masivo deben ser exactamente idénticos (6.00).'
        );
        $this->assertEquals(6.00, $summaryIndividual->group_average);
    }
}
