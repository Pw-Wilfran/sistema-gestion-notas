<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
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
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol05ReportCardSubjectCountReproductionTest extends TestCase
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
    protected User $studentUser;
    protected User $adminUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected Area $area;
    protected Subject $subjectMath;
    protected Subject $subjectSpanish;
    protected CourseSubject $courseSubjectMath;
    protected CourseSubject $courseSubjectSpanish;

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
            'percentage'       => 25.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Periodo',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-16',
            'end_date'         => '2026-06-30',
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

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-1',
            'shift'            => 'MORNING',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $this->adminUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Sistema',
            'email'          => 'admin@iecanoas.edu.co',
            'username'       => 'admin123',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $this->studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'email'          => 'carlos.gomez@iecanoas.edu.co',
            'username'       => 'carlos123',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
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
            'name'           => 'Educación Básica',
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

        $this->subjectSpanish = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Lengua Castellana',
            'code'           => 'LEN9',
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

        $this->courseSubjectSpanish = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subjectSpanish->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);
    }

    /**
     * Caso 1 (Reproducción exacta del síntoma observado: Asignaturas en tabla > 0, Resumen = 0):
     * En el Periodo 1 el estudiante tiene resultados para 2 asignaturas (Matemáticas y Lengua).
     * En el Periodo 2 aún no tiene resultados calculados.
     * ReportDataBuilder construye las filas acumuladas (relevantPeriodIds = [P1, P2]),
     * por lo que el boletín renderiza las 2 asignaturas en la tabla.
     * Sin embargo, StudentSummaryService cuenta estrictamente PeriodResult::where('period_id', P2),
     * produciendo summary->total_subjects = 0.
     */
    public function test_period_report_card_shows_subjects_in_table_but_summary_shows_zero_subjects(): void
    {
        // 1. Crear resultados de periodo exclusivamente en el Periodo 1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->courseSubjectSpanish->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APPROVED',
        ]);

        // 2. Construir los datos del boletín para el Periodo 2
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, $this->period2, ReportType::PERIOD);

        // 3. Renderizar el HTML de la vista
        $html = view('reports.report-card', ['data' => $data])->render();

        $tableSubjectCount = count($data->subjects);
        $summarySubjectCount = $data->summary->total_subjects;

        // Diagnóstico visual obligatorio en la ejecución de la prueba
        dump([
            'caso'                    => 'Caso 1: P1 con 2 notas, P2 con 0 notas',
            'filas_asignaturas_tabla' => $tableSubjectCount,
            'summary_total_subjects'  => $summarySubjectCount,
            'html_contiene_cero'      => str_contains($html, 'Número de asignaturas:</strong> 0'),
            'discrepancia_detectada'  => ($tableSubjectCount !== $summarySubjectCount),
        ]);

        // Evidencia en HTML: confirma que el HTML renderiza el número de asignaturas corregido (2) y ya no 0
        $this->assertStringContainsString("Número de asignaturas:</strong> {$tableSubjectCount}", $html);
        $this->assertStringNotContainsString('Número de asignaturas:</strong> 0', $html);

        // Confirmar que la tabla tiene 2 filas de asignaturas
        $this->assertCount(2, $data->subjects);

        // ASERCIÓN QUE DEBE DEMOSTRAR EL DESALINEAMIENTO:
        // El resumen debería coincidir con las asignaturas mostradas en el boletín.
        // Al existir el bug, $summarySubjectCount es 0 mientras que $tableSubjectCount es 2.
        $this->assertEquals(
            $tableSubjectCount,
            $summarySubjectCount,
            "H-BOL-05 CONFIRMADO: La tabla del boletín renderiza {$tableSubjectCount} asignaturas, pero el resumen indica 'Número de asignaturas: {$summarySubjectCount}'."
        );
    }

    /**
     * Caso 2 (Desalineamiento a través del flujo completo de ReportCardService con prerrequisitos cumplidos):
     * En el Periodo 1 el estudiante tiene 2 asignaturas evaluadas.
     * En el Periodo 2 solo 1 de las asignaturas tiene resultado calculado.
     * validatePrerequisites() pasa porque existe al menos 1 resultado en el Periodo 2.
     * La tabla del boletín muestra las 2 asignaturas (con columna P1 llena y P2 parcial).
     * Pero el resumen indica 'Número de asignaturas: 1' (desalineado con las 2 mostradas en la tabla).
     */
    public function test_period_report_card_via_service_has_misaligned_subject_count(): void
    {
        // P1: Matemáticas y Lengua
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->courseSubjectSpanish->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APPROVED',
        ]);

        // P2: Solo Matemáticas
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period2->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        // Ejecutar el servicio real de boletines
        $reportCardService = app(ReportCardService::class);
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, $this->period2, ReportType::PERIOD);

        $tableSubjectCount = count($data->subjects);
        $summarySubjectCount = $data->summary->total_subjects;

        // Diagnóstico visual
        dump([
            'caso'                    => 'Caso 2: P1 con 2 notas, P2 con 1 nota',
            'filas_asignaturas_tabla' => $tableSubjectCount,
            'summary_total_subjects'  => $summarySubjectCount,
            'discrepancia_detectada'  => ($tableSubjectCount !== $summarySubjectCount),
        ]);

        // Confirmar que la tabla tiene 2 filas de asignaturas
        $this->assertCount(2, $data->subjects);

        // ASERCIÓN QUE DEBE DEMOSTRAR EL DESALINEAMIENTO:
        // La tabla muestra 2 materias, pero el resumen dice 1.
        $this->assertEquals(
            $tableSubjectCount,
            $summarySubjectCount,
            "H-BOL-05 CONFIRMADO: La tabla del boletín renderiza {$tableSubjectCount} asignaturas, pero el resumen indica 'Número de asignaturas: {$summarySubjectCount}'."
        );
    }

    /**
     * Caso 3 (Contraste con Boletín Final):
     * En el Boletín Final, tanto ReportDataBuilder como StudentSummaryService consultan
     * la tabla final_subject_results para la matrícula. Por tanto, en el boletín final
     * las filas y el contador total_subjects sí permanecen alineados.
     */
    public function test_final_report_card_subject_count_matches_final_subject_results(): void
    {
        \App\Models\FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 1,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        \App\Models\FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubjectSpanish->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'final_average'     => 3.8,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 2,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        \App\Models\FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->gradingScale->id,
            'final_average'    => 3.9,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => true,
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);

        $tableSubjectCount = count($data->subjects);
        $summarySubjectCount = $data->summary->total_subjects;

        dump([
            'caso'                    => 'Caso 3: Boletín Final con 2 materias consolidadas',
            'filas_asignaturas_tabla' => $tableSubjectCount,
            'summary_total_subjects'  => $summarySubjectCount,
            'alineacion_en_final'     => ($tableSubjectCount === $summarySubjectCount),
        ]);

        // En el boletín final sí coinciden porque ambos leen final_subject_results
        $this->assertEquals(2, $tableSubjectCount);
        $this->assertEquals(2, $summarySubjectCount);
        $this->assertEquals($tableSubjectCount, $summarySubjectCount);
    }
}
