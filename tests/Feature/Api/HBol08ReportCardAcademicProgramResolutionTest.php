<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Student;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Enums\ReportType;
use App\Enums\AcademicStage;
use App\Services\ReportDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol08ReportCardAcademicProgramResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected GradingScale $gradingScale;
    protected User $studentUser;
    protected Student $student;
    protected Area $area;
    protected Subject $subject;
    protected ReportDataBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio San Mateo',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala General',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->gradingScale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Básico',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'is_active'      => true,
        ]);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => '1098765432',
            'is_active'      => true,
        ]);

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Humanidades',
            'is_active'      => true,
        ]);

        $this->subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Lengua Castellana',
            'code'           => 'ESP-9',
            'is_active'      => true,
        ]);

        $this->builder = app(ReportDataBuilder::class);
    }

    private function createAcademicChain(?string $courseStage, ?string $sectionProgram, ?int $listNumber = 5): array
    {
        $studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'is_active'      => true,
        ]);

        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => (string) rand(1000000000, 9999999999),
            'is_active'      => true,
        ]);

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado de Prueba ' . uniqid(),
            'level'          => 9,
            'academic_stage' => $courseStage ?? 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        if ($courseStage === null) {
            $course->academic_stage = null;
        }

        $courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $this->subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'A',
            'academic_program' => $sectionProgram,
            'is_active'        => true,
        ]);
        $section->setRelation('course', $course);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $this->academicYear->id,
            'list_number'      => $listNumber,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);
        $enrollment->setRelation('section', $section);
        $enrollment->setRelation('student', $student);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $courseSubject->id,
            'subject_average'   => 4.0,
            'grading_scale_id'  => $this->gradingScale->id,
            'approval_status'   => 'APPROVED',
        ]);

        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 4.0,
            'grading_scale_id'  => $this->gradingScale->id,
            'approval_status'   => 'APPROVED',
        ]);

        return compact('course', 'section', 'enrollment');
    }

    /**
     * Prueba 1: Programa específico de sección: conservar exactamente su valor.
     */
    public function test_specific_section_program_is_preserved_with_exact_text(): void
    {
        $specificProgram = 'Técnico en Explotaciones Agropecuarias';
        $chain = $this->createAcademicChain('TECHNICAL', $specificProgram);

        $dto = $this->builder->buildReportData($chain['enrollment'], $this->period, ReportType::PERIOD);
        $html = view('reports.report-card', ['data' => $dto])->render();

        $this->assertEquals($specificProgram, $dto->section->academic_program);
        $this->assertStringContainsString($specificProgram, $html);
    }

    /**
     * Prueba 2: Programa null y etapa BASIC_SECONDARY: mostrar 'Educación Básica Secundaria'.
     */
    public function test_null_section_program_falls_back_to_basic_secondary_stage_label(): void
    {
        $chain = $this->createAcademicChain('BASIC_SECONDARY', null);

        $dto = $this->builder->buildReportData($chain['enrollment'], $this->period, ReportType::PERIOD);
        $html = view('reports.report-card', ['data' => $dto])->render();

        $this->assertEquals('Educación Básica Secundaria', $dto->section->academic_program);
        $this->assertStringContainsString('Educación Básica Secundaria', $html);
    }

    /**
     * Prueba 3: Programa vacío o con espacios y etapa ACADEMIC: mostrar 'Educación Media Académica'.
     */
    public function test_empty_or_whitespace_section_program_falls_back_to_academic_stage_label(): void
    {
        $chain = $this->createAcademicChain('ACADEMIC', '    ');

        $dto = $this->builder->buildReportData($chain['enrollment'], $this->period, ReportType::PERIOD);
        $html = view('reports.report-card', ['data' => $dto])->render();

        $this->assertEquals('Educación Media Académica', $dto->section->academic_program);
        $this->assertStringContainsString('Educación Media Académica', $html);
    }

    /**
     * Prueba 4: Programa null y etapa TECHNICAL: mostrar 'Educación Media Técnica'.
     */
    public function test_null_section_program_falls_back_to_technical_stage_label(): void
    {
        $chain = $this->createAcademicChain('TECHNICAL', null);

        $dto = $this->builder->buildReportData($chain['enrollment'], $this->period, ReportType::PERIOD);
        $html = view('reports.report-card', ['data' => $dto])->render();

        $this->assertEquals('Educación Media Técnica', $dto->section->academic_program);
        $this->assertStringContainsString('Educación Media Técnica', $html);
    }

    /**
     * Prueba 5: Ambas fuentes vacías: no lanzar excepción y conservar comportamiento de plantilla.
     */
    public function test_both_sources_empty_returns_null_and_preserves_template_behavior(): void
    {
        // 5a. Con número de lista: la fila se muestra y Programa muestra 'N/A'
        $chainWithList = $this->createAcademicChain(null, null, 12);
        $dto1 = $this->builder->buildReportData($chainWithList['enrollment'], $this->period, ReportType::PERIOD);
        $html1 = view('reports.report-card', ['data' => $dto1])->render();

        $this->assertNull($dto1->section->academic_program);
        $this->assertStringContainsString('Programa', $html1);
        $this->assertStringContainsString('N/A', $html1);
        $this->assertStringContainsString('12', $html1);

        // 5b. Sin número de lista: la fila de Programa/Número de lista se omite por completo
        $chainWithoutList = $this->createAcademicChain(null, null, null);
        $dto2 = $this->builder->buildReportData($chainWithoutList['enrollment'], $this->period, ReportType::PERIOD);
        $html2 = view('reports.report-card', ['data' => $dto2])->render();

        $this->assertNull($dto2->section->academic_program);
        $this->assertStringNotContainsString('Programa', $html2);
    }

    /**
     * Prueba 6: Verificar boletines de período y finales, tanto en datos como en HTML.
     */
    public function test_both_period_and_final_reports_correctly_resolve_program_in_dto_and_html(): void
    {
        $chain = $this->createAcademicChain('BASIC_SECONDARY', null, 7);

        // 6a. Boletín de Período
        $dtoPeriod = $this->builder->buildReportData($chain['enrollment'], $this->period, ReportType::PERIOD);
        $htmlPeriod = view('reports.report-card', ['data' => $dtoPeriod])->render();

        $this->assertEquals('Educación Básica Secundaria', $dtoPeriod->section->academic_program);
        $this->assertStringContainsString('Educación Básica Secundaria', $htmlPeriod);

        // 6b. Boletín Final
        $dtoFinal = $this->builder->buildReportData($chain['enrollment'], null, ReportType::FINAL);
        $htmlFinal = view('reports.report-card', ['data' => $dtoFinal])->render();

        $this->assertEquals('Educación Básica Secundaria', $dtoFinal->section->academic_program);
        $this->assertStringContainsString('Educación Básica Secundaria', $htmlFinal);
    }
}
