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
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StudentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TEST DE REGRESIÓN Y AISLAMIENTO - HALLAZGO H-BOL-CONF-01
 *
 * Objetivo: Validar que StudentSummaryService::calculateSectionPeriodRankings()
 * en su ruta fallback individual (cuando no recibe $context['section_assignments'])
 * restringe estrictamente las asignaciones académicas al academic_year_id de la sección,
 * evitando que asignaciones históricas activas de años anteriores contaminen las materias
 * esperadas, invaliden la completitud del estudiante y anulen su puesto en el boletín.
 */
class HBolConf01ReportCardFallbackAssignmentIsolationTest extends TestCase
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
    private StudentSummaryService $summaryService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test H-BOL-CONF-01',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo Test',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->scale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Superior',
            'min_score'         => 4.5,
            'max_score'         => 5.0,
            'order'             => 1,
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

        $teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
        ]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC-T-01',
            'is_active'      => true,
        ]);

        $this->summaryService = app(StudentSummaryService::class);
    }

    /**
     * Valida que la ruta fallback individual ignora asignaciones históricas activas de otro año
     * y genera exactamente el mismo ranking que la ruta masiva con contexto.
     */
    public function test_individual_fallback_ignores_historical_assignments_and_maintains_ranking_parity(): void
    {
        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias y Matemáticas',
            'order'          => 1,
        ]);

        // Materia actual 2027: Aritmética
        $subject2027 = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Aritmética 2027',
            'code'           => 'MAT2027',
            'is_active'      => true,
        ]);
        $cs2027 = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject2027->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        // Asignación válida activa para 2027
        $assignment2027 = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2027->id,
            'course_subject_id' => $cs2027->id,
            'section_id'        => $this->section2027->id,
            'teacher_id'        => $this->teacher->id,
            'rotation_group_id' => null,
            'is_active'         => true,
        ]);

        // Materia histórica 2026: Inglés
        $subject2026 = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Inglés Histórico 2026',
            'code'           => 'ING2026',
            'is_active'      => true,
        ]);
        $cs2026 = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject2026->id,
            'weekly_hours'   => 3,
            'is_active'      => true,
        ]);

        // Asignación histórica activa de 2026 vinculada a la misma sección (escenario de contaminación)
        $historicalAssignment = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2026->id, // AÑO DISTINTO (2026)
            'course_subject_id' => $cs2026->id,
            'section_id'        => $this->section2027->id,
            'teacher_id'        => $this->teacher->id,
            'rotation_group_id' => null,
            'is_active'         => true,
        ]);

        // Estudiante activo en 2027
        $userStudent = User::factory()->create(['institution_id' => $this->institution->id]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudent->id,
            'document'       => 'DOC-2027-01',
            'is_active'      => true,
        ]);
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        // Resultado registrado en la materia actual (2027)
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $cs2027->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 4.80,
            'approval_status'   => 'APPROVED',
        ]);

        // 1. RUTA FALLBACK INDIVIDUAL (sin $context['section_assignments'])
        $rankingsIndividual = $this->summaryService->calculateSectionPeriodRankings(
            $this->section2027->id,
            $this->period2027->id,
            [] // Fallback puro
        );

        $summaryIndividual = $this->summaryService->make(
            $enrollment,
            $this->period2027,
            [] // Contexto individual vacío
        );

        // Aserciones sobre ruta individual
        $this->assertArrayHasKey($enrollment->id, $rankingsIndividual, 'La matrícula debe estar en el ranking individual.');
        $this->assertSame(1, $rankingsIndividual[$enrollment->id], 'El estudiante debe ocupar el puesto 1.');
        $this->assertSame(1, $summaryIndividual->ranking_position, 'El resumen individual debe reflejar puesto 1.');
        $this->assertSame(1, $summaryIndividual->ranking_total, 'El ranking_total individual debe ser 1.');
        $this->assertSame(1, $summaryIndividual->total_students, 'El total_students debe ser 1.');

        // 2. RUTA MASIVA CON CONTEXTO (filtrado por academic_year_id = 2027)
        $massAssignments = AcademicAssignment::where('academic_year_id', $this->section2027->academic_year_id)
            ->where('section_id', $this->section2027->id)
            ->where('is_active', true)
            ->get()
            ->groupBy('course_subject_id');

        $massEnrollments = Enrollment::where('section_id', $this->section2027->id)
            ->where('academic_year_id', $this->section2027->academic_year_id)
            ->where('status', 'ACTIVE')
            ->get();

        $rankingsMasivo = $this->summaryService->calculateSectionPeriodRankings(
            $this->section2027->id,
            $this->period2027->id,
            [
                'enrollments'         => $massEnrollments,
                'section_assignments' => $massAssignments,
            ]
        );

        $summaryMasivo = $this->summaryService->make(
            $enrollment,
            $this->period2027,
            [
                'period_rankings' => $rankingsMasivo,
                'ranking_total'   => count(array_filter($rankingsMasivo, fn($pos) => !is_null($pos))),
                'total_students'  => $massEnrollments->count(),
            ]
        );

        // 3. PARIDAD ESTRICTA ENTRE INDIVIDUAL Y MASIVO
        $this->assertSame(
            $rankingsMasivo[$enrollment->id],
            $rankingsIndividual[$enrollment->id],
            'El ranking de la ruta individual debe coincidir exactamente con el de la ruta masiva.'
        );
        $this->assertSame(
            $summaryMasivo->ranking_position,
            $summaryIndividual->ranking_position,
            'La posición en el resumen individual debe ser idéntica a la masiva.'
        );
        $this->assertSame(
            $summaryMasivo->ranking_total,
            $summaryIndividual->ranking_total,
            'El ranking_total individual debe ser idéntico al masivo.'
        );
    }

    /**
     * Valida que una sección estándar con solo asignaciones del año actual
     * mantiene intacto su comportamiento normal de ranking y completitud.
     */
    public function test_standard_section_with_only_current_year_assignments_functions_normally(): void
    {
        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas',
            'order'          => 1,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Álgebra',
            'code'           => 'ALG1',
            'is_active'      => true,
        ]);

        $cs = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2027->id,
            'course_subject_id' => $cs->id,
            'section_id'        => $this->section2027->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        $user1 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student1 = Student::create(['institution_id' => $this->institution->id, 'user_id' => $user1->id, 'document' => 'DOC-S1', 'is_active' => true]);
        $enrollment1 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student1->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        $user2 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student2 = Student::create(['institution_id' => $this->institution->id, 'user_id' => $user2->id, 'document' => 'DOC-S2', 'is_active' => true]);
        $enrollment2 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment1->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $cs->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 4.90,
            'approval_status'   => 'APPROVED',
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment2->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $cs->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 4.20,
            'approval_status'   => 'APPROVED',
        ]);

        $rankings = $this->summaryService->calculateSectionPeriodRankings(
            $this->section2027->id,
            $this->period2027->id
        );

        $this->assertSame(1, $rankings[$enrollment1->id]);
        $this->assertSame(2, $rankings[$enrollment2->id]);
    }

    /**
     * Valida que el aislamiento por año no rompe las materias rotativas.
     */
    public function test_rotation_subjects_are_evaluated_correctly_under_academic_year_isolation(): void
    {
        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Talleres Técnicos',
            'order'          => 2,
        ]);

        $subjectRot = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Ebanistería',
            'code'           => 'EBAN1',
            'is_active'      => true,
        ]);

        $csRot = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjectRot->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $user = User::factory()->create(['institution_id' => $this->institution->id]);
        $student = Student::create(['institution_id' => $this->institution->id, 'user_id' => $user->id, 'document' => 'DOC-ROT-01', 'is_active' => true]);
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'course_id'        => $this->course->id,
            'section_id'       => $this->section2027->id,
            'name'             => 'Grupo Rotación 1',
            'code'             => 'ROT-G1',
            'is_active'        => true,
        ]);

        $assignmentRot = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2027->id,
            'course_subject_id' => $csRot->id,
            'section_id'        => $this->section2027->id,
            'teacher_id'        => $this->teacher->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        // Ejecutar calculateSectionPeriodRankings sin fallas de consulta
        $rankings = $this->summaryService->calculateSectionPeriodRankings(
            $this->section2027->id,
            $this->period2027->id
        );

        $this->assertIsArray($rankings);
    }
}
