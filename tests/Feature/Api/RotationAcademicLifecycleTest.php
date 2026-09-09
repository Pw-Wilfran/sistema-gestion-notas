<?php

namespace Tests\Feature\Api;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\FinalSubjectResult;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Academic\RotationService;
use App\Services\FinalSubjectResultService;
use App\Services\PeriodClosingService;
use App\Services\ReportDataBuilder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RotationAcademicLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA;
    private User $teacherUserB;
    private Teacher $teacherA;
    private Teacher $teacherB;
    private AcademicYear $yearA;
    private GradingSystem $gradingSystemA;
    private GradingScale $scalePassingA;
    private Course $courseA;
    private Section $section6B;
    private Section $section6A;
    private Subject $subjTec;
    private Subject $subjArt;
    private Subject $subjMat;
    private CourseSubject $csTec;
    private CourseSubject $csArt;
    private CourseSubject $csMat;
    private RotationGroup $groupA;
    private RotationGroup $groupB;
    private Enrollment $enrollmentA;
    private Enrollment $enrollmentB;
    private Period $period1;
    private Period $period2;
    private Period $period3;
    private Period $period4;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones y usuarios
        $this->instA = Institution::factory()->create(['name' => 'Colegio Alfa']);
        $this->instB = Institution::factory()->create(['name' => 'Colegio Beta']);

        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        $this->teacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA->roles()->attach($roleTeacher->id);
        $this->teacherA = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA->id,
            'document'       => 'DOC-TEA-A',
            'specialty'      => 'Tecnología',
            'is_active'      => true,
        ]);

        $this->teacherUserB = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserB->roles()->attach($roleTeacher->id);
        $this->teacherB = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserB->id,
            'document'       => 'DOC-TEA-B',
            'specialty'      => 'Artes',
            'is_active'      => true,
        ]);

        // 2. Sistema de calificación
        $this->gradingSystemA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Escala Numérica',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        $this->scalePassingA = GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Aprobado',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Reprobado',
            'min_score'         => 1.0,
            'max_score'         => 2.99,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        // 3. Año académico y períodos
        $this->yearA = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => '2026',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period1 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-16',
            'end_date'         => '2026-06-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period3 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 3',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-07-01',
            'end_date'         => '2026-09-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period4 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 4',
            'number'           => 4,
            'percentage'       => 25.0,
            'start_date'       => '2026-09-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 4. Estructura Académica (Grado 6°, Secciones 6A y 6B)
        $this->courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => '6° Grado',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 6,
            'is_active'      => true,
        ]);

        $this->section6B = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->courseA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => '6B',
            'is_active'        => true,
        ]);

        $this->section6A = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->courseA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => '6A',
            'is_active'        => true,
        ]);

        // 5. Materias y CourseSubjects
        $area = Area::create(['institution_id' => $this->instA->id, 'name' => 'Técnica', 'is_active' => true]);

        $this->subjTec = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC6', 'is_active' => true]);
        $this->subjArt = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART6', 'is_active' => true]);
        $this->subjMat = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Matemáticas', 'code' => 'MAT6', 'is_active' => true]);

        $this->csTec = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $this->subjTec->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->csArt = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $this->subjArt->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->csMat = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $this->subjMat->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // 6. Grupos de Rotación en 6B
        $this->groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section6B->id,
            'name'           => 'Grupo A',
            'is_active'      => true,
        ]);

        $this->groupB = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section6B->id,
            'name'           => 'Grupo B',
            'is_active'      => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->groupA->id,
            'course_subject_id' => $this->csTec->id,
            'rotation_order'    => 1,
            'is_active'         => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->groupA->id,
            'course_subject_id' => $this->csArt->id,
            'rotation_order'    => 2,
            'is_active'         => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->groupB->id,
            'course_subject_id' => $this->csArt->id,
            'rotation_order'    => 1,
            'is_active'         => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->groupB->id,
            'course_subject_id' => $this->csTec->id,
            'rotation_order'    => 2,
            'is_active'         => true,
        ]);

        // 7. Estudiantes y Matrículas en 6B
        $userStudentA = User::factory()->create(['institution_id' => $this->instA->id, 'first_name' => 'Carlos', 'last_name' => 'Alfa']);
        $studentA = Student::create(['institution_id' => $this->instA->id, 'user_id' => $userStudentA->id, 'document' => 'DOC-A', 'is_active' => true]);
        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $studentA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->section6B->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $userStudentB = User::factory()->create(['institution_id' => $this->instA->id, 'first_name' => 'Beatriz', 'last_name' => 'Beta']);
        $studentB = Student::create(['institution_id' => $this->instA->id, 'user_id' => $userStudentB->id, 'document' => 'DOC-B', 'is_active' => true]);
        $this->enrollmentB = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $studentB->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->section6B->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollmentB->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);
    }

    /**
     * TEST 1: El gradebook de un grupo de rotación solo lista y acepta a los estudiantes de su grupo.
     */
    public function test_rotation_group_gradebook_only_accepts_and_lists_group_students()
    {
        $assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $activity = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignmentA->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Taller 1',
            'percentage'     => 100,
            'due_date'       => '2026-03-01',
            'is_active'      => true,
        ]);

        // 1. Consultar gradebook como docente
        $response = $this->actingAs($this->teacherUserA)->getJson("/api/activities/{$activity->id}/gradebook");
        $response->assertStatus(200);

        $studentIds = collect($response->json('students'))->pluck('enrollment_id')->toArray();
        $this->assertContains($this->enrollmentA->id, $studentIds);
        $this->assertNotContains($this->enrollmentB->id, $studentIds);

        // 2. Intentar calificar al estudiante B (de otro grupo) debe fallar con 422
        $failPayload = [
            'grades' => [
                ['enrollment_id' => $this->enrollmentB->id, 'value' => 4.0],
            ],
        ];
        $failResponse = $this->actingAs($this->teacherUserA)->putJson("/api/activities/{$activity->id}/gradebook", $failPayload);
        $failResponse->assertStatus(422);

        // 3. Calificar al estudiante A (del grupo correspondiente) debe ser exitoso
        $successPayload = [
            'grades' => [
                ['enrollment_id' => $this->enrollmentA->id, 'value' => 4.2],
            ],
        ];
        $successResponse = $this->actingAs($this->teacherUserA)->putJson("/api/activities/{$activity->id}/gradebook", $successPayload);
        $successResponse->assertStatus(200);

        $this->assertDatabaseHas('grades', [
            'activity_id'   => $activity->id,
            'enrollment_id' => $this->enrollmentA->id,
            'value'         => 4.2,
        ]);
    }

    /**
     * TEST 2: El cierre de período se ejecuta con éxito en secciones con grupos de rotación.
     */
    public function test_period_closing_succeeds_with_rotation_groups()
    {
        // Asignación A: Grupo A -> Tecnología
        $assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // Asignación B: Grupo B -> Artes
        $assignmentB = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherB->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        // Actividad en A (P1)
        $actA = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignmentA->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Proyecto Tec P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-15',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        // Actividad en B (P1)
        $actB = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignmentB->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Pintura P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-15',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actB->id,
            'enrollment_id'  => $this->enrollmentB->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUserB->id,
        ]);

        // Cerrar período usando PeriodClosingService
        /** @var PeriodClosingService $closingService */
        $closingService = app(PeriodClosingService::class);
        $result = $closingService->close($this->period1->id, $this->adminA->id, 'Cierre P1 con rotación');

        $this->assertNotNull($result['period_closing']);
        $this->assertEquals('CLOSED', $this->period1->fresh()->status);

        // Validar que se generaron los PeriodResult correctos sin cruces
        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csTec->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.0,
        ]);

        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $this->enrollmentB->id,
            'course_subject_id' => $this->csArt->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.5,
        ]);
    }

    /**
     * TEST 3: FinalSubjectResult calcula correctamente el promedio anual de una materia rotativa cursada en un único período.
     */
    public function test_final_subject_result_calculates_correctly_for_single_period_rotation_subject()
    {
        // Todos los periodos cerrados
        $this->period1->update(['status' => 'CLOSED']);
        $this->period2->update(['status' => 'CLOSED']);
        $this->period3->update(['status' => 'CLOSED']);
        $this->period4->update(['status' => 'CLOSED']);

        // Estudiante A cursó Tecnología solo en P1
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csTec->id,
            'period_id'         => $this->period1->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csTec->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
            'grading_scale_id'  => $this->scalePassingA->id,
        ]);

        /** @var FinalSubjectResultService $finalService */
        $finalService = app(FinalSubjectResultService::class);
        $finalResult = $finalService->calculateForStudentAndSubject($this->enrollmentA->id, $this->csTec->id);

        $this->assertNotNull($finalResult);
        $this->assertEquals(4.0, (float) $finalResult->final_average);
        $this->assertEquals('APPROVED', $finalResult->approval_status);
        $this->assertFalse((bool) $finalResult->is_failed);
    }

    /**
     * TEST 4: El boletín acumulativo conserva el historial de materias rotativas a través de los períodos.
     */
    public function test_cumulative_report_card_preserves_rotation_history_across_periods()
    {
        // P1: Estudiante A tiene Tecnología = 4.0
        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csTec->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
            'grading_scale_id'  => $this->scalePassingA->id,
        ]);

        // P2: Estudiante A tiene Artes = 4.5
        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csArt->id,
            'period_id'         => $this->period2->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
            'grading_scale_id'  => $this->scalePassingA->id,
        ]);

        // Generar boletín para el período 2
        /** @var ReportDataBuilder $reportBuilder */
        $reportBuilder = app(ReportDataBuilder::class);
        $reportData = $reportBuilder->buildReportData($this->enrollmentA, $this->period2, ReportType::PERIOD);

        $subjectRows = collect($reportData->subjects);

        // Comprobar que existen ambas materias en las filas del reporte
        $tecRow = $subjectRows->firstWhere('subjectName', 'Tecnología');
        $artRow = $subjectRows->firstWhere('subjectName', 'Artes');

        $this->assertNotNull($tecRow, 'Tecnología cursada en P1 debe aparecer en el boletín del P2');
        $this->assertNotNull($artRow, 'Artes cursada en P2 debe aparecer en el boletín del P2');

        // Comprobar que los puntajes conservan la historia por período
        $this->assertEquals(4.0, $tecRow->scores[$this->period1->id]);
        $this->assertArrayNotHasKey($this->period2->id, $tecRow->scores);

        $this->assertArrayNotHasKey($this->period1->id, $artRow->scores);
        $this->assertEquals(4.5, $artRow->scores[$this->period2->id]);
    }

    /**
     * TEST 5: El registro masivo de asistencia rechaza estudiantes de otro grupo de rotación.
     */
    public function test_attendance_rejects_student_from_other_rotation_group()
    {
        $assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // Intentar registrar asistencia con Estudiante B (de Grupo B) en Asignación A (Grupo A)
        $failPayload = [
            'period_id'   => $this->period1->id,
            'date'        => '2026-02-02', // Lunes lectivo
            'attendances' => [
                ['enrollment_id' => $this->enrollmentB->id, 'status' => 'PRESENT'],
            ],
        ];

        $failResponse = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$assignmentA->id}/attendances/bulk", $failPayload);
        $failResponse->assertStatus(422);

        // Registrar asistencia con Estudiante A (de Grupo A)
        $successPayload = [
            'period_id'   => $this->period1->id,
            'date'        => '2026-02-02',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT'],
            ],
        ];

        $successResponse = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$assignmentA->id}/attendances/bulk", $successPayload);
        $successResponse->assertStatus(200);

        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $assignmentA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'date'          => '2026-02-02',
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * TEST 6: El historial de rotación en EnrollmentSubject se conserva al aplicar rotaciones de períodos subsecuentes.
     */
    public function test_rotation_history_is_preserved_when_applying_subsequent_periods()
    {
        AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherB->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        /** @var RotationService $rotationService */
        $rotationService = app(RotationService::class);

        // Período 1: Grupo A rota a Tecnología
        $resP1 = $rotationService->applyRotation($this->groupA->id, $this->period1->id, $this->csTec->id);
        $this->assertTrue($resP1['success']);

        // Período 2: Grupo A rota a Artes
        $resP2 = $rotationService->applyRotation($this->groupA->id, $this->period2->id, $this->csArt->id);
        $this->assertTrue($resP2['success']);

        // Comprobar que coexisten ambos registros históricos
        $this->assertDatabaseHas('enrollment_subjects', [
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csTec->id,
            'period_id'         => $this->period1->id,
            'type'              => 'ROTATION',
        ]);

        $this->assertDatabaseHas('enrollment_subjects', [
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csArt->id,
            'period_id'         => $this->period2->id,
            'type'              => 'ROTATION',
        ]);
    }

    /**
     * TEST 7: Regresión de la sección normal sin rotación (6A).
     */
    public function test_non_rotation_standard_flow_remains_functional_regression()
    {
        $userStudentC = User::factory()->create(['institution_id' => $this->instA->id, 'first_name' => 'Camilo', 'last_name' => 'Común']);
        $studentC = Student::create(['institution_id' => $this->instA->id, 'user_id' => $userStudentC->id, 'document' => 'DOC-C', 'is_active' => true]);
        $enrollmentC = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $studentC->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->section6A->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // Asignación regular sin rotación (Matemáticas en 6A)
        $assignmentMat = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csMat->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6A->id,
            'rotation_group_id' => null,
            'is_active'         => true,
        ]);

        $actMat = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignmentMat->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Examen Parcial 1',
            'percentage'     => 100,
            'due_date'       => '2026-03-20',
            'is_active'      => true,
        ]);

        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actMat->id,
            'enrollment_id'  => $enrollmentC->id,
            'value'          => 4.8,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        // Cierre de período
        /** @var PeriodClosingService $closingService */
        $closingService = app(PeriodClosingService::class);
        $res = $closingService->close($this->period1->id, $this->adminA->id, 'Cierre regular 6A');

        $this->assertNotNull($res['period_closing']);

        $this->assertDatabaseHas('period_results', [
            'enrollment_id'     => $enrollmentC->id,
            'course_subject_id' => $this->csMat->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.8,
        ]);
    }

    /**
     * TEST 8: Aislamiento Multi-Tenant en todo el ciclo de rotaciones.
     */
    public function test_multi_tenant_isolation_in_rotation_lifecycle()
    {
        $assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $actA = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignmentA->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Taller 1 Tenant A',
            'percentage'     => 100,
            'due_date'       => '2026-03-10',
            'is_active'      => true,
        ]);

        // 1. Docente de Institución B no puede acceder al gradebook de la asignación de A
        $teacherUserForeign = User::factory()->create(['institution_id' => $this->instB->id]);
        $teacherUserForeign->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);

        $foreignResponse = $this->actingAs($teacherUserForeign)->getJson("/api/activities/{$actA->id}/gradebook");
        $this->assertContains($foreignResponse->status(), [403, 404]);

        // 2. Admin de Institución B no puede registrar asistencia en asignación de A
        $adminBResponse = $this->actingAs($this->adminB)->postJson("/api/assignments/{$assignmentA->id}/attendances/bulk", [
            'period_id'   => $this->period1->id,
            'date'        => '2026-02-02',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT'],
            ],
        ]);
        $this->assertContains($adminBResponse->status(), [403, 404]);
    }

    /**
     * TEST 9 (Escenario Completo Solicitado):
     * Sección 6B con dos grupos y rotación cruzada:
     * - Grupo A: P1 Tecnología -> P2 Artes
     * - Grupo B: P1 Artes -> P2 Tecnología
     * Valida todo el ciclo: rotación, actividades, notas, asistencia, cierres P1 y P2,
     * boletín acumulativo sin pérdida de historia y resultados finales anuales correctos.
     */
    public function test_complete_cross_rotation_flow_p1_and_p2_with_real_history()
    {
        // 1. Asignaciones académicas docentes
        // Asignación A1: Docente A enseña Tecnología a Grupo A
        $assignA1 = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // Asignación B1: Docente B enseña Artes a Grupo B
        $assignB1 = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherB->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        // Asignación A2: Docente B enseña Artes a Grupo A (en P2)
        $assignA2 = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherB->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // Asignación B2: Docente A enseña Tecnología a Grupo B (en P2)
        $assignB2 = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->section6B->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        /** @var RotationService $rotationService */
        $rotationService = app(RotationService::class);
        /** @var PeriodClosingService $closingService */
        $closingService = app(PeriodClosingService::class);
        /** @var ReportDataBuilder $reportBuilder */
        $reportBuilder = app(ReportDataBuilder::class);
        /** @var FinalSubjectResultService $finalService */
        $finalService = app(FinalSubjectResultService::class);

        // =========================================================================
        // PERÍODO 1: Grupo A -> Tecnología (4.0), Grupo B -> Artes (4.2)
        // =========================================================================
        $rotationService->applyRotation($this->groupA->id, $this->period1->id, $this->csTec->id);
        $rotationService->applyRotation($this->groupB->id, $this->period1->id, $this->csArt->id);

        // Actividades P1
        $actA1 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignA1->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Tecnología P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-10',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actA1->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        $actB1 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignB1->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Artes P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-10',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actB1->id,
            'enrollment_id'  => $this->enrollmentB->id,
            'value'          => 4.2,
            'graded_by'      => $this->teacherUserB->id,
        ]);

        // Cierre de Período 1
        $closing1 = $closingService->close($this->period1->id, $this->adminA->id, 'Cierre Período 1');
        $this->assertNotNull($closing1['period_closing']);
        $this->assertEquals('CLOSED', $this->period1->fresh()->status);

        // =========================================================================
        // PERÍODO 2: Grupo A -> Artes (4.5), Grupo B -> Tecnología (3.8)
        // =========================================================================
        $rotationService->applyRotation($this->groupA->id, $this->period2->id, $this->csArt->id);
        $rotationService->applyRotation($this->groupB->id, $this->period2->id, $this->csTec->id);

        // Actividades P2
        $actA2 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignA2->id,
            'period_id'      => $this->period2->id,
            'name'           => 'Artes P2',
            'percentage'     => 100,
            'due_date'       => '2026-05-15',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actA2->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUserB->id,
        ]);

        $actB2 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $assignB2->id,
            'period_id'      => $this->period2->id,
            'name'           => 'Tecnología P2',
            'percentage'     => 100,
            'due_date'       => '2026-05-15',
            'is_active'      => true,
        ]);
        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actB2->id,
            'enrollment_id'  => $this->enrollmentB->id,
            'value'          => 3.8,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        // Cierre de Período 2
        $closing2 = $closingService->close($this->period2->id, $this->adminA->id, 'Cierre Período 2');
        $this->assertNotNull($closing2['period_closing']);
        $this->assertEquals('CLOSED', $this->period2->fresh()->status);

        // =========================================================================
        // VALIDACIÓN DEL BOLETÍN ACUMULATIVO DEL PERÍODO 2
        // =========================================================================
        // Estudiante A (Carlos): en P1 tuvo Tecnología (4.0) y en P2 tuvo Artes (4.5)
        $reportCarlosP2 = $reportBuilder->buildReportData($this->enrollmentA, $this->period2, ReportType::PERIOD);
        $carlosRows = collect($reportCarlosP2->subjects);

        $rowCarlosTec = $carlosRows->firstWhere('subjectName', 'Tecnología');
        $rowCarlosArt = $carlosRows->firstWhere('subjectName', 'Artes');

        $this->assertNotNull($rowCarlosTec, 'Tecnología debe aparecer en el boletín P2 de Carlos');
        $this->assertNotNull($rowCarlosArt, 'Artes debe aparecer en el boletín P2 de Carlos');
        $this->assertEquals(4.0, $rowCarlosTec->scores[$this->period1->id]);
        $this->assertArrayNotHasKey($this->period2->id, $rowCarlosTec->scores);
        $this->assertArrayNotHasKey($this->period1->id, $rowCarlosArt->scores);
        $this->assertEquals(4.5, $rowCarlosArt->scores[$this->period2->id]);

        // Estudiante B (Beatriz): en P1 tuvo Artes (4.2) y en P2 tuvo Tecnología (3.8)
        $reportBeatrizP2 = $reportBuilder->buildReportData($this->enrollmentB, $this->period2, ReportType::PERIOD);
        $beatrizRows = collect($reportBeatrizP2->subjects);

        $rowBeatrizArt = $beatrizRows->firstWhere('subjectName', 'Artes');
        $rowBeatrizTec = $beatrizRows->firstWhere('subjectName', 'Tecnología');

        $this->assertNotNull($rowBeatrizArt, 'Artes debe aparecer en el boletín P2 de Beatriz');
        $this->assertNotNull($rowBeatrizTec, 'Tecnología debe aparecer en el boletín P2 de Beatriz');
        $this->assertEquals(4.2, $rowBeatrizArt->scores[$this->period1->id]);
        $this->assertArrayNotHasKey($this->period2->id, $rowBeatrizArt->scores);
        $this->assertArrayNotHasKey($this->period1->id, $rowBeatrizTec->scores);
        $this->assertEquals(3.8, $rowBeatrizTec->scores[$this->period2->id]);

        // =========================================================================
        // VALIDACIÓN DE RESULTADOS FINALES ANUALES
        // =========================================================================
        $this->period3->update(['status' => 'CLOSED']);
        $this->period4->update(['status' => 'CLOSED']);

        // Carlos
        $carlosFinalTec = $finalService->calculateForStudentAndSubject($this->enrollmentA->id, $this->csTec->id);
        $carlosFinalArt = $finalService->calculateForStudentAndSubject($this->enrollmentA->id, $this->csArt->id);

        $this->assertEquals(4.0, (float) $carlosFinalTec->final_average);
        $this->assertEquals('APPROVED', $carlosFinalTec->approval_status);
        $this->assertEquals(4.5, (float) $carlosFinalArt->final_average);
        $this->assertEquals('APPROVED', $carlosFinalArt->approval_status);

        // Beatriz
        $beatrizFinalArt = $finalService->calculateForStudentAndSubject($this->enrollmentB->id, $this->csArt->id);
        $beatrizFinalTec = $finalService->calculateForStudentAndSubject($this->enrollmentB->id, $this->csTec->id);

        $this->assertEquals(4.2, (float) $beatrizFinalArt->final_average);
        $this->assertEquals('APPROVED', $beatrizFinalArt->approval_status);
        $this->assertEquals(3.8, (float) $beatrizFinalTec->final_average);
        $this->assertEquals('APPROVED', $beatrizFinalTec->approval_status);
    }
}
