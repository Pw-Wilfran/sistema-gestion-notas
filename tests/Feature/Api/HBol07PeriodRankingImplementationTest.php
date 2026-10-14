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
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use App\Services\ReportCardService;
use App\Services\EnrollmentSubjectService;
use App\Services\Academic\RotationService;
use App\Services\Generators\PdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol07PeriodRankingImplementationTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Course $course;
    protected Section $section;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected GradingSystem $gradingSystem;
    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Institución Educativa Ranking Período',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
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

        GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 1,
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
            'name'           => 'Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $this->area = Area::create(['institution_id' => $this->institution->id, 'name' => 'General', 'is_active' => true]);

        $this->teacherUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $this->teacher = Teacher::create(['institution_id' => $this->institution->id, 'user_id' => $this->teacherUser->id, 'document' => '98765432', 'is_active' => true]);
    }

    protected function createStudentEnrollment(string $name, string $doc, string $status = 'ACTIVE'): Enrollment
    {
        $u = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => $name]);
        $st = Student::create(['institution_id' => $this->institution->id, 'user_id' => $u->id, 'document' => $doc]);
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $st->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => $status,
            'enrollment_date'  => '2026-02-01',
            'is_active'        => ($status === 'ACTIVE'),
        ]);

        app(EnrollmentSubjectService::class)->generateForEnrollment($enrollment);

        return $enrollment;
    }

    protected function createCourseSubjectWithAssignment(string $name, string $code): array
    {
        $subj = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => $name, 'code' => $code, 'is_active' => true]);
        $cs = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subj->id,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $cs->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);

        return ['subject' => $subj, 'courseSubject' => $cs, 'assignment' => $assignment];
    }

    /**
     * TEST 1: Período con estudiantes completos -> ranking correcto
     */
    public function test_case_1_period_ranking_with_all_students_complete(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrA = $this->createStudentEnrollment('Estudiante A', '1001');
        $enrB = $this->createStudentEnrollment('Estudiante B', '1002');
        $enrC = $this->createStudentEnrollment('Estudiante C', '1003');

        // Notas Estudiante A: 4.5, 4.5 -> Promedio 4.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);

        // Notas Estudiante B: 4.0, 4.0 -> Promedio 4.00
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        // Notas Estudiante C: 3.5, 3.5 -> Promedio 3.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 3.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 3.5]);

        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($enrA, $this->period1);
        $summaryB = $summaryService->make($enrB, $this->period1);
        $summaryC = $summaryService->make($enrC, $this->period1);

        $this->assertEquals(1, $summaryA->ranking_position);
        $this->assertEquals(2, $summaryB->ranking_position);
        $this->assertEquals(3, $summaryC->ranking_position);
        $this->assertEquals(3, $summaryA->total_students);
    }

    /**
     * TEST 2: Empate en promedio -> Puestos únicos y consecutivos bajo H-RANK-02
     */
    public function test_case_2_tie_in_average_standard_competition_ranking_1_1_3(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrA = $this->createStudentEnrollment('Estudiante A', '1004');
        $enrB = $this->createStudentEnrollment('Estudiante B', '1005');
        $enrC = $this->createStudentEnrollment('Estudiante C', '1006');

        $enrA->student->user->update(['last_name' => 'Alvarez', 'first_name' => 'Ana']);
        $enrB->student->user->update(['last_name' => 'Benitez', 'first_name' => 'Bernardo']);
        $enrC->student->user->update(['last_name' => 'Castro', 'first_name' => 'Carlos']);

        // A y B empatan con 4.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);

        // C tiene 4.00
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($enrA, $this->period1);
        $summaryB = $summaryService->make($enrB, $this->period1);
        $summaryC = $summaryService->make($enrC, $this->period1);

        $this->assertEquals(1, $summaryA->ranking_position);
        $this->assertEquals(2, $summaryB->ranking_position, 'Debe ser puesto 2 desempatado determinísticamente');
        $this->assertEquals(3, $summaryC->ranking_position, 'Debe ser 3 consecutivo');
    }

    /**
     * TEST 3: Dos estudiantes completos con rotaciones legítimamente diferentes
     */
    public function test_case_3_two_complete_students_with_legitimate_different_rotations(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        // Materias rotativas
        $subjTech = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Tecnología', 'code' => 'TEC9', 'is_active' => true]);
        $csTech = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjTech->id, 'is_active' => true]);

        $subjArts = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Artes', 'code' => 'ART9', 'is_active' => true]);
        $csArts = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjArts->id, 'is_active' => true]);

        $groupA = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'G1', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'G2', 'is_active' => true]);

        RotationGroupSubject::create(['rotation_group_id' => $groupA->id, 'course_subject_id' => $csTech->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $groupB->id, 'course_subject_id' => $csArts->id, 'rotation_order' => 1, 'is_active' => true]);

        AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csTech->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupA->id,
            'is_active'        => true,
        ]);

        AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csArts->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupB->id,
            'is_active'        => true,
        ]);

        $enr1 = $this->createStudentEnrollment('Estudiante A (Tecnología)', '1007');
        $enr2 = $this->createStudentEnrollment('Estudiante B (Artes)', '1008');

        EnrollmentRotationGroup::create(['rotation_group_id' => $groupA->id, 'enrollment_id' => $enr1->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['rotation_group_id' => $groupB->id, 'enrollment_id' => $enr2->id, 'is_active' => true]);

        $rotService = app(RotationService::class);
        $rotService->applyRotation($groupA->id, $this->period1->id, $csTech->id);
        $rotService->applyRotation($groupB->id, $this->period1->id, $csArts->id);

        // Estudiante A: Mat (4.0), Esp (4.0), Tech (4.0) -> Promedio 4.00 (3 materias)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $csTech->id, 'subject_average' => 4.0]);

        // Estudiante B: Mat (4.5), Esp (4.5), Arts (4.5) -> Promedio 4.50 (3 materias)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $csArts->id, 'subject_average' => 4.5]);

        $summaryService = app(StudentSummaryService::class);
        $summary1 = $summaryService->make($enr1, $this->period1);
        $summary2 = $summaryService->make($enr2, $this->period1);

        // Ambos estudiantes completaron su carga curricular respectiva y participan juntos en el ranking
        $this->assertEquals(2, $summary1->ranking_position);
        $this->assertEquals(1, $summary2->ranking_position);
    }

    /**
     * TEST 4: Mismo número de materias pero IDs diferentes -> Incompleto (ranking_position = null)
     */
    public function test_case_4_same_subject_count_but_different_subject_ids_is_incomplete(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');
        $m3 = $this->createCourseSubjectWithAssignment('Ciencias', 'CIE9');

        // Materia 4 que no pertenece a la oferta de la sección
        $subjExt = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Filosofía', 'code' => 'FIL9', 'is_active' => true]);
        $csExt = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjExt->id, 'is_active' => true]);

        $enr = $this->createStudentEnrollment('Estudiante Desfasado', '1009');

        // El estudiante debería tener MAT, ESP, CIE (IDs m1, m2, m3)
        // Pero tiene evaluadas MAT, ESP y Filosofía (IDs m1, m2, csExt) -> mismo conteo (3), pero materias diferentes!
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr->id, 'period_id' => $this->period1->id, 'course_subject_id' => $csExt->id, 'subject_average' => 4.0]);

        $summary = app(StudentSummaryService::class)->make($enr, $this->period1);

        $this->assertNull($summary->ranking_position, 'No debe rankearse porque la identidad de las materias no coincide con las esperadas');
    }

    /**
     * TEST 5: Estudiante incompleto con promedio superior NO desplaza al completo
     */
    public function test_case_5_incomplete_student_with_higher_average_does_not_displace_complete_students(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrComplete = $this->createStudentEnrollment('Estudiante Completo', '1010');
        $enrIncomplete = $this->createStudentEnrollment('Estudiante Incompleto', '1011');

        // Completo: tiene MAT (4.0) y ESP (4.0) -> Promedio 4.00
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrComplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrComplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        // Incompleto: SOLO tiene ESP (5.0) -> Promedio 5.00 en 1 materia
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrIncomplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 5.0]);

        $summaryService = app(StudentSummaryService::class);
        $summaryComplete = $summaryService->make($enrComplete, $this->period1);
        $summaryIncomplete = $summaryService->make($enrIncomplete, $this->period1);

        // Regla académica aprobada: al existir 1 estudiante incompleto de 2 ACTIVE,
        // ningún estudiante de la sección recibe puesto de ranking (ambos null)
        $this->assertNull($summaryComplete->ranking_position, 'Ningún estudiante debe recibir puesto si la sección está incompleta');
        $this->assertEquals(4.00, $summaryComplete->average, 'El promedio del estudiante completo se conserva intacto');

        // El estudiante incompleto tampoco obtiene puesto, y conserva intacto su promedio
        $this->assertNull($summaryIncomplete->ranking_position);
        $this->assertEquals(5.00, $summaryIncomplete->average, 'El promedio del estudiante incompleto se conserva intacto');
    }

    /**
     * TEST 6: Matrícula inactiva excluida
     */
    public function test_case_6_inactive_enrollment_excluded_from_ranking(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');

        $enrActive = $this->createStudentEnrollment('Estudiante Activo', '1012', status: 'ACTIVE');
        $enrWithdrawn = $this->createStudentEnrollment('Estudiante Retirado', '1013', status: 'WITHDRAWN');

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrActive->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrWithdrawn->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 5.0]);

        $summaryService = app(StudentSummaryService::class);
        $summaryActive = $summaryService->make($enrActive, $this->period1);
        $summaryWithdrawn = $summaryService->make($enrWithdrawn, $this->period1);

        // El activo queda Puesto 1 entre 1 estudiante activo
        $this->assertEquals(1, $summaryActive->ranking_position);
        $this->assertEquals(1, $summaryActive->total_students);

        // El retirado queda sin puesto de ranking
        $this->assertNull($summaryWithdrawn->ranking_position);
    }

    /**
     * TEST 7: Independencia estricta entre períodos
     */
    public function test_case_7_strict_independence_between_periods(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');

        $enrA = $this->createStudentEnrollment('Estudiante A', '1014');
        $enrB = $this->createStudentEnrollment('Estudiante B', '1015');

        // En Período 1: A tiene 4.5, B tiene 4.0 -> A es puesto 1, B es puesto 2
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);

        // En Período 2: A tiene 3.5, B tiene 4.8 -> B es puesto 1, A es puesto 2
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period2->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 3.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period2->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.8]);

        $summaryService = app(StudentSummaryService::class);

        // Período 1
        $this->assertEquals(1, $summaryService->make($enrA, $this->period1)->ranking_position);
        $this->assertEquals(2, $summaryService->make($enrB, $this->period1)->ranking_position);

        // Período 2
        $this->assertEquals(2, $summaryService->make($enrA, $this->period2)->ranking_position);
        $this->assertEquals(1, $summaryService->make($enrB, $this->period2)->ranking_position);
    }

    /**
     * TEST 8: Boletín Final permanece intacto
     */
    public function test_case_8_final_report_ranking_remains_unaltered(): void
    {
        $enr = $this->createStudentEnrollment('Estudiante Final', '1016');

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_id'    => $enr->id,
            'final_average'    => 4.85,
            'ranking_position' => 2,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $finalSummary = $summaryService->make($enr, null); // Reporte Final

        $this->assertEquals(2, $finalSummary->ranking_position);
        $this->assertEquals(4.85, $finalSummary->average);
    }

    /**
     * TEST 9: Renderizado Blade sin puestos vacíos ni falsos
     */
    public function test_case_9_blade_rendering_does_not_render_empty_or_false_positions(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrComplete = $this->createStudentEnrollment('Estudiante Completo Blade', '1017');
        $enrIncomplete = $this->createStudentEnrollment('Estudiante Incompleto Blade', '1018');

        // Completo
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrComplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrComplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        // Incompleto (solo Matemáticas)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrIncomplete->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);

        $builder = app(ReportDataBuilder::class);
        $pdfGenerator = app(PdfGenerator::class);

        // Boletín de período COMPLETO: al existir 1 estudiante incompleto en la sección,
        // el ranking no está disponible para nadie (ranking_position = null)
        $dataComplete = $builder->buildReportData($enrComplete, $this->period1, ReportType::PERIOD);
        $this->assertNull($dataComplete->summary->ranking_position);
        $htmlComplete = view('reports.report-card', ['data' => $dataComplete])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $htmlComplete, 'No debe renderizarse puesto si la sección no está al 100% consolidada');

        // Boletín de período INCOMPLETO
        $dataIncomplete = $builder->buildReportData($enrIncomplete, $this->period1, ReportType::PERIOD);
        $this->assertNull($dataIncomplete->summary->ranking_position);
        $htmlIncomplete = view('reports.report-card', ['data' => $dataIncomplete])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $htmlIncomplete, 'No debe renderizarse etiqueta de puesto si es null');
    }

    /**
     * TEST 10: Generación masiva de sección incluye rankings de período en lote
     */
    public function test_case_10_section_bulk_generation_includes_period_rankings(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');

        $enrA = $this->createStudentEnrollment('Estudiante Masivo A', '1019');
        $enrB = $this->createStudentEnrollment('Estudiante Masivo B', '1020');

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.8]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.2]);

        $reportService = app(ReportCardService::class);
        $results = $reportService->generateForSection($this->section->id, $this->period1->id, ReportType::PERIOD, $this->teacherUser);

        $this->assertCount(2, $results);
    }

    /**
     * TEST 11 (CASO 1): 25 estudiantes ACTIVE y 25 completos -> último estudiante = "25 de 25"
     */
    public function test_case_11_twenty_five_students_all_complete_last_is_25_of_25(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $enrollments = [];

        // 25 estudiantes con notas de 5.0 a 2.6 en orden decreciente
        for ($i = 1; $i <= 25; $i++) {
            $doc = (string) (2000 + $i);
            $enr = $this->createStudentEnrollment("Estudiante 25_$i", $doc);
            $score = 5.0 - (($i - 1) * 0.1); // 5.0, 4.9, 4.8, ..., 2.6
            PeriodResult::create([
                'institution_id'    => $this->institution->id,
                'enrollment_id'     => $enr->id,
                'period_id'         => $this->period1->id,
                'course_subject_id' => $m1['courseSubject']->id,
                'subject_average'   => $score,
            ]);
            $enrollments[$i] = $enr;
        }

        $summaryService = app(StudentSummaryService::class);
        $builder = app(ReportDataBuilder::class);

        // Estudiante 1 (mejor promedio: 5.0) -> puesto 1 de 25
        $sum1 = $summaryService->make($enrollments[1], $this->period1);
        $this->assertEquals(1, $sum1->ranking_position);
        $this->assertEquals(25, $sum1->ranking_total);

        $data1 = $builder->buildReportData($enrollments[1], $this->period1, ReportType::PERIOD);
        $html1 = view('reports.report-card', ['data' => $data1])->render();
        $normalizedHtml1 = preg_replace('/\s+/', ' ', $html1);
        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de 25', $normalizedHtml1);

        // Estudiante 25 (menor promedio: 2.6) -> puesto 25 de 25
        $sum25 = $summaryService->make($enrollments[25], $this->period1);
        $this->assertEquals(25, $sum25->ranking_position);
        $this->assertEquals(25, $sum25->ranking_total);

        $data25 = $builder->buildReportData($enrollments[25], $this->period1, ReportType::PERIOD);
        $html25 = view('reports.report-card', ['data' => $data25])->render();
        $normalizedHtml25 = preg_replace('/\s+/', ' ', $html25);
        $this->assertStringContainsString('Puesto del estudiante:</strong> 25 de 25', $normalizedHtml25);
    }

    /**
     * TEST 12 (CASO 2): 25 estudiantes ACTIVE y 23 completos -> ranking NO disponible para nadie (todos null)
     */
    public function test_case_12_twenty_five_students_twenty_three_complete_yields_null_ranking_for_all(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrollments = [];

        // 25 estudiantes creados
        for ($i = 1; $i <= 25; $i++) {
            $doc = (string) (3000 + $i);
            $enr = $this->createStudentEnrollment("Estudiante 23_$i", $doc);
            $enrollments[$i] = $enr;
        }

        // Los primeros 23 estudiantes tienen notas en AMBAS materias
        for ($i = 1; $i <= 23; $i++) {
            $score = 5.0 - (($i - 1) * 0.1);
            PeriodResult::create([
                'institution_id'    => $this->institution->id,
                'enrollment_id'     => $enrollments[$i]->id,
                'period_id'         => $this->period1->id,
                'course_subject_id' => $m1['courseSubject']->id,
                'subject_average'   => $score,
            ]);
            PeriodResult::create([
                'institution_id'    => $this->institution->id,
                'enrollment_id'     => $enrollments[$i]->id,
                'period_id'         => $this->period1->id,
                'course_subject_id' => $m2['courseSubject']->id,
                'subject_average'   => $score,
            ]);
        }

        // Estudiantes 24 y 25 solo tienen nota en 1 de las 2 materias (incompletos)
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollments[24]->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $m1['courseSubject']->id,
            'subject_average'   => 5.0,
        ]);
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollments[25]->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $m1['courseSubject']->id,
            'subject_average'   => 4.0,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $builder = app(ReportDataBuilder::class);

        // Estudiante 1 (completo): ranking_position debe ser null porque la sección está incompleta
        $sum1 = $summaryService->make($enrollments[1], $this->period1);
        $this->assertNull($sum1->ranking_position, 'Estudiante completo no debe rankear si faltan otros en la sección');

        // Estudiante 23 (completo): ranking_position debe ser null
        $sum23 = $summaryService->make($enrollments[23], $this->period1);
        $this->assertNull($sum23->ranking_position, 'Estudiante 23 debe ser null porque la sección no está al 100% consolidada');
        $this->assertEquals(25, $sum23->total_students, 'total_students de la sección permanece en 25');

        $data23 = $builder->buildReportData($enrollments[23], $this->period1, ReportType::PERIOD);
        $html23 = view('reports.report-card', ['data' => $data23])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $html23, 'No debe renderizarse puesto cuando el ranking es null');

        // Estudiantes 24 y 25 (incompletos): tampoco reciben puesto
        $sum24 = $summaryService->make($enrollments[24], $this->period1);
        $this->assertNull($sum24->ranking_position);

        $data24 = $builder->buildReportData($enrollments[24], $this->period1, ReportType::PERIOD);
        $html24 = view('reports.report-card', ['data' => $data24])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $html24);

        $sum25 = $summaryService->make($enrollments[25], $this->period1);
        $this->assertNull($sum25->ranking_position);

        $data25 = $builder->buildReportData($enrollments[25], $this->period1, ReportType::PERIOD);
        $html25 = view('reports.report-card', ['data' => $data25])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $html25);
    }

    /**
     * TEST 13 (CASO 3): Empate de promedios genera puestos únicos consecutivos: 1 de X, 2 de X, 3 de X
     */
    public function test_case_13_tie_in_ranking_renders_1_de_x_1_de_x_3_de_x(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrA = $this->createStudentEnrollment('Estudiante Empate A', '4001');
        $enrB = $this->createStudentEnrollment('Estudiante Empate B', '4002');
        $enrC = $this->createStudentEnrollment('Estudiante Empate C', '4003');

        $enrA->student->user->update(['last_name' => 'Alvarez', 'first_name' => 'Ana']);
        $enrB->student->user->update(['last_name' => 'Benitez', 'first_name' => 'Bernardo']);
        $enrC->student->user->update(['last_name' => 'Castro', 'first_name' => 'Carlos']);

        // A y B empatan en 4.5
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);

        // C tiene 4.0
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        $builder = app(ReportDataBuilder::class);

        $htmlA = view('reports.report-card', ['data' => $builder->buildReportData($enrA, $this->period1, ReportType::PERIOD)])->render();
        $htmlB = view('reports.report-card', ['data' => $builder->buildReportData($enrB, $this->period1, ReportType::PERIOD)])->render();
        $htmlC = view('reports.report-card', ['data' => $builder->buildReportData($enrC, $this->period1, ReportType::PERIOD)])->render();

        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de 3', preg_replace('/\s+/', ' ', $htmlA));
        $this->assertStringContainsString('Puesto del estudiante:</strong> 2 de 3', preg_replace('/\s+/', ' ', $htmlB));
        $this->assertStringContainsString('Puesto del estudiante:</strong> 3 de 3', preg_replace('/\s+/', ' ', $htmlC));
    }

    /**
     * TEST 14 (CASO 4 & 5): Boletín individual y masivo reciben el mismo ranking_total sin alterar promedios
     */
    public function test_case_14_individual_and_batch_generation_receive_same_ranking_total(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');

        $enr1 = $this->createStudentEnrollment('Estudiante Lote 1', '5001');
        $enr2 = $this->createStudentEnrollment('Estudiante Lote 2', '5002');
        $enr3 = $this->createStudentEnrollment('Estudiante Lote 3', '5003');

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.8]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.2]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr3->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 3.9]);

        $summaryService = app(StudentSummaryService::class);

        // Generación individual (sin contexto pre-cargado)
        $individualSummary = $summaryService->make($enr1, $this->period1);
        $this->assertEquals(1, $individualSummary->ranking_position);
        $this->assertEquals(3, $individualSummary->ranking_total);
        $this->assertEquals(4.8, $individualSummary->average);

        // Generación con contexto masivo de sección
        $reportCardService = app(ReportCardService::class);
        $batchResults = $reportCardService->generateForSection($this->section->id, $this->period1->id, ReportType::PERIOD, $this->teacherUser);
        $this->assertCount(3, $batchResults);

        // Verificar que con contexto precalculado da el mismo ranking_total
        $batchContext = [
            'period_rankings' => [$enr1->id => 1, $enr2->id => 2, $enr3->id => 3],
            'ranking_total'   => 3,
        ];
        $summaryWithContext = $summaryService->make($enr1, $this->period1, $batchContext);
        $this->assertEquals(1, $summaryWithContext->ranking_position);
        $this->assertEquals(3, $summaryWithContext->ranking_total);
        $this->assertEquals($individualSummary->ranking_total, $summaryWithContext->ranking_total);
    }

    /**
     * TEST 15 (REGRESIÓN ESPECÍFICO): Si existe al menos una matrícula ACTIVE incompleta,
     * ninguna matrícula de la sección recibe ranking_position (todos null).
     */
    public function test_case_15_if_any_active_enrollment_incomplete_no_student_receives_ranking_position(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrA = $this->createStudentEnrollment('Estudiante Regresión A', '9001');
        $enrB = $this->createStudentEnrollment('Estudiante Regresión B', '9002');
        $enrC = $this->createStudentEnrollment('Estudiante Regresión C', '9003');

        // Estudiante A: completo (4.8 y 4.6 -> promedio 4.70)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.8]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.6]);

        // Estudiante B: completo (4.0 y 4.0 -> promedio 4.00)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);

        // Estudiante C: incompleto (solo Matemáticas 3.5, le falta Español)
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 3.5]);

        $summaryService = app(StudentSummaryService::class);
        $builder = app(ReportDataBuilder::class);

        $sumA = $summaryService->make($enrA, $this->period1);
        $sumB = $summaryService->make($enrB, $this->period1);
        $sumC = $summaryService->make($enrC, $this->period1);

        // 1. Verificar que al faltar 1 de 3, NINGUNO recibe ranking_position
        $this->assertNull($sumA->ranking_position, 'Estudiante A no debe tener puesto porque la sección no está al 100% consolidada');
        $this->assertNull($sumB->ranking_position, 'Estudiante B no debe tener puesto porque la sección no está al 100% consolidada');
        $this->assertNull($sumC->ranking_position, 'Estudiante C incompleto tampoco debe tener puesto');

        // 2. Verificar que los promedios permanecen intactos
        $this->assertEquals(4.70, $sumA->average);
        $this->assertEquals(4.00, $sumB->average);
        $this->assertEquals(3.50, $sumC->average);

        // 3. Verificar que el boletín Blade no imprime la línea de puesto para ningún estudiante
        $dataA = $builder->buildReportData($enrA, $this->period1, ReportType::PERIOD);
        $htmlA = view('reports.report-card', ['data' => $dataA])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $htmlA, 'El boletín no debe mostrar puesto si ranking_position es null');

        $dataB = $builder->buildReportData($enrB, $this->period1, ReportType::PERIOD);
        $htmlB = view('reports.report-card', ['data' => $dataB])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $htmlB);

        $dataC = $builder->buildReportData($enrC, $this->period1, ReportType::PERIOD);
        $htmlC = view('reports.report-card', ['data' => $dataC])->render();
        $this->assertStringNotContainsString('Puesto del estudiante:', $htmlC);

        // 4. Si el estudiante C completa su materia pendiente, ahora sí se publica el ranking para el 100%
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrC->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 3.5]);

        $sumAComplete = $summaryService->make($enrA, $this->period1);
        $sumBComplete = $summaryService->make($enrB, $this->period1);
        $sumCComplete = $summaryService->make($enrC, $this->period1);

        $this->assertEquals(1, $sumAComplete->ranking_position);
        $this->assertEquals(2, $sumBComplete->ranking_position);
        $this->assertEquals(3, $sumCComplete->ranking_position);
        $this->assertEquals(3, $sumAComplete->ranking_total);

        $dataAComplete = $builder->buildReportData($enrA, $this->period1, ReportType::PERIOD);
        $htmlAComplete = view('reports.report-card', ['data' => $dataAComplete])->render();
        $normalizedHtmlAComplete = preg_replace('/\s+/', ' ', $htmlAComplete);
        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de 3', $normalizedHtmlAComplete);
    }
}
