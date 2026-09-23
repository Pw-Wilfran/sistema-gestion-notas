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
use App\Models\FinalResult;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\Generators\PdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol07ReportCardSubjectAreaAndHoursReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected Course $course;
    protected Area $area;
    protected Subject $subject;
    protected CourseSubject $courseSubject;
    protected Section $section;
    protected Student $student;
    protected Enrollment $enrollment;
    protected PeriodResult $periodResult;
    protected FinalSubjectResult $finalSubjectResult;

    protected string $areaName = 'Ciencias Naturales y Educación Ambiental';
    protected string $subjectName = 'Biología y Química';
    protected int $weeklyHours = 4;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        // 1. Institución
        $this->institution = Institution::create([
            'name'      => 'Institución Educativa Simón Bolívar',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        // 2. Sistema de Calificación y Escala
        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala Cuantitativa',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $gradingScale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Desempeño Alto',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        // 3. Año Académico
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // 4. Período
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

        // 5. Grado / Curso
        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        // 6. Área (Existe en BD)
        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => $this->areaName,
            'is_active'      => true,
        ]);

        // 7. Asignatura (Existe en BD y pertenece al Área)
        $this->subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => $this->subjectName,
            'code'           => 'BIO-9',
            'is_active'      => true,
        ]);

        // 8. CourseSubject (Existe en BD con horas semanales configuradas)
        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject->id,
            'weekly_hours'   => $this->weeklyHours,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        // 9. Sección
        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-1',
            'is_active'        => true,
        ]);

        // 10. Estudiante y Matrícula
        $studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Laura',
            'last_name'      => 'Mendoza',
            'is_active'      => true,
        ]);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => '1061789456',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
        ]);

        // 11. Resultado de Período
        $this->periodResult = PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $gradingScale->id,
            'subject_average'   => 4.2,
            'approval_status'   => 'APPROVED',
        ]);

        // 12. Resultado Final de Asignatura y Resultado Final General
        $this->finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $gradingScale->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'grading_scale_id'  => $gradingScale->id,
            'final_average'     => 4.2,
            'final_status'      => 'PROMOTED',
            'is_promoted'       => true,
        ]);
    }

    /**
     * Prueba 1: Verificar existencia y relaciones en BD y modelos Eloquent
     */
    public function test_area_and_weekly_hours_exist_in_database_and_models(): void
    {
        // El área existe en BD
        $this->assertDatabaseHas('areas', [
            'id'   => $this->area->id,
            'name' => $this->areaName,
        ]);

        // La asignatura pertenece obligatoriamente al área
        $this->assertEquals($this->area->id, $this->subject->area_id);
        $this->assertEquals($this->areaName, $this->subject->area->name);

        // CourseSubject tiene weekly_hours en BD
        $this->assertDatabaseHas('course_subjects', [
            'id'           => $this->courseSubject->id,
            'weekly_hours' => $this->weeklyHours,
        ]);
        $this->assertEquals(4, $this->courseSubject->weekly_hours);

        // Relación navegable desde CourseSubject hasta Area
        $this->assertEquals($this->areaName, $this->courseSubject->subject->area->name);
    }

    /**
     * Prueba 2: Verificar comportamiento en ReportDataBuilder y DTO (Boletín de Período)
     * Demuestra que los datos existen en BD pero NO son transferidos al DTO
     */
    public function test_period_report_data_builder_omits_area_and_weekly_hours_in_dto(): void
    {
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $this->assertCount(1, $reportData->subjects);
        $subjectRow = $reportData->subjects->first();

        // El DTO contiene la asignatura
        $this->assertEquals($this->subjectName, $subjectRow->subjectName);

        // El DTO NO contiene propiedad para Área
        $this->assertFalse(
            property_exists($subjectRow, 'area'),
            'SubjectReportRow no define la propiedad "area".'
        );
        $this->assertFalse(
            property_exists($subjectRow, 'areaName'),
            'SubjectReportRow no define la propiedad "areaName".'
        );

        // El DTO NO contiene propiedad para Horas Semanales
        $this->assertFalse(
            property_exists($subjectRow, 'weeklyHours'),
            'SubjectReportRow no define la propiedad "weeklyHours".'
        );
        $this->assertFalse(
            property_exists($subjectRow, 'hours'),
            'SubjectReportRow no define la propiedad "hours".'
        );
    }

    /**
     * Prueba 3: Verificar comportamiento en ReportDataBuilder y DTO (Boletín Final)
     * Demuestra que en boletín final tampoco se transfieren área ni horas semanales
     */
    public function test_final_report_data_builder_omits_area_and_weekly_hours_in_dto(): void
    {
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);

        $this->assertCount(1, $reportData->subjects);
        $subjectRow = $reportData->subjects->first();

        $this->assertEquals($this->subjectName, $subjectRow->subjectName);
        $this->assertFalse(property_exists($subjectRow, 'area'));
        $this->assertFalse(property_exists($subjectRow, 'weeklyHours'));
    }

    /**
     * Prueba 4: Verificar renderizado en Blade (report-card.blade.php)
     * Demuestra que el HTML no incluye el nombre del área ni la intensidad horaria
     */
    public function test_blade_view_does_not_render_area_nor_weekly_hours(): void
    {
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $html = view('reports.report-card', ['data' => $reportData])->render();

        // La asignatura sí se renderiza
        $this->assertStringContainsString($this->subjectName, $html);

        // El área NO se renderiza en ninguna parte del boletín
        $this->assertStringNotContainsString($this->areaName, $html);

        // No existe columna de Área
        $this->assertStringNotContainsString('>Área<', $html);
        $this->assertStringNotContainsString('>Area<', $html);

        // No existe columna de Horas o I.H.
        $this->assertStringNotContainsString('>I.H<', $html);
        $this->assertStringNotContainsString('>I.H.<', $html);
        $this->assertStringNotContainsString('>Horas<', $html);
    }

    /**
     * Prueba 5: Verificar PDF generado
     * Demuestra que en el PDF generado ni el área ni las horas semanales aparecen
     */
    public function test_generated_pdf_does_not_contain_area_nor_weekly_hours(): void
    {
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $pdfGenerator = app(PdfGenerator::class);
        $pdfOutput = $pdfGenerator->render($reportData);

        $this->assertNotEmpty($pdfOutput);

        // Descomprimir los flujos de contenido de Dompdf para inspeccionar el texto real
        $decompressedStreams = '';
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdfOutput, $matches);
        foreach ($matches[1] as $stream) {
            $decomp = @gzuncompress($stream) ?: @gzinflate($stream);
            if ($decomp !== false) {
                $decompressedStreams .= $decomp;
            }
        }

        // Dompdf con DejaVu Sans codifica los caracteres en UTF-16BE en los operadores TJ
        $subjectUtf16 = mb_convert_encoding($this->subjectName, 'UTF-16BE', 'UTF-8');
        $areaUtf16 = mb_convert_encoding($this->areaName, 'UTF-16BE', 'UTF-8');

        // El nombre de la asignatura sí fue renderizado en el PDF
        $this->assertStringContainsString($subjectUtf16, $decompressedStreams);

        // El nombre del área NO fue renderizado en el PDF
        $this->assertStringNotContainsString($areaUtf16, $decompressedStreams);
    }
}
