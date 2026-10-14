<?php

namespace Tests\Feature;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Enums\ReportType;
use App\Models\Activity;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Grade;
use App\Models\PeriodResult;
use App\Services\ActivityGradebookService;
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\PeriodClosingService;
use App\Services\ReportDataBuilder;
use App\DTOs\SubjectReportRow;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * H6-F: Corrección controlada de rotación y AcademicAssignment.
 */
class H6ControlledRotationAcademicAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserTec;
    private User $teacherUserArt;
    private Teacher $teacherTec;
    private Teacher $teacherArt;
    private AcademicYear $academicYear;
    private GradingSystem $gradingSystem;
    private Course $course;
    private Section $section;
    private CourseSubject $csTec;
    private CourseSubject $csArt;
    private RotationGroup $groupA;
    private RotationGroup $groupB;
    private Enrollment $enrollmentA1;
    private Enrollment $enrollmentA2;
    private Enrollment $enrollmentB1;
    private Enrollment $enrollmentB2;
    private Period $p1;
    private Period $p2;
    private Period $p3;
    private Period $p4;
    private AcademicAssignment $assignTec;
    private AcademicAssignment $assignArt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones y Usuarios
        $this->instA = Institution::factory()->create(['name' => 'Colegio Alfa']);
        $this->instB = Institution::factory()->create(['name' => 'Colegio Beta']);

        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        // Docentes
        $this->teacherUserTec = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserTec->roles()->attach($roleTeacher->id);
        $this->teacherTec = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserTec->id,
            'document'       => 'DOC-TEC',
            'specialty'      => 'Tecnología',
            'is_active'      => true,
        ]);

        $this->teacherUserArt = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserArt->roles()->attach($roleTeacher->id);
        $this->teacherArt = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserArt->id,
            'document'       => 'DOC-ART',
            'specialty'      => 'Artes',
            'is_active'      => true,
        ]);

        // Sistema de calificación
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Escala Numérica Nacional',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbrev'            => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 1,
            'is_passing'        => true,
        ]);

        // Año académico con períodos
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
        ]);

        $this->p1 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-03-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->p2 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-01',
            'end_date'         => '2026-06-15',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $this->p3 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Tercer Período',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-07-01',
            'end_date'         => '2026-09-15',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $this->p4 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Cuarto Período',
            'number'           => 4,
            'percentage'       => 25.0,
            'start_date'       => '2026-09-16',
            'end_date'         => '2026-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        // Curso y Sección
        $this->course = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => '6° Grado',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 6,
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '6B',
            'capacity'         => 30,
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        // Materias rotativas
        $area = Area::create(['institution_id' => $this->instA->id, 'name' => 'Tecnología y Arte', 'is_active' => true]);
        $subjTec = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC6', 'is_active' => true]);
        $subjArt = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART6', 'is_active' => true]);

        $this->csTec = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjTec->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->csArt = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjArt->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Grupos de rotación
        $this->groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section->id,
            'name'           => 'Grupo A',
            'is_active'      => true,
        ]);

        $this->groupB = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section->id,
            'name'           => 'Grupo B',
            'is_active'      => true,
        ]);

        // Materias en los grupos
        RotationGroupSubject::create([
            'institution_id'    => $this->instA->id,
            'rotation_group_id' => $this->groupA->id,
            'course_subject_id' => $this->csTec->id,
            'rotation_order'    => 1,
            'is_active'         => true,
        ]);
        RotationGroupSubject::create([
            'institution_id'    => $this->instA->id,
            'rotation_group_id' => $this->groupA->id,
            'course_subject_id' => $this->csArt->id,
            'rotation_order'    => 2,
            'is_active'         => true,
        ]);

        RotationGroupSubject::create([
            'institution_id'    => $this->instA->id,
            'rotation_group_id' => $this->groupB->id,
            'course_subject_id' => $this->csArt->id,
            'rotation_order'    => 1,
            'is_active'         => true,
        ]);
        RotationGroupSubject::create([
            'institution_id'    => $this->instA->id,
            'rotation_group_id' => $this->groupB->id,
            'course_subject_id' => $this->csTec->id,
            'rotation_order'    => 2,
            'is_active'         => true,
        ]);

        // Estudiantes
        $this->enrollmentA1 = $this->createStudentAndEnrollment('Estudiante A1', 'Pérez');
        $this->enrollmentA2 = $this->createStudentAndEnrollment('Estudiante A2', 'Gómez');
        $this->enrollmentB1 = $this->createStudentAndEnrollment('Estudiante B1', 'Rodríguez');
        $this->enrollmentB2 = $this->createStudentAndEnrollment('Estudiante B2', 'López');

        EnrollmentRotationGroup::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);
        EnrollmentRotationGroup::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA2->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        EnrollmentRotationGroup::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentB1->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);
        EnrollmentRotationGroup::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentB2->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        // =========================================================================
        // CONFIGURACIÓN EXACTA DE PRODUCCIÓN: SOLO 2 ASIGNACIONES DOCENTES
        // =========================================================================
        // Tecnología asignada inicialmente con rotation_group_id = Grupo A
        $this->assignTec = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // Artes asignada inicialmente con rotation_group_id = Grupo B
        $this->assignArt = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherArt->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);
    }

    private function createStudentAndEnrollment(string $firstName, string $lastName): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $this->instA->id,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
        ]);
        $student = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $user->id,
            'document'       => 'DOC-' . rand(100000, 999999),
            'is_active'      => true,
        ]);
        return Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
    }

    /**
     * Prueba los Pasos 5 y 6:
     * Rotación inicial (P1), Intercambio (P3) y verificación estricta de la planilla docente por período.
     */
    public function test_controlled_rotation_and_teacher_gradebook_enrollments_by_period()
    {
        // -------------------------------------------------------------------------
        // 1. ROTACIÓN INICIAL P1:
        // Grupo A -> Tecnología (Prioridad 1: asignTec tiene rotation_group_id = Grupo A)
        // Grupo B -> Artes      (Prioridad 1: assignArt tiene rotation_group_id = Grupo B)
        // -------------------------------------------------------------------------
        $resP1A = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP1A->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        $resP1B = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP1B->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // Verificación crítica en P1:
        // Docente Tec debe ver ÚNICAMENTE a los estudiantes de Grupo A
        $p1TecEnrollments = $this->assignTec->getEnrollments($this->p1->id)->pluck('id')->sort()->values()->toArray();
        $expectedGroupA = collect([$this->enrollmentA1->id, $this->enrollmentA2->id])->sort()->values()->toArray();
        $this->assertEquals($expectedGroupA, $p1TecEnrollments, 'En P1 Docente Tec debe ver solo Grupo A');

        // Docente Art debe ver ÚNICAMENTE a los estudiantes de Grupo B
        $p1ArtEnrollments = $this->assignArt->getEnrollments($this->p1->id)->pluck('id')->sort()->values()->toArray();
        $expectedGroupB = collect([$this->enrollmentB1->id, $this->enrollmentB2->id])->sort()->values()->toArray();
        $this->assertEquals($expectedGroupB, $p1ArtEnrollments, 'En P1 Docente Art debe ver solo Grupo B');

        // -------------------------------------------------------------------------
        // 2. INTERCAMBIO P3:
        // Grupo A -> Artes      (Prioridad 2: assignArt tiene rotation_group_id = Grupo B)
        // Grupo B -> Tecnología (Prioridad 2: assignTec tiene rotation_group_id = Grupo A)
        // -------------------------------------------------------------------------
        $this->p3->update(['status' => 'ACTIVE']);

        $resP3A = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP3A->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        $resP3B = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP3B->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // Verificación crítica en P3:
        // Docente Tec debe ver ÚNICAMENTE a los estudiantes de Grupo B
        $p3TecEnrollments = $this->assignTec->getEnrollments($this->p3->id)->pluck('id')->sort()->values()->toArray();
        $this->assertEquals($expectedGroupB, $p3TecEnrollments, 'En P3 Docente Tec debe ver solo Grupo B');

        // Docente Art debe ver ÚNICAMENTE a los estudiantes de Grupo A
        $p3ArtEnrollments = $this->assignArt->getEnrollments($this->p3->id)->pluck('id')->sort()->values()->toArray();
        $this->assertEquals($expectedGroupA, $p3ArtEnrollments, 'En P3 Docente Art debe ver solo Grupo A');

        // -------------------------------------------------------------------------
        // 3. NO MEZCLAR PERÍODOS:
        // P1 debe continuar mostrando a sus estudiantes originales intactos
        // -------------------------------------------------------------------------
        $p1TecAgain = $this->assignTec->getEnrollments($this->p1->id)->pluck('id')->sort()->values()->toArray();
        $this->assertEquals($expectedGroupA, $p1TecAgain, 'P1 Tec no debe alterarse tras rotar en P3');

        $p1ArtAgain = $this->assignArt->getEnrollments($this->p1->id)->pluck('id')->sort()->values()->toArray();
        $this->assertEquals($expectedGroupB, $p1ArtAgain, 'P1 Art no debe alterarse tras rotar en P3');

        // -------------------------------------------------------------------------
        // 4. IDEMPOTENCIA:
        // Re-ejecutar Grupo A -> P3 -> Artes produce assigned_count = 0
        // -------------------------------------------------------------------------
        $resIdempotent = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resIdempotent->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);
        $this->assertEquals(0, $resIdempotent->json('assigned_count'));

        // -------------------------------------------------------------------------
        // 5. PERÍODO CERRADO:
        // Intentar rotar en un período cerrado debe ser rechazado con 422
        // -------------------------------------------------------------------------
        $this->p1->update(['status' => 'CLOSED']);
        $resClosed = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resClosed->assertStatus(422);

        // -------------------------------------------------------------------------
        // 6. SIN ASIGNACIÓN DOCENTE:
        // Si una materia no tiene ningún AcademicAssignment en la sección, rechazar con 422
        // -------------------------------------------------------------------------
        $subjMus = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $this->csTec->subject->area_id, 'name' => 'Música', 'code' => 'MUS6', 'is_active' => true]);
        $csMus = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjMus->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);
        RotationGroupSubject::create([
            'institution_id'    => $this->instA->id,
            'rotation_group_id' => $this->groupA->id,
            'course_subject_id' => $csMus->id,
            'rotation_order'    => 3,
            'is_active'         => true,
        ]);

        $resNoAssign = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $csMus->id,
        ]);
        $resNoAssign->assertStatus(422)->assertJsonValidationErrors(['course_subject_id']);

        // -------------------------------------------------------------------------
        // 7. SEGURIDAD MULTITENANT:
        // Usuario de Institución B no puede rotar un grupo de Institución A
        // -------------------------------------------------------------------------
        $resCrossTenant = $this->actingAs($this->adminB)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $this->assertTrue(in_array($resCrossTenant->status(), [403, 404]), "Cross tenant request returned status {$resCrossTenant->status()}");
    }

    /**
     * Prueba los Pasos 9 y 10:
     * Ciclo completo P1 -> P2 -> P3 -> P4 con SOLO DOS ASIGNACIONES DOCENTES (1 por materia),
     * validando actividades, planilla docente, calificaciones, cierres, boletines y resultados finales.
     */
    public function test_h6_full_lifecycle_four_periods_with_only_two_assignments()
    {
        /** @var PeriodClosingService $closingService */
        $closingService = app(PeriodClosingService::class);
        /** @var FinalSubjectResultService $finalSubjectService */
        $finalSubjectService = app(FinalSubjectResultService::class);
        /** @var FinalResultService $finalResultService */
        $finalResultService = app(FinalResultService::class);
        /** @var ReportDataBuilder $reportBuilder */
        $reportBuilder = app(ReportDataBuilder::class);
        /** @var ActivityGradebookService $gradebookService */
        $gradebookService = app(ActivityGradebookService::class);

        // =========================================================================
        // P1: ROTACIÓN Y CALIFICACIONES
        // Grupo A -> Tecnología (assignTec)
        // Grupo B -> Artes      (assignArt)
        // =========================================================================
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        // Actividades y notas en P1
        $actP1Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignTec->id,
            'period_id'      => $this->p1->id,
            'name'           => 'Taller 1 Tec P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-01',
            'is_active'      => true,
        ]);
        // Verificar planilla de la actividad
        $gbP1Tec = $gradebookService->getGradebook($actP1Tec);
        $this->assertCount(2, $gbP1Tec['students']);
        $this->assertEquals([$this->enrollmentA1->id, $this->enrollmentA2->id], collect($gbP1Tec['students'])->pluck('enrollment_id')->sort()->values()->toArray());

        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Tec->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.0, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Tec->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 3.8, 'graded_by' => $this->teacherUserTec->id]);

        $actP1Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignArt->id,
            'period_id'      => $this->p1->id,
            'name'           => 'Dibujo 1 Art P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-01',
            'is_active'      => true,
        ]);
        $gbP1Art = $gradebookService->getGradebook($actP1Art);
        $this->assertCount(2, $gbP1Art['students']);
        $this->assertEquals([$this->enrollmentB1->id, $this->enrollmentB2->id], collect($gbP1Art['students'])->pluck('enrollment_id')->sort()->values()->toArray());

        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Art->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 4.2, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Art->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.5, 'graded_by' => $this->teacherUserArt->id]);

        // Cierre P1
        $closingService->close($this->p1->id, $this->adminA->id, 'Cierre P1');
        $this->assertEquals('CLOSED', $this->p1->fresh()->status);

        // =========================================================================
        // P2: CONTINUACIÓN SEMESTRE 1
        // Grupo A -> Tecnología
        // Grupo B -> Artes
        // =========================================================================
        $this->p2->update(['status' => 'ACTIVE']);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 0]);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 0]);

        $actP2Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignTec->id,
            'period_id'      => $this->p2->id,
            'name'           => 'Proyecto Tec P2',
            'percentage'     => 100,
            'due_date'       => '2026-05-15',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP2Tec->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.2, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP2Tec->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 4.0, 'graded_by' => $this->teacherUserTec->id]);

        $actP2Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignArt->id,
            'period_id'      => $this->p2->id,
            'name'           => 'Pintura Art P2',
            'percentage'     => 100,
            'due_date'       => '2026-05-15',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP2Art->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 4.4, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP2Art->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.6, 'graded_by' => $this->teacherUserArt->id]);

        // Cierre P2
        $closingService->close($this->p2->id, $this->adminA->id, 'Cierre P2');
        $this->assertEquals('CLOSED', $this->p2->fresh()->status);

        // =========================================================================
        // P3: INTERCAMBIO (SEGUNDO SEMESTRE)
        // Grupo A -> Artes      (usando assignArt, asignada originalmente a Grupo B)
        // Grupo B -> Tecnología (usando assignTec, asignada originalmente a Grupo A)
        // =========================================================================
        $this->p3->update(['status' => 'ACTIVE']);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        // Actividades en P3 usando las MISMAS 2 asignaciones docentes
        $actP3Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignArt->id, // asignación de Artes
            'period_id'      => $this->p3->id,
            'name'           => 'Escultura P3',
            'percentage'     => 100,
            'due_date'       => '2026-08-10',
            'is_active'      => true,
        ]);
        // Comprobación crítica: en P3, Docente Artes ve a GRUPO A
        $gbP3Art = $gradebookService->getGradebook($actP3Art);
        $this->assertCount(2, $gbP3Art['students']);
        $this->assertEquals([$this->enrollmentA1->id, $this->enrollmentA2->id], collect($gbP3Art['students'])->pluck('enrollment_id')->sort()->values()->toArray());

        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Art->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.5, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Art->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 4.3, 'graded_by' => $this->teacherUserArt->id]);

        $actP3Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignTec->id, // asignación de Tecnología
            'period_id'      => $this->p3->id,
            'name'           => 'Robótica P3',
            'percentage'     => 100,
            'due_date'       => '2026-08-10',
            'is_active'      => true,
        ]);
        // Comprobación crítica: en P3, Docente Tecnología ve a GRUPO B
        $gbP3Tec = $gradebookService->getGradebook($actP3Tec);
        $this->assertCount(2, $gbP3Tec['students']);
        $this->assertEquals([$this->enrollmentB1->id, $this->enrollmentB2->id], collect($gbP3Tec['students'])->pluck('enrollment_id')->sort()->values()->toArray());

        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Tec->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 3.9, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Tec->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.1, 'graded_by' => $this->teacherUserTec->id]);

        // Cierre P3
        $closingService->close($this->p3->id, $this->adminA->id, 'Cierre P3');
        $this->assertEquals('CLOSED', $this->p3->fresh()->status);

        // =========================================================================
        // P4: CONTINUACIÓN SEGUNDO SEMESTRE
        // Grupo A -> Artes
        // Grupo B -> Tecnología
        // =========================================================================
        $this->p4->update(['status' => 'ACTIVE']);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p4->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 0]);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p4->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 0]);

        $actP4Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignArt->id,
            'period_id'      => $this->p4->id,
            'name'           => 'Mural Art P4',
            'percentage'     => 100,
            'due_date'       => '2026-10-20',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Art->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.7, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Art->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 4.9, 'graded_by' => $this->teacherUserArt->id]);

        $actP4Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignTec->id,
            'period_id'      => $this->p4->id,
            'name'           => 'Feria Tec P4',
            'percentage'     => 100,
            'due_date'       => '2026-10-20',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Tec->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 4.3, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Tec->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.5, 'graded_by' => $this->teacherUserTec->id]);

        // Cierre P4
        $closingService->close($this->p4->id, $this->adminA->id, 'Cierre P4');
        $this->assertEquals('CLOSED', $this->p4->fresh()->status);

        // =========================================================================
        // VERIFICACIÓN DEL HISTORIAL INTACTO EN EnrollmentSubject
        // 4 períodos x 2 materias x 2 estudiantes por grupo = 16 registros
        // =========================================================================
        $activeRotations = EnrollmentSubject::where('type', 'ROTATION')->where('is_active', true)->get();
        $this->assertCount(16, $activeRotations);

        // Grupo A tiene exactamente P1 y P2 en Tecnología, y P3 y P4 en Artes (activos)
        $a1TecPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)->where('course_subject_id', $this->csTec->id)->where('is_active', true)->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p1->id, $this->p2->id], $a1TecPeriods);

        $a1ArtPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)->where('course_subject_id', $this->csArt->id)->where('is_active', true)->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p3->id, $this->p4->id], $a1ArtPeriods);

        // Grupo B tiene exactamente P1 y P2 en Artes, y P3 y P4 en Tecnología (activos)
        $b1ArtPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentB1->id)->where('course_subject_id', $this->csArt->id)->where('is_active', true)->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p1->id, $this->p2->id], $b1ArtPeriods);

        $b1TecPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentB1->id)->where('course_subject_id', $this->csTec->id)->where('is_active', true)->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p3->id, $this->p4->id], $b1TecPeriods);

        // =========================================================================
        // RESULTADOS FINALES Y BOLETÍN
        // =========================================================================
        // Calcular resultados finales por materia
        $fsrA1Tec = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentA1->id, $this->csTec->id);
        $this->assertNotNull($fsrA1Tec);
        // (4.0 + 4.2) / 2 = 4.10
        $this->assertEquals(4.1, (float)$fsrA1Tec->final_average);

        $fsrA1Art = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentA1->id, $this->csArt->id);
        $this->assertNotNull($fsrA1Art);
        // (4.5 + 4.7) / 2 = 4.60
        $this->assertEquals(4.6, (float)$fsrA1Art->final_average);

        $fsrB1Art = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentB1->id, $this->csArt->id);
        $this->assertNotNull($fsrB1Art);
        // (4.2 + 4.4) / 2 = 4.30
        $this->assertEquals(4.3, (float)$fsrB1Art->final_average);

        $fsrB1Tec = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentB1->id, $this->csTec->id);
        $this->assertNotNull($fsrB1Tec);
        // (3.9 + 4.3) / 2 = 4.10
        $this->assertEquals(4.1, (float)$fsrB1Tec->final_average);

        // Boletín final de A1
        $finalResultService->calculateForSection($this->section->id);
        $reportA1 = $reportBuilder->buildReportData($this->enrollmentA1, null, ReportType::FINAL);
        $this->assertCount(1, $reportA1->subjects);

        /** @var SubjectReportRow $groupedRow */
        $groupedRow = collect($reportA1->subjects)->firstWhere('subjectName', 'Tecnología, Artes');
        $this->assertNotNull($groupedRow);
        assert($groupedRow instanceof SubjectReportRow);
        $this->assertEquals(4.0, $groupedRow->scores[$this->p1->id]);
        $this->assertEquals(4.2, $groupedRow->scores[$this->p2->id]);
        $this->assertEquals(4.5, $groupedRow->scores[$this->p3->id]);
        $this->assertEquals(4.7, $groupedRow->scores[$this->p4->id]);
        $this->assertEquals(4.4, $groupedRow->finalScore);
        $this->assertStringContainsString($this->teacherUserTec->full_name, $groupedRow->teacherName);
        $this->assertStringContainsString($this->teacherUserArt->full_name, $groupedRow->teacherName);
    }

    /**
     * H6-H: Exclusividad estricta de rotaciones (1 estudiante + 1 período = 1 CourseSubject ROTATION activo).
     * Prueba re-rotación en el mismo período, desactivación controlada con status DROPPED,
     * reactivación con status ENROLLED, idempotencia y preservación de historial previo.
     */
    public function test_h6_exclusivity_re_rotation_and_same_period_reconciliation()
    {
        // 1. P1: Rotación inicial
        // Grupo A -> Tecnología
        // Grupo B -> Artes
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['assigned_count' => 2]);

        // Verificar que en P1 cada estudiante tiene EXACTAMENTE 1 ROTATION activa
        foreach ([$this->enrollmentA1, $this->enrollmentA2, $this->enrollmentB1, $this->enrollmentB2] as $enr) {
            $countActiveP1 = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p1->id)
                ->where('type', 'ROTATION')
                ->where('is_active', true)
                ->count();
            $this->assertEquals(1, $countActiveP1, "Estudiante {$enr->id} debe tener exactamente 1 rotación activa en P1");
        }

        // 2. En P3: Grupo A inicialmente recibe Tecnología
        $this->p3->update(['status' => 'ACTIVE']);

        $resP3Initial = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP3Initial->assertStatus(200)->assertJson(['assigned_count' => 0]);

        // Verificamos que A1 tiene Tecnología en P3
        $a1TecP3 = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('course_subject_id', $this->csTec->id)
            ->first();
        $this->assertNotNull($a1TecP3);
        $this->assertTrue($a1TecP3->is_active);
        $this->assertEquals('ENROLLED', $a1TecP3->status);

        // 3. RE-ROTACIÓN EN EL MISMO PERÍODO:
        // Se corrige la rotación de P3: Grupo A pasa a Artes
        $resP3ReRotate = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP3ReRotate->assertStatus(200)->assertJson(['assigned_count' => 2]);

        // Verificación crítica de exclusividad:
        // A1 debe tener EXACTAMENTE 1 rotación activa en P3 (Artes)
        $a1ActiveP3 = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->get();
        $this->assertCount(1, $a1ActiveP3, 'A1 debe tener exactamente 1 rotación activa en P3');
        $this->assertEquals($this->csArt->id, $a1ActiveP3->first()->course_subject_id);
        $this->assertEquals('ENROLLED', $a1ActiveP3->first()->status);

        // El registro previo de Tecnología en P3 debe estar DESACTIVADO como DROPPED
        $a1TecP3Refreshed = $a1TecP3->fresh();
        $this->assertFalse($a1TecP3Refreshed->is_active, 'La materia rotativa anterior en P3 debe quedar inactiva');
        $this->assertEquals('DROPPED', $a1TecP3Refreshed->status, 'El estado de la materia anterior en P3 debe ser DROPPED');

        // Los registros históricos de P1 para A1 deben estar COMPLETAMENTE INTACTOS
        $a1P1Records = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p1->id)
            ->where('type', 'ROTATION')
            ->get();
        $this->assertCount(1, $a1P1Records);
        $this->assertTrue($a1P1Records->first()->is_active);
        $this->assertEquals('ENROLLED', $a1P1Records->first()->status);
        $this->assertEquals($this->csTec->id, $a1P1Records->first()->course_subject_id);

        // 4. IDEMPOTENCIA:
        // Repetir la rotación de P3 -> Artes
        $resP3Idempotent = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP3Idempotent->assertStatus(200)->assertJson(['assigned_count' => 0]);

        $a1ActiveP3AfterIdemp = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->count();
        $this->assertEquals(1, $a1ActiveP3AfterIdemp, 'Idempotencia no debe duplicar materias activas');

        // 5. REACTIVACIÓN:
        // Si se vuelve a rotar hacia Tecnología en P3:
        // Tecnología debe reactivarse (is_active = true, status = ENROLLED)
        // y Artes debe desactivarse (is_active = false, status = DROPPED)
        $resP3BackToTec = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP3BackToTec->assertStatus(200)->assertJson(['assigned_count' => 2]);

        $a1TecP3Reactivated = $a1TecP3->fresh();
        $this->assertTrue($a1TecP3Reactivated->is_active, 'Tecnología debe haber sido reactivada');
        $this->assertEquals('ENROLLED', $a1TecP3Reactivated->status);

        $a1ArtP3Deactivated = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('course_subject_id', $this->csArt->id)
            ->first();
        $this->assertFalse($a1ArtP3Deactivated->is_active, 'Artes debe haber sido desactivada al volver a Tecnología');
        $this->assertEquals('DROPPED', $a1ArtP3Deactivated->status);

        $this->assertEquals(1, EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->count());

        // 6. PLANILLA DOCENTE:
        // Como Grupo A está ahora en Tecnología para P3, el Docente de Artes NO debe verlos en P3
        $artEnrollmentsP3 = $this->assignArt->getEnrollments($this->p3->id);
        $this->assertFalse($artEnrollmentsP3->contains('id', $this->enrollmentA1->id));
        $this->assertFalse($artEnrollmentsP3->contains('id', $this->enrollmentA2->id));

        // El Docente de Tecnología SÍ debe verlos en P3
        $tecEnrollmentsP3 = $this->assignTec->getEnrollments($this->p3->id);
        $this->assertTrue($tecEnrollmentsP3->contains('id', $this->enrollmentA1->id));
        $this->assertTrue($tecEnrollmentsP3->contains('id', $this->enrollmentA2->id));
    }
}
