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
use App\Models\FinalResult;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use App\Services\FinalResultService;
use App\Services\Generators\PdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol07PeriodRankingReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Course $course;
    protected Area $area;
    protected Section $section;
    protected GradingSystem $gradingSystem;
    protected GradingScale $scale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Departamental San José',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala Cuantitativa',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->scale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period1 = Period::create([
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

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 25,
            'start_date'       => '2026-05-01',
            'end_date'         => '2026-07-31',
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

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Básicas',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);
    }

    protected function createStudentWithEnrollment(string $firstName, string $lastName, string $doc, string $status = 'ACTIVE'): array
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'is_active'      => true,
        ]);

        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => $status,
            'enrollment_date'  => '2026-02-01',
            'is_active'        => ($status === 'ACTIVE'),
        ]);

        return ['user' => $user, 'student' => $student, 'enrollment' => $enrollment];
    }

    protected function createCourseSubject(string $name, string $code): CourseSubject
    {
        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => $name,
            'code'           => $code,
            'is_active'      => true,
        ]);

        return CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);
    }

    /**
     * CASO 1: Ranking Básico
     * 3 estudiantes activos:
     * - Estudiante A: promedio 4.50 (Esperado puesto 1)
     * - Estudiante B: promedio 4.00 (Esperado puesto 2)
     * - Estudiante C: promedio 3.50 (Esperado puesto 3)
     */
    public function test_case_1_basic_period_ranking_behavior(): void
    {
        $cs1 = $this->createCourseSubject('Matemáticas', 'MAT-9');
        $cs2 = $this->createCourseSubject('Español', 'ESP-9');

        $stA = $this->createStudentWithEnrollment('Estudiante', 'A', '1001');
        $stB = $this->createStudentWithEnrollment('Estudiante', 'B', '1002');
        $stC = $this->createStudentWithEnrollment('Estudiante', 'C', '1003');

        // Notas Estudiante A: (4.5 + 4.5) / 2 = 4.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.50]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs2->id, 'subject_average' => 4.50]);

        // Notas Estudiante B: (4.0 + 4.0) / 2 = 4.00
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.00]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs2->id, 'subject_average' => 4.00]);

        // Notas Estudiante C: (3.5 + 3.5) / 2 = 3.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 3.50]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs2->id, 'subject_average' => 3.50]);

        // 1. Verificar lo que StudentSummaryService calcula actualmente
        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($stA['enrollment'], $this->period1);
        $summaryB = $summaryService->make($stB['enrollment'], $this->period1);
        $summaryC = $summaryService->make($stC['enrollment'], $this->period1);

        $this->assertEquals(4.50, $summaryA->average);
        $this->assertEquals(4.00, $summaryB->average);
        $this->assertEquals(3.50, $summaryC->average);

        // Total de estudiantes calculado por el servicio: 3
        $this->assertEquals(3, $summaryA->total_students);

        // DEMOSTRACIÓN DEL HALLAZGO: StudentSummaryService devuelve ranking_position = null
        $this->assertNull($summaryA->ranking_position, 'Actualmente ranking_position es null para período');
        $this->assertNull($summaryB->ranking_position);
        $this->assertNull($summaryC->ranking_position);

        // 2. Verificar lo que ReportDataBuilder entrega en el DTO
        $builder = app(ReportDataBuilder::class);
        $reportDataA = $builder->buildReportData($stA['enrollment'], $this->period1, ReportType::PERIOD);
        $this->assertNull($reportDataA->summary->ranking_position);

        // 3. Verificar lo que aparece en HTML
        $html = view('reports.report-card', ['data' => $reportDataA])->render();

        // En el HTML del boletín de período NO aparece el texto "Puesto del estudiante"
        $this->assertStringNotContainsString('Puesto del estudiante', $html);
    }

    /**
     * CASO 2: Empates
     * A = 4.50, B = 4.50, C = 3.50
     * Comprobar la regla real de FinalResultService::calculateRanking (Standard Competition: 1, 1, 3)
     */
    public function test_case_2_tie_breaking_behavior_in_existing_service(): void
    {
        $stA = $this->createStudentWithEnrollment('Estudiante', 'A', '2001');
        $stB = $this->createStudentWithEnrollment('Estudiante', 'B', '2002');
        $stC = $this->createStudentWithEnrollment('Estudiante', 'C', '2003');

        // Simulamos la creación de FinalResult para comprobar la regla existente de FinalResultService::calculateRanking
        $frA = FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA['enrollment']->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        $frB = FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB['enrollment']->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        $frC = FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC['enrollment']->id, 'final_average' => 3.50, 'final_status' => 'APPROVED']);

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->section->id);

        $frA->refresh();
        $frB->refresh();
        $frC->refresh();

        // Comprobamos empíricamente la regla de empates:
        // A tiene 1, B tiene 1 (empate), y C tiene 3 (salto por empate)
        $this->assertEquals(1, $frA->ranking_position, 'Estudiante A debe tener puesto 1');
        $this->assertEquals(1, $frB->ranking_position, 'Estudiante B debe tener puesto 1 por empate');
        $this->assertEquals(3, $frC->ranking_position, 'Estudiante C debe tener puesto 3 (salto de índice 1, 1, 3)');
    }

    /**
     * CASO 3: Notas Incompletas
     * Estudiante A: 6 materias calificadas con 4.0 cada una -> Promedio = 4.00
     * Estudiante B: 2 materias calificadas con 5.0 cada una (faltan 4 materias) -> ¿Qué promedio arroja?
     */
    public function test_case_3_incomplete_grades_behavior(): void
    {
        $subjects = [];
        for ($i = 1; $i <= 6; $i++) {
            $subjects[$i] = $this->createCourseSubject("Materia $i", "MAT-$i");
        }

        $stA = $this->createStudentWithEnrollment('Estudiante', 'Completo', '3001');
        $stB = $this->createStudentWithEnrollment('Estudiante', 'Incompleto', '3002');

        // Estudiante A: 6 materias con 4.0
        foreach ($subjects as $cs) {
            PeriodResult::create([
                'institution_id'    => $this->institution->id,
                'enrollment_id'     => $stA['enrollment']->id,
                'period_id'         => $this->period1->id,
                'course_subject_id' => $cs->id,
                'subject_average'   => 4.00,
            ]);
        }

        // Estudiante B: solo 2 materias con 5.0
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $stB['enrollment']->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $subjects[1]->id,
            'subject_average'   => 5.00,
        ]);
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $stB['enrollment']->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $subjects[2]->id,
            'subject_average'   => 5.00,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($stA['enrollment'], $this->period1);
        $summaryB = $summaryService->make($stB['enrollment'], $this->period1);

        // DEMOSTRACIÓN: StudentSummaryService calcula el promedio únicamente sobre las notas existentes
        // Para B: (5.0 + 5.0) / 2 = 5.00 (¡supera a A que tiene 4.00 en 6 materias!)
        $this->assertEquals(4.00, $summaryA->average);
        $this->assertEquals(5.00, $summaryB->average);

        // Si se hiciera ranking ciego con este promedio, el estudiante B (incompleto) obtendría el puesto 1
        $this->assertTrue($summaryB->average > $summaryA->average);
    }

    /**
     * CASO 4: Matrícula No Activa (INACTIVE / RETIRADO)
     * Estudiante D con matrícula INACTIVE no debe ser contado en total_students ni en group_average
     */
    public function test_case_4_inactive_enrollment_excluded_from_population(): void
    {
        $cs1 = $this->createCourseSubject('Matemáticas', 'MAT-94');

        $stActive1 = $this->createStudentWithEnrollment('Activo', '1', '4001', 'ACTIVE');
        $stActive2 = $this->createStudentWithEnrollment('Activo', '2', '4002', 'ACTIVE');
        $stInactive = $this->createStudentWithEnrollment('Inactivo', '3', '4003', 'INACTIVE');

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stActive1['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stActive2['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 3.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stInactive['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 5.0]);

        $summaryService = app(StudentSummaryService::class);
        $summary = $summaryService->make($stActive1['enrollment'], $this->period1);

        // total_students solo cuenta matrículas ACTIVE (debe ser 2, no 3)
        $this->assertEquals(2, $summary->total_students);

        // group_average solo promedia matrículas ACTIVE: (4.0 + 3.0) / 2 = 3.50 (no incluye el 5.0 del inactivo)
        $this->assertEquals(3.50, $summary->group_average);
    }

    /**
     * CASO 5: Períodos Diferentes
     * El ranking debe ser dinámico e independiente por período:
     * En P1: A=4.5 (Puesto 1), B=4.0 (Puesto 2), C=3.5 (Puesto 3)
     * En P2: A=3.5 (Puesto 3), B=4.5 (Puesto 1), C=4.0 (Puesto 2)
     */
    public function test_case_5_period_rankings_are_independent(): void
    {
        $cs1 = $this->createCourseSubject('Matemáticas', 'MAT-95');

        $stA = $this->createStudentWithEnrollment('Estudiante', 'A', '5001');
        $stB = $this->createStudentWithEnrollment('Estudiante', 'B', '5002');
        $stC = $this->createStudentWithEnrollment('Estudiante', 'C', '5003');

        // Periodo 1: A=4.5, B=4.0, C=3.5
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC['enrollment']->id, 'period_id' => $this->period1->id, 'course_subject_id' => $cs1->id, 'subject_average' => 3.5]);

        // Periodo 2: A=3.5, B=4.5, C=4.0
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA['enrollment']->id, 'period_id' => $this->period2->id, 'course_subject_id' => $cs1->id, 'subject_average' => 3.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB['enrollment']->id, 'period_id' => $this->period2->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC['enrollment']->id, 'period_id' => $this->period2->id, 'course_subject_id' => $cs1->id, 'subject_average' => 4.0]);

        $summaryService = app(StudentSummaryService::class);

        // Periodo 1 promedios
        $p1A = $summaryService->make($stA['enrollment'], $this->period1);
        $p1B = $summaryService->make($stB['enrollment'], $this->period1);
        $p1C = $summaryService->make($stC['enrollment'], $this->period1);

        $this->assertEquals(4.5, $p1A->average);
        $this->assertEquals(4.0, $p1B->average);
        $this->assertEquals(3.5, $p1C->average);

        // Periodo 2 promedios
        $p2A = $summaryService->make($stA['enrollment'], $this->period2);
        $p2B = $summaryService->make($stB['enrollment'], $this->period2);
        $p2C = $summaryService->make($stC['enrollment'], $this->period2);

        $this->assertEquals(3.5, $p2A->average);
        $this->assertEquals(4.5, $p2B->average);
        $this->assertEquals(4.0, $p2C->average);

        // Ambos períodos devuelven ranking_position = null actualmente
        $this->assertNull($p1A->ranking_position);
        $this->assertNull($p2A->ranking_position);

        // No existe registro persistido de posición para P1 ni P2
        $this->assertDatabaseMissing('period_results', ['enrollment_id' => $stA['enrollment']->id, 'period_id' => $this->period1->id, 'ranking_position' => 1]);
    }
}
