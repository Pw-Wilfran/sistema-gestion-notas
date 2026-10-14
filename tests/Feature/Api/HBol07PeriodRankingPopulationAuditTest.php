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
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\Teacher;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use App\Services\EnrollmentSubjectService;
use App\Services\Academic\RotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol07PeriodRankingPopulationAuditTest extends TestCase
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
            'name'      => 'Institución Educativa Auditoría Población',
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

    protected function createStudentEnrollment(string $name, string $doc): Enrollment
    {
        $u = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => $name]);
        $st = Student::create(['institution_id' => $this->institution->id, 'user_id' => $u->id, 'document' => $doc]);
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $st->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // Ejecutar servicio de inscripción automática de materias del curso
        app(EnrollmentSubjectService::class)->generateForEnrollment($enrollment);

        return $enrollment;
    }

    protected function createCourseSubjectWithAssignment(string $name, string $code, bool $createAssignment = true): array
    {
        $subj = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => $name, 'code' => $code, 'is_active' => true]);
        $cs = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subj->id,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $assignment = null;
        if ($createAssignment) {
            $assignment = AcademicAssignment::create([
                'institution_id'   => $this->institution->id,
                'academic_year_id' => $this->academicYear->id,
                'course_subject_id'=> $cs->id,
                'section_id'       => $this->section->id,
                'teacher_id'       => $this->teacher->id,
                'is_active'        => true,
            ]);
        }

        return ['subject' => $subj, 'courseSubject' => $cs, 'assignment' => $assignment];
    }

    /**
     * CASO A: Materias Normales
     * Matemáticas, Español y Ciencias tienen CourseSubject y AcademicAssignment.
     * Comprobar: ¿Cómo determina el sistema qué materias son esperadas?
     */
    public function test_case_a_normal_subjects_expected_set(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');
        $m3 = $this->createCourseSubjectWithAssignment('Ciencias', 'CIE9');

        $enrollment = $this->createStudentEnrollment('Carlos', '1001');

        // 1. A nivel de plan de estudios (CourseSubject): Existen 3 materias obligatorias para el grado
        $expectedCourseSubjects = CourseSubject::where('course_id', $this->course->id)->where('is_required', true)->where('is_active', true)->get();
        $this->assertCount(3, $expectedCourseSubjects);

        // 2. A nivel de asignaciones activas de la sección: Existen 3 asignaciones
        $expectedAssignments = AcademicAssignment::where('section_id', $this->section->id)->where('academic_year_id', $this->academicYear->id)->where('is_active', true)->get();
        $this->assertCount(3, $expectedAssignments);

        // 3. A nivel de matrícula del estudiante (EnrollmentSubject): Existen 3 materias inscritas con period_id = null
        $enrollmentSubjects = EnrollmentSubject::where('enrollment_id', $enrollment->id)->where('status', 'ENROLLED')->where('is_active', true)->get();
        $this->assertCount(3, $enrollmentSubjects);

        // 4. A nivel de Boletín (ReportDataBuilder):
        // Según H-BOL-04, las 3 materias esperadas aparecen en el boletín sin notas para P1
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enrollment, $this->period1, ReportType::PERIOD);
        $this->assertCount(3, $data->subjects, 'ReportDataBuilder incluye las 3 materias esperadas según H-BOL-04');

        foreach ($data->subjects as $subjectRow) {
            $this->assertArrayNotHasKey($this->period1->id, $subjectRow->scores);
        }
    }

    /**
     * CASO B: Materia con asignación pero SIN actividades
     * Matemáticas tiene actividad y nota. Ciencias tiene asignación pero CERO actividades.
     */
    public function test_case_b_assignment_without_activities_remains_in_report(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Ciencias', 'CIE9');

        $enrollment = $this->createStudentEnrollment('Ana', '1002');

        // Matemáticas tiene actividad y nota
        $act = Activity::create(['institution_id' => $this->institution->id, 'assignment_id' => $m1['assignment']->id, 'period_id' => $this->period1->id, 'name' => 'Act 1', 'percentage' => 100, 'is_active' => true]);
        Grade::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrollment->id, 'activity_id' => $act->id, 'value' => 4.0, 'graded_by' => $this->teacherUser->id]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrollment->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);

        // Ciencias tiene asignación pero CERO actividades
        $this->assertEquals(0, Activity::where('assignment_id', $m2['assignment']->id)->count());

        // En el Boletín:
        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enrollment, $this->period1, ReportType::PERIOD);

        // Según H-BOL-04, ambas materias aparecen en el boletín
        $this->assertCount(2, $data->subjects);
        $mathRow = collect($data->subjects)->firstWhere('subjectName', 'Matemáticas');
        $scienceRow = collect($data->subjects)->firstWhere('subjectName', 'Ciencias');

        $this->assertNotNull($mathRow);
        $this->assertEquals(4.0, $mathRow->scores[$this->period1->id]);

        $this->assertNotNull($scienceRow);
        $this->assertArrayNotHasKey($this->period1->id, $scienceRow->scores);

        // StudentSummaryService promedia únicamente Matemáticas: average = 4.0, total_subjects = 2
        $this->assertEquals(4.0, $data->summary->average);
        $this->assertEquals(2, $data->summary->total_subjects);
    }

    /**
     * CASO C: Materia en CourseSubject pero SIN AcademicAssignment
     */
    public function test_case_c_course_subject_without_assignment(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9', createAssignment: true);
        $m2 = $this->createCourseSubjectWithAssignment('Filosofía', 'FIL9', createAssignment: false); // Sin asignación

        $enrollment = $this->createStudentEnrollment('Luis', '1003');

        // EnrollmentSubjectService creó la materia en enrollment_subjects porque está en CourseSubject
        $this->assertTrue(EnrollmentSubject::where('enrollment_id', $enrollment->id)->where('course_subject_id', $m2['courseSubject']->id)->exists());

        // Pero no existe asignación docente
        $this->assertNull($m2['assignment']);
        $this->assertFalse(AcademicAssignment::where('course_subject_id', $m2['courseSubject']->id)->where('section_id', $this->section->id)->exists());

        // Al no haber asignación, es imposible que se creen actividades o notas; la materia nunca llegará a PeriodResult ni al boletín
    }

    /**
     * CASO D: Rotaciones (Tecnología vs Artes)
     * Cómo getEnrollments($periodId) y EnrollmentSubject determinan qué estudiante cursa cuál materia en P1
     */
    public function test_case_d_rotation_mechanism_per_period(): void
    {
        $mNormal = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');

        $subjTech = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Tecnología', 'code' => 'TEC9', 'is_active' => true]);
        $csTech = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjTech->id, 'is_active' => true]);

        $subjArts = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Artes', 'code' => 'ART9', 'is_active' => true]);
        $csArts = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjArts->id, 'is_active' => true]);

        // Grupos de rotación
        $groupA = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'Subgrupo 1', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'Subgrupo 2', 'is_active' => true]);

        RotationGroupSubject::create(['rotation_group_id' => $groupA->id, 'course_subject_id' => $csTech->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $groupB->id, 'course_subject_id' => $csArts->id, 'rotation_order' => 1, 'is_active' => true]);

        // Asignaciones con rotation_group_id
        $assignTech = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csTech->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupA->id,
            'is_active'        => true,
        ]);

        $assignArts = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csArts->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupB->id,
            'is_active'        => true,
        ]);

        $enr1 = $this->createStudentEnrollment('Estudiante 1', '1004');
        $enr2 = $this->createStudentEnrollment('Estudiante 2', '1005');

        EnrollmentRotationGroup::create(['rotation_group_id' => $groupA->id, 'enrollment_id' => $enr1->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['rotation_group_id' => $groupB->id, 'enrollment_id' => $enr2->id, 'is_active' => true]);

        // Aplicar rotación para Período 1 mediante RotationService
        $rotService = app(RotationService::class);
        $rotService->applyRotation($groupA->id, $this->period1->id, $csTech->id);
        $rotService->applyRotation($groupB->id, $this->period1->id, $csArts->id);

        // DEMOSTRACIÓN:
        // 1. Para Período 1, AcademicAssignment::getEnrollments($period1->id) discrimina exactamente:
        // La asignación de Tecnología en P1 solo contiene a Estudiante 1:
        $techEnrollments = $assignTech->getEnrollments($this->period1->id);
        $this->assertTrue($techEnrollments->pluck('id')->contains($enr1->id));
        $this->assertFalse($techEnrollments->pluck('id')->contains($enr2->id));

        // La asignación de Artes en P1 solo contiene a Estudiante 2:
        $artsEnrollments = $assignArts->getEnrollments($this->period1->id);
        $this->assertTrue($artsEnrollments->pluck('id')->contains($enr2->id));
        $this->assertFalse($artsEnrollments->pluck('id')->contains($enr1->id));

        // 2. En EnrollmentSubject, para P1:
        // Estudiante 1 tiene registrada Tecnología (type = ROTATION, period_id = P1)
        $this->assertTrue(EnrollmentSubject::where('enrollment_id', $enr1->id)->where('course_subject_id', $csTech->id)->where('period_id', $this->period1->id)->exists());
        $this->assertFalse(EnrollmentSubject::where('enrollment_id', $enr1->id)->where('course_subject_id', $csArts->id)->where('period_id', $this->period1->id)->where('is_active', true)->exists());
    }

    /**
     * CASO E: Estudiantes con distinta cantidad legítima de materias o materias diferentes
     * Estudiante A tiene 6 materias normales.
     * Estudiante B tiene 5 materias normales + 1 materia rotativa.
     */
    public function test_case_e_students_with_different_legitimate_subject_counts(): void
    {
        // 5 materias comunes
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');
        $m3 = $this->createCourseSubjectWithAssignment('Ciencias', 'CIE9');
        $m4 = $this->createCourseSubjectWithAssignment('Sociales', 'SOC9');
        $m5 = $this->createCourseSubjectWithAssignment('Inglés', 'ING9');

        // Materia 6 normal (solo para estudiantes que no rotan, o regular)
        $m6Normal = $this->createCourseSubjectWithAssignment('Filosofía', 'FIL9');

        // Materia rotativa
        $subjTech = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Tecnología', 'code' => 'TEC9', 'is_active' => true]);
        $csTech = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjTech->id, 'is_active' => true]);
        $groupA = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'Grupo Rotación Tech', 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $groupA->id, 'course_subject_id' => $csTech->id, 'rotation_order' => 1, 'is_active' => true]);
        AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csTech->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupA->id,
            'is_active'        => true,
        ]);

        $enrA = $this->createStudentEnrollment('Estudiante A (6 regulares)', '1008');
        $enrB = $this->createStudentEnrollment('Estudiante B (5 reg + 1 rot)', '1009');

        // Configurar rotación para B en P1
        EnrollmentRotationGroup::create(['rotation_group_id' => $groupA->id, 'enrollment_id' => $enrB->id, 'is_active' => true]);
        app(RotationService::class)->applyRotation($groupA->id, $this->period1->id, $csTech->id);

        // Estudiante B no toma Filosofía (se desactiva de su matrícula si no aplica)
        EnrollmentSubject::where('enrollment_id', $enrB->id)->where('course_subject_id', $m6Normal['courseSubject']->id)->update(['is_active' => false]);

        // Registrar calificaciones:
        // Estudiante A: 6 materias normales (todas con 4.0) -> Promedio 4.00, total_subjects = 6
        foreach ([$m1, $m2, $m3, $m4, $m5, $m6Normal] as $m) {
            PeriodResult::create([
                'institution_id'   => $this->institution->id,
                'enrollment_id'    => $enrA->id,
                'period_id'        => $this->period1->id,
                'course_subject_id'=> $m['courseSubject']->id,
                'subject_average'  => 4.0,
            ]);
        }

        // Estudiante B: 5 materias normales (4.0) + Tecnología rotativa (4.6) -> Promedio 4.10, total_subjects = 6
        foreach ([$m1, $m2, $m3, $m4, $m5] as $m) {
            PeriodResult::create([
                'institution_id'   => $this->institution->id,
                'enrollment_id'    => $enrB->id,
                'period_id'        => $this->period1->id,
                'course_subject_id'=> $m['courseSubject']->id,
                'subject_average'  => 4.0,
            ]);
        }
        PeriodResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $enrB->id,
            'period_id'        => $this->period1->id,
            'course_subject_id'=> $csTech->id,
            'subject_average'  => 4.6,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($enrA, $this->period1);
        $summaryB = $summaryService->make($enrB, $this->period1);

        $this->assertEquals(6, $summaryA->total_subjects);
        $this->assertEquals(6, $summaryB->total_subjects);
        $this->assertEquals(4.00, $summaryA->average);
        $this->assertEquals(4.10, $summaryB->average);

        // En el sistema actual, ambos pertenecen a la misma sección (9A)
        // Si se rankearan directamente por average dentro de la sección, B (4.10) quedaría por encima de A (4.00),
        // a pesar de que cursaron una materia diferente.
    }

    /**
     * CASO F: Materia Faltante por Error vs Diferencia Legítima de Rotación
     */
    public function test_case_f_missing_regular_subject_by_error(): void
    {
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        $enrA = $this->createStudentEnrollment('Estudiante A', '1006');
        $enrB = $this->createStudentEnrollment('Estudiante B', '1007');

        // Estudiante A tiene Matemáticas (3.5) y Español (3.5) -> Promedio 3.50
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 3.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 3.5]);

        // Estudiante B: por error del docente o falta de nota, SOLO tiene Español (5.0), NO tiene Matemáticas
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 5.0]);

        $summaryService = app(StudentSummaryService::class);
        $summaryA = $summaryService->make($enrA, $this->period1);
        $summaryB = $summaryService->make($enrB, $this->period1);

        // Estudiante B termina con promedio 5.00 en 1 materia, superando a A que tiene 3.50 en 2 materias
        $this->assertEquals(3.50, $summaryA->average);
        $this->assertEquals(5.00, $summaryB->average);
        $this->assertEquals(2, $summaryA->total_subjects);
        $this->assertEquals(1, $summaryB->total_subjects);

        // ¿Cómo distingue el sistema que a B le falta Matemáticas por error?
        // En enrollment_subjects, B tiene Matemáticas registrada como obligatoria:
        $hasMathEnrolled = EnrollmentSubject::where('enrollment_id', $enrB->id)
            ->where('course_subject_id', $m1['courseSubject']->id)
            ->where('is_active', true)
            ->exists();
        $this->assertTrue($hasMathEnrolled, 'Estudiante B sí tiene la materia en su matrícula');

        // Pero en period_results NO tiene resultado:
        $hasMathResult = PeriodResult::where('enrollment_id', $enrB->id)
            ->where('course_subject_id', $m1['courseSubject']->id)
            ->where('period_id', $this->period1->id)
            ->exists();
        $this->assertFalse($hasMathResult, 'A Estudiante B le falta el PeriodResult');
    }

    /**
     * AUDITORÍA: Resolución de materias esperadas por período y elegibilidad de ranking
     * Demuestra cómo discriminar estudiantes completos vs incompletos usando AcademicAssignment::getEnrollments($periodId)
     */
    public function test_resolution_of_expected_subjects_and_incomplete_ranking_eligibility(): void
    {
        // 2 materias regulares activas en la sección
        $m1 = $this->createCourseSubjectWithAssignment('Matemáticas', 'MAT9');
        $m2 = $this->createCourseSubjectWithAssignment('Español', 'ESP9');

        // 2 materias rotativas
        $subjTech = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Tecnología', 'code' => 'TEC9', 'is_active' => true]);
        $csTech = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjTech->id, 'is_active' => true]);

        $subjArts = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Artes', 'code' => 'ART9', 'is_active' => true]);
        $csArts = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjArts->id, 'is_active' => true]);

        $groupA = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'G1', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $this->institution->id, 'section_id' => $this->section->id, 'name' => 'G2', 'is_active' => true]);

        RotationGroupSubject::create(['rotation_group_id' => $groupA->id, 'course_subject_id' => $csTech->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $groupB->id, 'course_subject_id' => $csArts->id, 'rotation_order' => 1, 'is_active' => true]);

        $assignTech = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csTech->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupA->id,
            'is_active'        => true,
        ]);

        $assignArts = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $csArts->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $groupB->id,
            'is_active'        => true,
        ]);

        // Tres estudiantes
        $enr1 = $this->createStudentEnrollment('Estudiante 1 (G1, Completo)', '1010');
        $enr2 = $this->createStudentEnrollment('Estudiante 2 (G2, Completo)', '1011');
        $enr3 = $this->createStudentEnrollment('Estudiante 3 (G1, Incompleto)', '1012');

        EnrollmentRotationGroup::create(['rotation_group_id' => $groupA->id, 'enrollment_id' => $enr1->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['rotation_group_id' => $groupB->id, 'enrollment_id' => $enr2->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['rotation_group_id' => $groupA->id, 'enrollment_id' => $enr3->id, 'is_active' => true]);

        $rotService = app(RotationService::class);
        $rotService->applyRotation($groupA->id, $this->period1->id, $csTech->id);
        $rotService->applyRotation($groupB->id, $this->period1->id, $csArts->id);

        // Calificaciones:
        // Estudiante 1: Matemáticas (4.0), Español (4.0), Tecnología (4.0) -> 3 evaluadas
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr1->id, 'period_id' => $this->period1->id, 'course_subject_id' => $csTech->id, 'subject_average' => 4.0]);

        // Estudiante 2: Matemáticas (4.5), Español (4.5), Artes (4.5) -> 3 evaluadas
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m1['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 4.5]);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr2->id, 'period_id' => $this->period1->id, 'course_subject_id' => $csArts->id, 'subject_average' => 4.5]);

        // Estudiante 3: SOLO Español (5.0) -> Falta Matemáticas y Tecnología por error de notas
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $enr3->id, 'period_id' => $this->period1->id, 'course_subject_id' => $m2['courseSubject']->id, 'subject_average' => 5.0]);

        // LÓGICA DE AUDITORÍA: Obtener materias esperadas para un estudiante en P1 mediante AcademicAssignment
        $allSectionAssignments = AcademicAssignment::where('section_id', $this->section->id)
            ->where('academic_year_id', $this->academicYear->id)
            ->where('is_active', true)
            ->get();

        $getExpectedSubjectCount = function(Enrollment $enr) use ($allSectionAssignments) {
            $count = 0;
            foreach ($allSectionAssignments as $assign) {
                if ($assign->getEnrollments($this->period1->id)->pluck('id')->contains($enr->id)) {
                    $count++;
                }
            }
            return $count;
        };

        // Verificación de materias esperadas:
        // Estudiante 1 debe cursar 3 materias: MAT, ESP, TECH
        $this->assertEquals(3, $getExpectedSubjectCount($enr1));

        // Estudiante 2 debe cursar 3 materias: MAT, ESP, ARTS
        $this->assertEquals(3, $getExpectedSubjectCount($enr2));

        // Estudiante 3 debe cursar 3 materias: MAT, ESP, TECH
        $this->assertEquals(3, $getExpectedSubjectCount($enr3));

        // Verificación de completitud para ranking:
        $resultsCount1 = PeriodResult::where('enrollment_id', $enr1->id)->where('period_id', $this->period1->id)->count();
        $resultsCount2 = PeriodResult::where('enrollment_id', $enr2->id)->where('period_id', $this->period1->id)->count();
        $resultsCount3 = PeriodResult::where('enrollment_id', $enr3->id)->where('period_id', $this->period1->id)->count();

        $this->assertTrue($resultsCount1 === $getExpectedSubjectCount($enr1), 'Estudiante 1 está COMPLETO');
        $this->assertTrue($resultsCount2 === $getExpectedSubjectCount($enr2), 'Estudiante 2 está COMPLETO');
        $this->assertFalse($resultsCount3 === $getExpectedSubjectCount($enr3), 'Estudiante 3 está INCOMPLETO (1 de 3)');

        // Sin alterar el cálculo del promedio:
        $summaryService = app(StudentSummaryService::class);
        $summary1 = $summaryService->make($enr1, $this->period1);
        $summary2 = $summaryService->make($enr2, $this->period1);
        $summary3 = $summaryService->make($enr3, $this->period1);

        $this->assertEquals(4.0, $summary1->average);
        $this->assertEquals(4.5, $summary2->average);
        $this->assertEquals(5.0, $summary3->average); // Su promedio individual se preserva intacto

        // Para ranking: Estudiantes 1 y 2 son elegibles para ranking; Estudiante 3 queda sin puesto (null)
    }
}
