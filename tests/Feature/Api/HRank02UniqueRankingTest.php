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
use App\Models\FinalSubjectResult;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Enums\ReportType;
use App\Services\StudentSummaryService;
use App\Services\FinalResultService;
use App\Services\ReportDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HRank02UniqueRankingTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected Course $course;
    protected Section $sectionA;
    protected Section $sectionB;
    protected CourseSubject $courseSubject1;
    protected CourseSubject $courseSubject2;
    protected Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio H-RANK-02',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Cuantitativo',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Bajo', 'min_score' => 0.0, 'max_score' => 2.99, 'order' => 1, 'is_passing' => false]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Básico', 'min_score' => 3.0, 'max_score' => 3.99, 'order' => 2, 'is_passing' => true]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Alto', 'min_score' => 4.0, 'max_score' => 4.59, 'order' => 3, 'is_passing' => true]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Superior', 'min_score' => 4.6, 'max_score' => 5.0, 'order' => 4, 'is_passing' => true]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Periodo',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 10,
            'academic_stage' => 'ACADEMIC',
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $this->sectionB = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '10-B',
            'is_active'        => true,
        ]);

        $area = Area::create(['institution_id' => $this->institution->id, 'name' => 'Ciencias', 'is_active' => true]);
        $s1 = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Física', 'code' => 'FIS', 'is_active' => true]);
        $s2 = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Química', 'code' => 'QUI', 'is_active' => true]);

        $this->courseSubject1 = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $s1->id, 'is_active' => true]);
        $this->courseSubject2 = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $s2->id, 'is_active' => true]);

        $teacherUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->teacher = Teacher::create(['institution_id' => $this->institution->id, 'user_id' => $teacherUser->id, 'document' => 'DOC-PROF', 'is_active' => true]);

        // Asignaciones sección A
        AcademicAssignment::create(['institution_id' => $this->institution->id, 'academic_year_id' => $this->academicYear->id, 'course_subject_id' => $this->courseSubject1->id, 'section_id' => $this->sectionA->id, 'teacher_id' => $this->teacher->id, 'is_active' => true]);
        AcademicAssignment::create(['institution_id' => $this->institution->id, 'academic_year_id' => $this->academicYear->id, 'course_subject_id' => $this->courseSubject2->id, 'section_id' => $this->sectionA->id, 'teacher_id' => $this->teacher->id, 'is_active' => true]);

        // Asignaciones sección B
        AcademicAssignment::create(['institution_id' => $this->institution->id, 'academic_year_id' => $this->academicYear->id, 'course_subject_id' => $this->courseSubject1->id, 'section_id' => $this->sectionB->id, 'teacher_id' => $this->teacher->id, 'is_active' => true]);
        AcademicAssignment::create(['institution_id' => $this->institution->id, 'academic_year_id' => $this->academicYear->id, 'course_subject_id' => $this->courseSubject2->id, 'section_id' => $this->sectionB->id, 'teacher_id' => $this->teacher->id, 'is_active' => true]);
    }

    protected function createStudentWithNames(string $firstName, string $lastName, string $doc, ?Section $section = null): Enrollment
    {
        $targetSection = $section ?? $this->sectionA;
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

        return Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $targetSection->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);
    }

    /**
     * Requisito 1: Cuatro estudiantes con 4.80, 4.80, 4.50 y 4.20 obtienen puestos 1, 2, 3, 4.
     */
    public function test_req_1_four_students_with_tie_receive_unique_consecutive_positions_1_to_4(): void
    {
        $stA = $this->createStudentWithNames('Carlos', 'Alvarez', 'DOC-A');
        $stB = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-B');
        $stC = $this->createStudentWithNames('Camilo', 'Castro', 'DOC-C');
        $stD = $this->createStudentWithNames('Daniel', 'Duran', 'DOC-D');

        // PeriodResult
        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.80]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.80]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.50]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stD->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.20]);
        }

        // FinalResult
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stC->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stD->id, 'final_average' => 4.20, 'final_status' => 'APPROVED']);

        // 1. Validar Ranquin Periódico
        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);

        $this->assertEquals(1, $rankings[$stA->id], 'Alvarez (4.80) debe ser puesto 1');
        $this->assertEquals(2, $rankings[$stB->id], 'Benitez (4.80) debe ser puesto 2');
        $this->assertEquals(3, $rankings[$stC->id], 'Castro (4.50) debe ser puesto 3');
        $this->assertEquals(4, $rankings[$stD->id], 'Duran (4.20) debe ser puesto 4');

        // 2. Validar Ranquin Final
        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);

        $this->assertEquals(1, FinalResult::where('enrollment_id', $stA->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $stB->id)->value('ranking_position'));
        $this->assertEquals(3, FinalResult::where('enrollment_id', $stC->id)->value('ranking_position'));
        $this->assertEquals(4, FinalResult::where('enrollment_id', $stD->id)->value('ranking_position'));
    }

    /**
     * Requisito 2: Tres estudiantes empatados y uno con menor promedio: puestos 1, 2, 3, 4.
     */
    public function test_req_2_three_tied_students_receive_consecutive_positions_1_to_4(): void
    {
        $st1 = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-1');
        $st2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-2');
        $st3 = $this->createStudentWithNames('Carlos', 'Castro', 'DOC-3');
        $st4 = $this->createStudentWithNames('Daniel', 'Duran', 'DOC-4');

        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.70]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.70]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st3->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.70]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st4->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 3.90]);
        }

        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'final_average' => 4.70, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'final_average' => 4.70, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st3->id, 'final_average' => 4.70, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st4->id, 'final_average' => 3.90, 'final_status' => 'APPROVED']);

        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);

        $this->assertEquals(1, $rankings[$st1->id]);
        $this->assertEquals(2, $rankings[$st2->id]);
        $this->assertEquals(3, $rankings[$st3->id]);
        $this->assertEquals(4, $rankings[$st4->id]);

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);

        $this->assertEquals(1, FinalResult::where('enrollment_id', $st1->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $st2->id)->value('ranking_position'));
        $this->assertEquals(3, FinalResult::where('enrollment_id', $st3->id)->value('ranking_position'));
        $this->assertEquals(4, FinalResult::where('enrollment_id', $st4->id)->value('ranking_position'));
    }

    /**
     * Requisito 3: Todos los promedios diferentes: se conserva el orden natural.
     */
    public function test_req_3_distinct_averages_preserve_natural_descending_order(): void
    {
        // Nótese que los apellidos están en orden inverso al promedio para verificar que el promedio manda
        $stX = $this->createStudentWithNames('Zoe', 'Zapata', 'DOC-X'); // 4.90
        $stY = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-Y'); // 4.10

        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stX->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.90]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stY->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.10]);
        }

        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stX->id, 'final_average' => 4.90, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stY->id, 'final_average' => 4.10, 'final_status' => 'APPROVED']);

        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);

        $this->assertEquals(1, $rankings[$stX->id], 'Zapata (4.90) debe ser 1 a pesar de su apellido');
        $this->assertEquals(2, $rankings[$stY->id], 'Alvarez (4.10) debe ser 2');

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);

        $this->assertEquals(1, FinalResult::where('enrollment_id', $stX->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $stY->id)->value('ranking_position'));
    }

    /**
     * Requisito 4: Repetir el cálculo con los mismos datos: los puestos no cambian (determinismo absoluto).
     */
    public function test_req_4_recalculation_with_same_data_is_completely_deterministic(): void
    {
        $st1 = $this->createStudentWithNames('Carlos', 'Alvarez', 'DOC-1');
        $st2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-2');

        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.50]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.50]);
        }

        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);

        $summaryService = app(StudentSummaryService::class);
        $finalService = app(FinalResultService::class);

        for ($i = 0; $i < 5; $i++) {
            $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);
            $this->assertEquals(1, $rankings[$st1->id]);
            $this->assertEquals(2, $rankings[$st2->id]);

            $finalService->calculateRanking($this->sectionA->id);
            $this->assertEquals(1, FinalResult::where('enrollment_id', $st1->id)->value('ranking_position'));
            $this->assertEquals(2, FinalResult::where('enrollment_id', $st2->id)->value('ranking_position'));
        }
    }

    /**
     * Requisito 5: Promedios que empatan por redondeo a 2 decimales conservan la regla de precisión existente.
     */
    public function test_req_5_averages_tied_after_2_decimal_rounding_are_safely_disambiguated(): void
    {
        $stR1 = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-R1');
        $stR2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-R2');

        // Notas que dan 4.754 y 4.746 (ambas se redondean a 4.75 según la regla actual)
        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stR1->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.754]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stR2->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.746]);
        }

        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);

        // Al redondear a 4.75 ambos, se desempatan determinísticamente por apellidos
        $this->assertEquals(1, $rankings[$stR1->id]);
        $this->assertEquals(2, $rankings[$stR2->id]);
    }

    /**
     * Requisito 6: Estudiantes de secciones diferentes no compiten entre sí (aislamiento estricto).
     */
    public function test_req_6_students_from_different_sections_remain_strictly_isolated(): void
    {
        // Sección A
        $stA1 = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-A1', $this->sectionA);
        $stA2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-A2', $this->sectionA);

        // Sección B
        $stB1 = $this->createStudentWithNames('Carlos', 'Castro', 'DOC-B1', $this->sectionB);
        $stB2 = $this->createStudentWithNames('Daniel', 'Duran', 'DOC-B2', $this->sectionB);

        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA1->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.50]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA2->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.50]);

            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB1->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.90]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB2->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.10]);
        }

        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA1->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA2->id, 'final_average' => 4.50, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB1->id, 'final_average' => 4.90, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB2->id, 'final_average' => 4.10, 'final_status' => 'APPROVED']);

        $summaryService = app(StudentSummaryService::class);
        $rankA = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);
        $rankB = $summaryService->calculateSectionPeriodRankings($this->sectionB->id, $this->period->id);

        $this->assertEquals(1, $rankA[$stA1->id]);
        $this->assertEquals(2, $rankA[$stA2->id]);
        $this->assertArrayNotHasKey($stB1->id, $rankA);

        $this->assertEquals(1, $rankB[$stB1->id]);
        $this->assertEquals(2, $rankB[$stB2->id]);
        $this->assertArrayNotHasKey($stA1->id, $rankB);

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);
        $finalService->calculateRanking($this->sectionB->id);

        $this->assertEquals(1, FinalResult::where('enrollment_id', $stA1->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $stA2->id)->value('ranking_position'));
        $this->assertEquals(1, FinalResult::where('enrollment_id', $stB1->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $stB2->id)->value('ranking_position'));
    }

    /**
     * Requisito 7: Ranquin periódico con notas incompletas: conserva el comportamiento de invalidez por sección (H-BOL-07).
     */
    public function test_req_7_incomplete_grades_in_period_invalidates_ranking_for_entire_section(): void
    {
        $st1 = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-1');
        $st2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-2');

        // Estudiante 1 tiene ambas materias
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'period_id' => $this->period->id, 'course_subject_id' => $this->courseSubject1->id, 'subject_average' => 4.50]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'period_id' => $this->period->id, 'course_subject_id' => $this->courseSubject2->id, 'subject_average' => 4.50]);

        // Estudiante 2 SOLO tiene una materia (le falta Química)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'period_id' => $this->period->id, 'course_subject_id' => $this->courseSubject1->id, 'subject_average' => 5.00]);

        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings($this->sectionA->id, $this->period->id);

        $this->assertNull($rankings[$st1->id], 'Al faltar notas de un compañero, el puesto debe ser null para todos');
        $this->assertNull($rankings[$st2->id]);
    }

    /**
     * Requisito 8: Ranquin final: los promedios oficiales permanecen intactos antes y después del recálculo.
     */
    public function test_req_8_final_result_averages_remain_completely_unmodified(): void
    {
        $st1 = $this->createStudentWithNames('Ana', 'Alvarez', 'DOC-1');
        $st2 = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-2');

        $fr1 = FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);
        $fr2 = FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);

        $fr1->refresh();
        $fr2->refresh();

        $this->assertEquals(4.80, (float) $fr1->final_average, 'El promedio de st1 debe permanecer exactamente 4.80');
        $this->assertEquals(4.80, (float) $fr2->final_average, 'El promedio de st2 debe permanecer exactamente 4.80');
        $this->assertEquals(1, $fr1->ranking_position);
        $this->assertEquals(2, $fr2->ranking_position);
    }

    /**
     * Requisito 9: Boletín periódico y boletín final muestran los puestos resultantes correctamente en HTML.
     */
    public function test_req_9_report_cards_render_unique_positions_correctly(): void
    {
        $stA = $this->createStudentWithNames('Carlos', 'Alvarez', 'DOC-A');
        $stB = $this->createStudentWithNames('Bernardo', 'Benitez', 'DOC-B');

        foreach ([$this->courseSubject1, $this->courseSubject2] as $cs) {
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.80]);
            PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB->id, 'period_id' => $this->period->id, 'course_subject_id' => $cs->id, 'subject_average' => 4.80]);
        }

        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stA->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);
        FinalResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $stB->id, 'final_average' => 4.80, 'final_status' => 'APPROVED']);

        $finalService = app(FinalResultService::class);
        $finalService->calculateRanking($this->sectionA->id);

        $builder = app(ReportDataBuilder::class);

        // 1. Boletín Periódico
        $dataPeriodA = $builder->buildReportData($stA, $this->period, ReportType::PERIOD);
        $dataPeriodB = $builder->buildReportData($stB, $this->period, ReportType::PERIOD);

        $htmlPeriodA = view('reports.report-card', ['data' => $dataPeriodA])->render();
        $htmlPeriodB = view('reports.report-card', ['data' => $dataPeriodB])->render();

        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de 2', preg_replace('/\s+/', ' ', $htmlPeriodA));
        $this->assertStringContainsString('Puesto del estudiante:</strong> 2 de 2', preg_replace('/\s+/', ' ', $htmlPeriodB));

        // 2. Boletín Final
        $dataFinalA = $builder->buildReportData($stA, null, ReportType::FINAL);
        $dataFinalB = $builder->buildReportData($stB, null, ReportType::FINAL);

        $htmlFinalA = view('reports.report-card', ['data' => $dataFinalA])->render();
        $htmlFinalB = view('reports.report-card', ['data' => $dataFinalB])->render();

        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 entre 2 estudiantes', preg_replace('/\s+/', ' ', $htmlFinalA));
        $this->assertStringContainsString('Puesto del estudiante:</strong> 2 entre 2 estudiantes', preg_replace('/\s+/', ' ', $htmlFinalB));
    }
}
