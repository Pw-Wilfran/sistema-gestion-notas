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
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol04ReportCardStudentDocumentReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected CourseSubject $courseSubject;
    protected User $studentUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected string $expectedDocument = '1098765432';
    protected string $loginUsername = 'carlos123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'        => 'Colegio San Mateo',
            'city'        => 'Santander de Quilichao',
            'is_active'   => true,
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

        GradingScale::create([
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

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Humanidades',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Lengua Castellana',
            'code'           => 'ESP-9',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9A',
            'is_active'        => true,
        ]);

        // Usuario estudiante con username deliberadamente distinto al documento legal
        $this->studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'username'       => $this->loginUsername,
            'is_active'      => true,
        ]);

        // Estudiante con su documento legal registrado en students.document
        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => $this->expectedDocument,
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);
    }

    /**
     * Regresión H-BOL-04:
     * Verifica que ReportDataBuilder::buildReportData asigna Student::$document a $data->student->document
     * en lugar de User::$username.
     */
    public function test_report_card_uses_student_document_instead_of_username(): void
    {
        // 1. Confirmar estado de datos en la base de datos
        $this->assertEquals($this->loginUsername, $this->studentUser->username);
        $this->assertEquals($this->expectedDocument, $this->student->document);
        $this->assertNotEquals($this->loginUsername, $this->expectedDocument);

        // 2. Ejecutar ReportDataBuilder real
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        // 3. Inspeccionar el DTO generado
        $actualDtoDocument = $reportData->student->document;

        // 4. Renderizar vista del boletín
        $html = view('reports.report-card', ['data' => $reportData])->render();

        dump([
            'test'                     => 'test_report_card_uses_student_document_instead_of_username',
            'expected_document'        => $this->expectedDocument,
            'actual_dto_document'      => $actualDtoDocument,
            'user_username'            => $this->loginUsername,
            'html_contains_expected'   => str_contains($html, $this->expectedDocument),
            'html_contains_username'   => str_contains($html, $this->loginUsername),
        ]);

        // ASERCIONES DE REGRESIÓN:
        // El DTO debe contener el documento legal del estudiante
        $this->assertEquals(
            $this->expectedDocument,
            $actualDtoDocument,
            "El boletín debe contener el documento del estudiante '{$this->expectedDocument}', pero obtuvo '{$actualDtoDocument}'."
        );

        // Aserción en HTML del boletín
        $this->assertStringContainsString(
            $this->expectedDocument,
            $html,
            "El HTML del boletín no contiene el documento de identidad legal '{$this->expectedDocument}'."
        );
    }
}
