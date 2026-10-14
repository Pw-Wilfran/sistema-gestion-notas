<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Course;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Models\ReportObservation;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\Generators\PdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol03ReportCardGeneralObservationReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $gradingScale;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Course $course;
    protected Section $section;
    protected Teacher $teacher;
    protected Student $student;
    protected Enrollment $enrollment;
    protected Area $area;
    protected Subject $subjectMath;
    protected CourseSubject $courseSubjectMath;
    protected PeriodResult $periodResult;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'        => 'Institución Educativa Canoas',
            'city'        => 'Santander de Quilichao',
            'department'  => 'Cauca',
            'district'    => 'Resguardo Indígena de Canoas',
            'nit'         => '900123456-1',
            'dane_code'   => '123456789012',
            'icfes_code'  => '123456',
            'rector_name' => 'Dr. Roberto Gómez',
            'address'     => 'Vereda Las Vueltas',
            'email'       => 'rectoria@iecanoas.edu.co',
            'phone'       => '3101234567',
            'is_active'   => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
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
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BAS',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'is_passing'        => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->period1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Periodo',
            'number'           => 1,
            'percentage'       => 50.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Periodo',
            'number'           => 2,
            'percentage'       => 50.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $teacherUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'Docente',
            'email'          => 'profesor@iecanoas.edu.co',
            'username'       => 'profesor1',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $teacherRole = Role::where('name', 'DOCENTE')->first();
        $teacherUser->roles()->attach($teacherRole->id);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '123456789',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'     => $this->institution->id,
            'course_id'          => $this->course->id,
            'academic_year_id'   => $this->academicYear->id,
            'name'               => '9-1',
            'director_teacher_id'=> $this->teacher->id,
            'shift'              => 'MORNING',
            'capacity'           => 30,
            'is_active'          => true,
        ]);

        $studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'email'          => 'carlos@iecanoas.edu.co',
            'username'       => 'carlos123',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        $studentUser->roles()->attach($studentRole->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => '1098765432',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas y Lógica',
            'is_active'      => true,
        ]);

        $this->subjectMath = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT9',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->courseSubjectMath = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subjectMath->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->periodResult = PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);
    }

    /**
     * Valida que en boletín de PERIODO:
     * 1. La observación general existente en BD llega al DTO ReportCardData.
     * 2. La observación específica de asignatura continúa apareciendo en la tabla.
     * 3. La observación general APARECE en el HTML generado dentro de la sección correspondiente.
     * 4. La observación general APARECE en el PDF compilado.
     */
    public function test_period_report_card_renders_general_observation_in_html_and_pdf(): void
    {
        $testGeneralText = 'OBSERVACION GENERAL PRUEBA 12345';
        $testSubjectText = 'OBSERVACION MATEMATICAS ESPECIFICA 98765';

        // 1. Crear la observación general (course_subject_id = null)
        $generalObs = ReportObservation::create([
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => null, // NULL = General
            'type'              => 'GENERAL',
            'observation'       => $testGeneralText,
        ]);

        // 2. Crear una observación específica de materia (course_subject_id != null)
        $subjectObs = ReportObservation::create([
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => $this->courseSubjectMath->id, // Materia
            'type'              => 'ACADEMIC',
            'observation'       => $testSubjectText,
        ]);

        // VERIFICACIÓN 1: Comprobar que ambas observaciones existen en BD
        $this->assertDatabaseHas('report_observations', [
            'id'                => $generalObs->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => null,
            'observation'       => $testGeneralText,
        ]);

        $this->assertDatabaseHas('report_observations', [
            'id'                => $subjectObs->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'observation'       => $testSubjectText,
        ]);

        // VERIFICACIÓN 2: ReportDataBuilder obtiene la observación general y llega al DTO
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);

        $this->assertEquals(
            $testGeneralText,
            $data->generalObservation,
            'El DTO ReportCardData->generalObservation debe contener exactamente el texto de BD'
        );

        $this->assertEquals(
            $testSubjectText,
            $data->subjects[0]->observation,
            'El DTO ReportCardData->subjects[0]->observation debe contener la observación de la materia'
        );

        // VERIFICACIÓN 3: Renderizado Blade
        $html = view('reports.report-card', ['data' => $data])->render();

        // La sección "Observaciones Generales" existe
        $this->assertStringContainsString('Observaciones Generales', $html);

        // La observación específica de asignatura continúa apareciendo en la tabla
        $this->assertStringContainsString(
            $testSubjectText,
            $html,
            'La observación por asignatura debe continuar apareciendo en la fila de la materia'
        );

        // CORRECCIÓN H-BOL-03 & H-BOL-OBS-GEN-17: La observación general APARECE en el HTML generado
        $this->assertStringContainsString(
            $testGeneralText,
            $html,
            'El HTML generado debe contener el texto de la observación general'
        );
        $this->assertStringContainsString(
            'obs-general-text',
            $html,
            'El HTML debe utilizar la clase de contenido de observación general'
        );

        // H-BOL-OBS-GEN-17: Las tres líneas físicas PERMANECEN visibles con el texto
        $this->assertStringContainsString(
            '<table class="t-obs-lines">',
            $html,
            'La tabla t-obs-lines debe permanecer visible incluso cuando hay texto'
        );
        $this->assertStringContainsString(
            'font-style: italic',
            $html,
            'Los estilos de la observación general deben incluir cursiva'
        );

        // VERIFICACIÓN 4: Renderizado PDF
        $pdfGenerator = app(PdfGenerator::class);
        $pdf = $pdfGenerator->render($data);

        // En el PDF compilado con DejaVu Sans, los streams están comprimidos con flate/gzip.
        // Descomprimimos los streams para verificar la presencia del texto en UTF-16BE.
        $utf16General = mb_convert_encoding($testGeneralText, 'UTF-16BE', 'UTF-8');
        $pdfContainsText = false;
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdf, $streamMatches);
        foreach ($streamMatches[1] as $stream) {
            $decomp = @gzuncompress($stream) ?: @gzinflate($stream) ?: $stream;
            if (str_contains($decomp, $utf16General) || str_contains($decomp, $testGeneralText)) {
                $pdfContainsText = true;
                break;
            }
        }

        $this->assertTrue(
            $pdfContainsText,
            'El PDF generado debe contener los bytes de la observación general dentro de sus streams'
        );
    }

    /**
     * Valida que en boletín FINAL:
     * La observación general del último periodo llega al DTO y APARECE en el HTML generado.
     */
    public function test_final_report_card_renders_general_observation_in_html_and_pdf(): void
    {
        $testFinalGeneralText = 'OBSERVACION GENERAL FINAL 67890';

        // Observación general en el periodo 2 (último periodo)
        ReportObservation::create([
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period2->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => $testFinalGeneralText,
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);

        // En el DTO llega la observación del último periodo
        $this->assertEquals(
            $testFinalGeneralText,
            $data->generalObservation,
            'En boletín final el DTO obtiene la observación general del último periodo'
        );

        $html = view('reports.report-card', ['data' => $data])->render();

        // En Blade APARECE la observación general
        $this->assertStringContainsString(
            $testFinalGeneralText,
            $html,
            'En boletín final el HTML debe contener la observación general'
        );

        // En PDF se compila correctamente
        $pdfGenerator = app(PdfGenerator::class);
        $pdf = $pdfGenerator->render($data);
        $utf16Final = mb_convert_encoding($testFinalGeneralText, 'UTF-16BE', 'UTF-8');

        $pdfContainsText = false;
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdf, $streamMatches);
        foreach ($streamMatches[1] as $stream) {
            $decomp = @gzuncompress($stream) ?: @gzinflate($stream) ?: $stream;
            if (str_contains($decomp, $utf16Final) || str_contains($decomp, $testFinalGeneralText)) {
                $pdfContainsText = true;
                break;
            }
        }

        $this->assertTrue(
            $pdfContainsText,
            'En boletín final el PDF debe contener la observación general'
        );
    }

    /**
     * Valida que cuando NO existe observación general:
     * Se conservan exactamente las tres líneas vacías para permitir anotaciones manuales.
     */
    public function test_when_no_general_observation_exists_three_blank_lines_are_preserved(): void
    {
        // No creamos ninguna observación general
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);

        $this->assertEmpty(
            $data->generalObservation,
            'El DTO generalObservation debe estar vacío cuando no existe observación'
        );

        $html = view('reports.report-card', ['data' => $data])->render();

        // Debe conservar la tabla t-obs-lines con los 3 renglones vacíos
        $this->assertStringContainsString(
            '<table class="t-obs-lines">',
            $html,
            'Cuando no hay observación general, la tabla t-obs-lines debe seguir existiendo'
        );
        $this->assertStringNotContainsString(
            'class="obs-general-text"',
            $html,
            'Cuando no hay observación general, no debe renderizarse texto de observación'
        );
        $this->assertEquals(
            3,
            substr_count($html, '<td></td>'),
            'Deben existir exactamente 3 filas vacías <td></td> para los renglones en blanco'
        );
    }

    /**
     * Valida que una observación general de hasta 350 caracteres (límite máximo):
     * 1. Se distribuye sobre las tres líneas fijas sin desbordar el contenedor.
     * 2. Las tres líneas físicas siguen presentes en la tabla.
     * 3. El PDF generado compila exitosamente en exactamente 1 sola página sin desbordar hacia una segunda.
     */
    public function test_general_observation_with_max_length_preserves_three_lines_and_single_page(): void
    {
        $maxText = 'El estudiante ha demostrado un compromiso constante y una actitud ejemplar a lo largo del periodo academico, entregando puntualmente sus compromisos escolares y manteniendo un trato respetuoso hacia todos sus companeros y los docentes de la institucion. Se le felicita por su esfuerzo y motivacion permanente para alcanzar las metas propuestas del ano.';

        ReportObservation::create([
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => $maxText,
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);

        $this->assertEquals($maxText, $data->generalObservation);

        $html = view('reports.report-card', ['data' => $data])->render();

        // 1. La tabla t-obs-lines está presente
        $this->assertStringContainsString('<table class="t-obs-lines">', $html);

        // 2. El texto en cursiva está presente
        $this->assertStringContainsString('obs-general-text', $html);

        // 3. Renderizar PDF y verificar que se compila en UNA SOLA PÁGINA (sin desborde por la observación)
        $pdfGenerator = app(PdfGenerator::class);
        $pdf = $pdfGenerator->render($data);

        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pageMatches);
        $pageCount = count($pageMatches[0]);

        $this->assertEquals(
            1,
            $pageCount,
            'El boletín con observación general de longitud máxima debe compilar en exactamente 1 sola página'
        );
    }
}
