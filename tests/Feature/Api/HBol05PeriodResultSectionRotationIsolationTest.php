<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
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
use App\Models\AcademicAssignment;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Services\PeriodResultService;
use App\Services\Academic\RotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

class HBol05PeriodResultSectionRotationIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $gradingScaleBajo;
    protected GradingScale $gradingScaleBasico;
    protected GradingScale $gradingScaleAlto;
    protected AcademicYear $academicYear2026;
    protected AcademicYear $academicYear2027;
    protected Period $period2026_1;
    protected Period $period2026_2;
    protected Period $period2027_1;
    protected Course $course;
    protected Section $section;
    protected Area $area;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected PeriodResultService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'IE H-BOL-05 Consolidation Test',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Nacional',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        $this->gradingScaleBajo = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'BAJO',
            'abbreviation'      => 'B',
            'min_score'         => 0.0,
            'max_score'         => 2.99,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        $this->gradingScaleBasico = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'BASICO',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.99,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->gradingScaleAlto = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'ALTO',
            'abbreviation'      => 'A',
            'min_score'         => 4.0,
            'max_score'         => 5.0,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        $this->academicYear2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period2026_1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'P1 2026',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2026_2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'P2 2026',
            'number'           => 2,
            'percentage'       => 25,
            'start_date'       => '2026-04-16',
            'end_date'         => '2026-06-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // Año 2027 para pruebas de mismatch de año académico
        $this->academicYear2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period2027_1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear2027->id,
            'name'             => 'P1 2027',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2027-01-15',
            'end_date'         => '2027-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 9,
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => '9-A',
            'is_active'        => true,
        ]);

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Educación General',
            'is_active'      => true,
        ]);

        $this->teacherUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'TEA-1001',
            'is_active'      => true,
        ]);

        $this->service = app(PeriodResultService::class);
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
            'is_required'    => true,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);
    }

    protected function createAssignment(CourseSubject $cs, ?int $rotationGroupId = null): AcademicAssignment
    {
        return AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear2026->id,
            'course_subject_id' => $cs->id,
            'section_id'        => $this->section->id,
            'teacher_id'        => $this->teacher->id,
            'rotation_group_id' => $rotationGroupId,
            'is_active'         => true,
        ]);
    }

    protected function createStudentEnrollment(string $name, string $doc): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => $name,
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
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'is_active'        => true,
        ]);
    }

    /**
     * TEST 1: Una sección con asignación regular válida y una asignación de rotación con actividades,
     * pero sin estudiantes elegibles en ese período, puede consolidar las materias regulares sin abortar.
     */
    public function test_section_consolidation_succeeds_when_rotation_has_activities_but_no_students_in_period(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csTech = $this->createCourseSubject('Tecnología', 'TEC9');

        $assignMath = $this->createAssignment($csMath);

        // Grupo de rotación para Tecnología
        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Rotación Tecnología',
            'is_active'        => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csTech->id,
            'is_active'         => true,
        ]);

        $assignTech = $this->createAssignment($csTech, $rotGroup->id);

        // Estudiantes en la sección
        $enr1 = $this->createStudentEnrollment('Estudiante Uno', 'DOC-01');
        $enr2 = $this->createStudentEnrollment('Estudiante Dos', 'DOC-02');

        // Actividades en Matemáticas (100%) y notas para ambos estudiantes
        $actMath = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignMath->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Evaluación Matemáticas P1',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr1->id,
            'activity_id'    => $actMath->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUser->id,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr2->id,
            'activity_id'    => $actMath->id,
            'value'          => 3.8,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // Actividad creada en Tecnología para P1 (por planeación del docente),
        // pero NINGÚN estudiante está cursando Tecnología en P1 (cursarán en P2).
        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignTech->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Taller Tecnología P1',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        // Ejecutar consolidación por sección para P1
        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);

        // 1. Matemáticas debe haberse consolidado exitosamente para ambos estudiantes
        $resMath1 = PeriodResult::where('enrollment_id', $enr1->id)
            ->where('period_id', $this->period2026_1->id)
            ->where('course_subject_id', $csMath->id)
            ->first();
        $this->assertNotNull($resMath1, 'Estudiante 1 debe tener PeriodResult en Matemáticas');
        $this->assertEquals(4.5, (float) $resMath1->subject_average);

        $resMath2 = PeriodResult::where('enrollment_id', $enr2->id)
            ->where('period_id', $this->period2026_1->id)
            ->where('course_subject_id', $csMath->id)
            ->first();
        $this->assertNotNull($resMath2, 'Estudiante 2 debe tener PeriodResult en Matemáticas');
        $this->assertEquals(3.8, (float) $resMath2->subject_average);

        // 2. Tecnología NO debe generar ningún PeriodResult en P1
        $techResultsCount = PeriodResult::where('course_subject_id', $csTech->id)
            ->where('period_id', $this->period2026_1->id)
            ->count();
        $this->assertEquals(0, $techResultsCount, 'Tecnología no debe tener resultados en P1 porque no tenía estudiantes elegibles');
    }

    /**
     * TEST 2: Rotación sin estudiantes no genera resultados indebidos.
     */
    public function test_rotation_without_eligible_students_does_not_generate_undue_period_results(): void
    {
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');
        $csArt = $this->createCourseSubject('Artes', 'ART9');

        $assignSpanish = $this->createAssignment($csSpanish);

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Rotación Artes',
            'is_active'        => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csArt->id,
            'is_active'         => true,
        ]);

        $assignArt = $this->createAssignment($csArt, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Artes', 'DOC-ART');

        // Calificación en Español en P1
        $actSpanish = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignSpanish->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Lectura Crítica P1',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr->id,
            'activity_id'    => $actSpanish->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // Actividad en Artes en P1 pero sin estudiantes
        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignArt->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Pintura P1',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);

        $this->assertDatabaseMissing('period_results', [
            'course_subject_id' => $csArt->id,
            'period_id'         => $this->period2026_1->id,
        ]);
    }

    /**
     * TEST 3: Un período de otro año académico se rechaza con el error claro asociado a period_id.
     */
    public function test_period_from_different_academic_year_is_rejected_with_clear_validation_error(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $this->createAssignment($csMath);
        $this->createStudentEnrollment('Estudiante Año Test', 'DOC-YR');

        $this->expectException(ValidationException::class);

        try {
            // Sección pertenece a 2026, pero se pasa el período de 2027
            $this->service->calculateForSection($this->section->id, $this->period2027_1->id);
        } catch (ValidationException $e) {
            $this->assertTrue($e->validator->errors()->has('period_id'), 'Debe reportar error en el campo period_id');
            $this->assertEquals(
                'El período no pertenece al año académico de la sección.',
                $e->validator->errors()->first('period_id')
            );
            throw $e;
        }
    }

    /**
     * TEST 4: Múltiples materias regulares válidas continúan consolidándose correctamente.
     */
    public function test_multiple_regular_assignments_consolidate_correctly_alongside_inactive_rotation(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csScience = $this->createCourseSubject('Ciencias', 'CN9');
        $csMusic = $this->createCourseSubject('Música', 'MUS9');

        $assignMath = $this->createAssignment($csMath);
        $assignScience = $this->createAssignment($csScience);

        // Música como rotación sin estudiantes en P1
        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Música',
            'is_active'        => true,
        ]);
        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csMusic->id,
            'is_active'         => true,
        ]);
        $assignMusic = $this->createAssignment($csMusic, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Multi', 'DOC-MULTI');

        // Notas en Matemáticas
        $actMath = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignMath->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Math',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr->id,
            'activity_id'    => $actMath->id,
            'value'          => 4.2,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // Notas en Ciencias
        $actSci = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignScience->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Sci',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr->id,
            'activity_id'    => $actSci->id,
            'value'          => 3.6,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // Actividad en Música sin alumnos en P1
        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignMusic->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Music',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);

        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $enr->id,
            'course_subject_id' => $csMath->id,
            'period_id'         => $this->period2026_1->id,
            'subject_average'   => 4.20,
        ]);

        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $enr->id,
            'course_subject_id' => $csScience->id,
            'period_id'         => $this->period2026_1->id,
            'subject_average'   => 3.60,
        ]);

        $this->assertDatabaseMissing('period_results', [
            'enrollment_id'     => $enr->id,
            'course_subject_id' => $csMusic->id,
            'period_id'         => $this->period2026_1->id,
        ]);
    }

    /**
     * TEST 5: La consolidación repetida conserva la idempotencia estricta.
     */
    public function test_repeated_consolidation_maintains_strict_idempotency(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csTech = $this->createCourseSubject('Tecnología', 'TEC9');

        $assignMath = $this->createAssignment($csMath);

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Tecnología',
            'is_active'        => true,
        ]);
        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csTech->id,
            'is_active'         => true,
        ]);
        $assignTech = $this->createAssignment($csTech, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Idempotente', 'DOC-IDEMP');

        $actMath = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignMath->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Math Idemp',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr->id,
            'activity_id'    => $actMath->id,
            'value'          => 4.8,
            'graded_by'      => $this->teacherUser->id,
        ]);

        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignTech->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Tech Idemp',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        // Primera ejecución
        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);
        $countFirstRun = PeriodResult::where('period_id', $this->period2026_1->id)->count();

        // Segunda ejecución
        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);
        $countSecondRun = PeriodResult::where('period_id', $this->period2026_1->id)->count();

        $this->assertEquals(1, $countFirstRun);
        $this->assertEquals($countFirstRun, $countSecondRun, 'El número de resultados debe mantenerse idéntico en ejecuciones sucesivas');

        $result = PeriodResult::where('enrollment_id', $enr->id)->where('course_subject_id', $csMath->id)->first();
        $this->assertEquals(4.80, (float) $result->subject_average);
    }

    /**
     * TEST 6: Asignación de rotación que SÍ tiene estudiantes elegibles en el período sí se consolida.
     */
    public function test_rotation_with_eligible_students_in_period_is_consolidated_normally(): void
    {
        $csTech = $this->createCourseSubject('Tecnología', 'TEC9');

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Tecnología Activo',
            'is_active'        => true,
        ]);
        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csTech->id,
            'is_active'         => true,
        ]);
        $assignTech = $this->createAssignment($csTech, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Rotación Activa', 'DOC-ROT-ACT');

        EnrollmentRotationGroup::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        // Aplicar rotación en P1
        app(RotationService::class)->applyRotation($rotGroup->id, $this->period2026_1->id, $csTech->id);

        $actTech = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignTech->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Taller Tecnología P1 Activo',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enr->id,
            'activity_id'    => $actTech->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUser->id,
        ]);

        $this->service->calculateForSection($this->section->id, $this->period2026_1->id);

        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $enr->id,
            'course_subject_id' => $csTech->id,
            'period_id'         => $this->period2026_1->id,
            'subject_average'   => 4.00,
        ]);
    }

    /**
     * TEST 7: Si solo hay una rotación con actividades pero sin estudiantes, arroja el mensaje diagnóstico esperado.
     */
    public function test_section_with_only_empty_rotation_throws_diagnostic_message(): void
    {
        $csTech = $this->createCourseSubject('Tecnología', 'TEC9');

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear2026->id,
            'name'             => 'Grupo Solo Rotación',
            'is_active'        => true,
        ]);
        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csTech->id,
            'is_active'         => true,
        ]);
        $assignTech = $this->createAssignment($csTech, $rotGroup->id);

        // Actividad en P1 pero sin estudiantes
        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignTech->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Taller Vacío',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        $this->expectException(ValidationException::class);

        try {
            $this->service->calculateForSection($this->section->id, $this->period2026_1->id);
        } catch (ValidationException $e) {
            $this->assertTrue($e->validator->errors()->has('section_id'));
            $this->assertStringContainsString('No hay asignaciones con actividades para el PERIODO', $e->validator->errors()->first('section_id'));
            throw $e;
        }
    }

    /**
     * TEST 8: Una asignación regular sin estudiantes matriculados arroja la excepción esperada (no se silencia).
     */
    public function test_regular_assignment_without_students_throws_validation_exception_and_is_not_silenced(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $assignMath = $this->createAssignment($csMath);

        Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $assignMath->id,
            'period_id'      => $this->period2026_1->id,
            'name'           => 'Actividad Sin Alumnos',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        $this->expectException(ValidationException::class);

        try {
            $this->service->calculateForSection($this->section->id, $this->period2026_1->id);
        } catch (ValidationException $e) {
            $this->assertTrue($e->validator->errors()->has('assignment_id'));
            $this->assertEquals('No hay estudiantes matriculados en este grupo.', $e->validator->errors()->first('assignment_id'));
            throw $e;
        }
    }
}
