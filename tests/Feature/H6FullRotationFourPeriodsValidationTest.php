<?php

namespace Tests\Feature;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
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
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\PeriodClosingService;
use App\Services\ReportDataBuilder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * H6-D: Validación funcional completa del ciclo de rotaciones (P1, P2 -> P3, P4).
 */
class H6FullRotationFourPeriodsValidationTest extends TestCase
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
    private AcademicAssignment $assignA_Tec;
    private AcademicAssignment $assignB_Art;
    private AcademicAssignment $assignA_Art;
    private AcademicAssignment $assignB_Tec;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones y Usuarios
        $this->instA = Institution::factory()->create(['name' => 'Colegio Santander']);
        $this->instB = Institution::factory()->create(['name' => 'Colegio Bolivar']);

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

        // Sistema de calificación y escalas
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
            'name'              => 'Bajo',
            'abbrev'            => 'BJ',
            'min_score'         => 1.0,
            'max_score'         => 2.9,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbrev'            => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'abbrev'            => 'AT',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Superior',
            'abbrev'            => 'SP',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
            'is_passing'        => true,
        ]);

        // Año académico con 4 períodos de 25% cada uno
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

        // Área y Materias rotativas
        $area = Area::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Tecnología y Arte',
            'is_active'      => true,
        ]);

        $subjTec = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id'        => $area->id,
            'name'           => 'Tecnología',
            'code'           => 'TEC6',
            'is_active'      => true,
        ]);

        $subjArt = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id'        => $area->id,
            'name'           => 'Artes',
            'code'           => 'ART6',
            'is_active'      => true,
        ]);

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

        // Configurar materias para los grupos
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

        // Estudiantes: 2 en Grupo A, 2 en Grupo B
        $this->enrollmentA1 = $this->createStudentAndEnrollment('Estudiante A1', 'Pérez');
        $this->enrollmentA2 = $this->createStudentAndEnrollment('Estudiante A2', 'Gómez');
        $this->enrollmentB1 = $this->createStudentAndEnrollment('Estudiante B1', 'Rodríguez');
        $this->enrollmentB2 = $this->createStudentAndEnrollment('Estudiante B2', 'López');

        // Asociar a grupos de rotación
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

        // Asignaciones docentes específicas para cada grupo y materia
        // Semestre 1 (P1 y P2):
        $this->assignA_Tec = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $this->assignB_Art = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherArt->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        // Semestre 2 (P3 y P4):
        $this->assignA_Art = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherArt->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $this->assignB_Tec = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $this->csTec->id,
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
     * TEST COMPLETO H6-D:
     * Ciclo P1 -> P2 -> P3 -> P4, calificaciones, cierres, resultados finales, boletín y seguridad.
     */
    public function test_h6_full_rotation_four_periods_lifecycle_validation()
    {
        /** @var PeriodClosingService $closingService */
        $closingService = app(PeriodClosingService::class);
        /** @var FinalSubjectResultService $finalSubjectService */
        $finalSubjectService = app(FinalSubjectResultService::class);
        /** @var FinalResultService $finalResultService */
        $finalResultService = app(FinalResultService::class);
        /** @var ReportDataBuilder $reportBuilder */
        $reportBuilder = app(ReportDataBuilder::class);

        // =========================================================================
        // 1. CONFIGURACIÓN INICIAL: P1 y P2
        // Grupo A -> Tecnología (CS1)
        // Grupo B -> Artes (CS2)
        // =========================================================================

        // P1: Aplicar vía API (simulando frontend)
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

        // P2: Aplicar vía API (idempotente porque P1 ya propagó Tecnología y Artes a P2)
        $resP2A = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP2A->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);

        $resP2B = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP2B->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);

        // Calificaciones en P1
        $actP1Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignA_Tec->id,
            'period_id'      => $this->p1->id,
            'name'           => 'Taller 1 Tec P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-01',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Tec->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.0, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Tec->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 3.8, 'graded_by' => $this->teacherUserTec->id]);

        $actP1Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignB_Art->id,
            'period_id'      => $this->p1->id,
            'name'           => 'Dibujo 1 Art P1',
            'percentage'     => 100,
            'due_date'       => '2026-03-01',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Art->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 4.2, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1Art->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.5, 'graded_by' => $this->teacherUserArt->id]);

        // Cierre P1
        $closingService->close($this->p1->id, $this->adminA->id, 'Cierre P1');
        $this->assertEquals('CLOSED', $this->p1->fresh()->status);

        // Calificaciones en P2
        $this->p2->update(['status' => 'ACTIVE']);
        $actP2Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignA_Tec->id,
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
            'assignment_id'  => $this->assignB_Art->id,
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

        // Snapshot de evidencia histórica antes de P3
        $historicalRecordsBeforeP3 = EnrollmentSubject::whereIn('period_id', [$this->p1->id, $this->p2->id])->get();
        $this->assertCount(8, $historicalRecordsBeforeP3); // 2 est x 2 periodos x 2 grupos = 8

        // =========================================================================
        // 2. APLICAR ROTACIÓN P3 (INTERCAMBIO)
        // Grupo A -> Artes (CS2)
        // Grupo B -> Tecnología (CS1)
        // =========================================================================
        $this->p3->update(['status' => 'ACTIVE']);

        $resP3A = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP3A->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // PRUEBA DE IDEMPOTENCIA: Re-ejecutar Grupo A -> P3 -> Artes
        $resIdempotent = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resIdempotent->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);
        $this->assertEquals(0, $resIdempotent->json('assigned_count'));

        $resP3B = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP3B->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // Verificación de integridad tras P3:
        // Los 8 registros de P1 y P2 deben seguir existiendo intactos
        $historicalP1P2Count = EnrollmentSubject::whereIn('period_id', [$this->p1->id, $this->p2->id])->count();
        $this->assertEquals(8, $historicalP1P2Count);

        // Calificaciones en P3
        $actP3Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignA_Art->id,
            'period_id'      => $this->p3->id,
            'name'           => 'Escultura P3',
            'percentage'     => 100,
            'due_date'       => '2026-08-10',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Art->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.5, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Art->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 4.3, 'graded_by' => $this->teacherUserArt->id]);

        $actP3Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignB_Tec->id,
            'period_id'      => $this->p3->id,
            'name'           => 'Robótica P3',
            'percentage'     => 100,
            'due_date'       => '2026-08-10',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Tec->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 3.9, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP3Tec->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.1, 'graded_by' => $this->teacherUserTec->id]);

        // Cierre P3
        $closingService->close($this->p3->id, $this->adminA->id, 'Cierre P3');
        $this->assertEquals('CLOSED', $this->p3->fresh()->status);

        // =========================================================================
        // 3. APLICAR ROTACIÓN P4 (CONTINUACIÓN SEGUNDO SEMESTRE)
        // Grupo A -> Artes (CS2)
        // Grupo B -> Tecnología (CS1)
        // =========================================================================
        $this->p4->update(['status' => 'ACTIVE']);

        $resP4A = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p4->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        $resP4A->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);

        $resP4B = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupB->id}/rotate", [
            'period_id'         => $this->p4->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resP4B->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 0]);

        // Calificaciones en P4
        $actP4Art = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignA_Art->id,
            'period_id'      => $this->p4->id,
            'name'           => 'Mural Art P4',
            'percentage'     => 100,
            'due_date'       => '2026-10-20',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Art->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.8, 'graded_by' => $this->teacherUserArt->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Art->id, 'enrollment_id' => $this->enrollmentA2->id, 'value' => 4.6, 'graded_by' => $this->teacherUserArt->id]);

        $actP4Tec = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignB_Tec->id,
            'period_id'      => $this->p4->id,
            'name'           => 'Programación Tec P4',
            'percentage'     => 100,
            'due_date'       => '2026-10-20',
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Tec->id, 'enrollment_id' => $this->enrollmentB1->id, 'value' => 4.1, 'graded_by' => $this->teacherUserTec->id]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP4Tec->id, 'enrollment_id' => $this->enrollmentB2->id, 'value' => 4.3, 'graded_by' => $this->teacherUserTec->id]);

        // Cierre P4
        $closingService->close($this->p4->id, $this->adminA->id, 'Cierre P4');
        $this->assertEquals('CLOSED', $this->p4->fresh()->status);

        // =========================================================================
        // 4. VERIFICACIÓN DE HISTORIAL FINAL Y NO DUPLICADOS
        // =========================================================================
        // Total esperado: 4 estudiantes x 4 períodos = 16 registros activos
        $totalActiveRecords = EnrollmentSubject::where('type', 'ROTATION')->where('is_active', true)->count();
        $this->assertEquals(16, $totalActiveRecords);

        // Verificación de cero duplicados para (enrollment_id, course_subject_id, period_id)
        $duplicates = EnrollmentSubject::select('enrollment_id', 'course_subject_id', 'period_id', DB::raw('count(*) as count'))
            ->groupBy('enrollment_id', 'course_subject_id', 'period_id')
            ->having('count', '>', 1)
            ->get();
        $this->assertTrue($duplicates->isEmpty(), 'No deben existir duplicados en EnrollmentSubject');

        // Verificación estudiante A1 (Grupo A):
        // P1 -> Tec, P2 -> Tec, P3 -> Art, P4 -> Art (activos)
        $a1TecPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csTec->id)
            ->where('is_active', true)
            ->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p1->id, $this->p2->id], $a1TecPeriods);

        $a1ArtPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csArt->id)
            ->where('is_active', true)
            ->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p3->id, $this->p4->id], $a1ArtPeriods);

        // Verificación estudiante B1 (Grupo B):
        // P1 -> Art, P2 -> Art, P3 -> Tec, P4 -> Tec (activos)
        $b1ArtPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentB1->id)
            ->where('course_subject_id', $this->csArt->id)
            ->where('is_active', true)
            ->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p1->id, $this->p2->id], $b1ArtPeriods);

        $b1TecPeriods = EnrollmentSubject::where('enrollment_id', $this->enrollmentB1->id)
            ->where('course_subject_id', $this->csTec->id)
            ->where('is_active', true)
            ->pluck('period_id')->sort()->values()->toArray();
        $this->assertEquals([$this->p3->id, $this->p4->id], $b1TecPeriods);

        // =========================================================================
        // 5. RESULTADOS DE PERÍODO (PeriodResult)
        // =========================================================================
        // Verificar que en P1, Student A1 tiene PeriodResult en Tec pero NO en Art
        $prA1P1Tec = PeriodResult::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csTec->id)
            ->where('period_id', $this->p1->id)
            ->first();
        $this->assertNotNull($prA1P1Tec);
        $this->assertEquals(4.0, (float) $prA1P1Tec->subject_average);

        $prA1P1Art = PeriodResult::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csArt->id)
            ->where('period_id', $this->p1->id)
            ->first();
        $this->assertNull($prA1P1Art, 'Estudiante A1 no debe tener PeriodResult en Artes para P1');

        // Verificar que en P3, Student A1 tiene PeriodResult en Art pero NO en Tec
        $prA1P3Art = PeriodResult::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csArt->id)
            ->where('period_id', $this->p3->id)
            ->first();
        $this->assertNotNull($prA1P3Art);
        $this->assertEquals(4.5, (float) $prA1P3Art->subject_average);

        $prA1P3Tec = PeriodResult::where('enrollment_id', $this->enrollmentA1->id)
            ->where('course_subject_id', $this->csTec->id)
            ->where('period_id', $this->p3->id)
            ->first();
        $this->assertNull($prA1P3Tec, 'Estudiante A1 no debe tener PeriodResult en Tecnología para P3');

        // =========================================================================
        // 7. RESULTADOS FINALES ANUALES (FinalSubjectResult / FinalResult)
        // =========================================================================
        // Carlos (A1) - Tec (P1=4.0, P2=4.2 -> promedio = 4.10)
        $finalA1Tec = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentA1->id, $this->csTec->id);
        $this->assertNotNull($finalA1Tec);
        $this->assertEquals(4.1, (float) $finalA1Tec->final_average);
        $this->assertEquals('APPROVED', $finalA1Tec->approval_status);

        // Carlos (A1) - Art (P3=4.5, P4=4.8 -> promedio = 4.65 -> redondeo a 4.7 con 1 decimal)
        $finalA1Art = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentA1->id, $this->csArt->id);
        $this->assertNotNull($finalA1Art);
        $this->assertEquals(4.7, (float) $finalA1Art->final_average);
        $this->assertEquals('APPROVED', $finalA1Art->approval_status);

        // Beatriz (B1) - Art (P1=4.2, P2=4.4 -> promedio = 4.30)
        $finalB1Art = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentB1->id, $this->csArt->id);
        $this->assertNotNull($finalB1Art);
        $this->assertEquals(4.3, (float) $finalB1Art->final_average);
        $this->assertEquals('APPROVED', $finalB1Art->approval_status);

        // Beatriz (B1) - Tec (P3=3.9, P4=4.1 -> promedio = 4.00)
        $finalB1Tec = $finalSubjectService->calculateForStudentAndSubject($this->enrollmentB1->id, $this->csTec->id);
        $this->assertNotNull($finalB1Tec);
        $this->assertEquals(4.0, (float) $finalB1Tec->final_average);
        $this->assertEquals('APPROVED', $finalB1Tec->approval_status);

        // FinalResult general para Carlos (A1)
        $finalA1General = $finalResultService->calculateForStudent($this->enrollmentA1->id);
        $this->assertTrue($finalA1General->is_promoted);
        $this->assertEquals('APPROVED', $finalA1General->final_status);
        $this->assertEquals(4.4, (float) $finalA1General->final_average); // (4.1 + 4.7)/2 = 4.4

        // =========================================================================
        // 8. BOLETÍN ACUMULATIVO (ReportDataBuilder)
        // =========================================================================
        // Boletín P4 para Estudiante A1 (Carlos):
        $reportA1 = $reportBuilder->buildReportData($this->enrollmentA1, $this->p4, ReportType::PERIOD);
        $a1SubjectRows = collect($reportA1->subjects);

        $rowTecA1 = $a1SubjectRows->firstWhere('subjectName', 'Tecnología');
        $rowArtA1 = $a1SubjectRows->firstWhere('subjectName', 'Artes');

        $this->assertNotNull($rowTecA1);
        $this->assertNotNull($rowArtA1);

        // Tecnología en Carlos: notas en P1 y P2, NO en P3 ni P4
        $this->assertEquals(4.0, $rowTecA1->scores[$this->p1->id]);
        $this->assertEquals(4.2, $rowTecA1->scores[$this->p2->id]);
        $this->assertArrayNotHasKey($this->p3->id, $rowTecA1->scores);
        $this->assertArrayNotHasKey($this->p4->id, $rowTecA1->scores);

        // Artes en Carlos: notas en P3 y P4, NO en P1 ni P2
        $this->assertArrayNotHasKey($this->p1->id, $rowArtA1->scores);
        $this->assertArrayNotHasKey($this->p2->id, $rowArtA1->scores);
        $this->assertEquals(4.5, $rowArtA1->scores[$this->p3->id]);
        $this->assertEquals(4.8, $rowArtA1->scores[$this->p4->id]);

        // =========================================================================
        // 9. RECHAZO DE PERÍODO CERRADO (Seguridad de Negocio)
        // =========================================================================
        // Intentar aplicar rotación a P1 (actualmente CLOSED)
        $resClosed = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $resClosed->assertStatus(422);
        $resClosed->assertJsonValidationErrors(['period_id']);
        $this->assertStringContainsString('cerrado', $resClosed->json('errors.period_id.0'));

        // =========================================================================
        // 10. MULTITENANCY ISOLATION
        // =========================================================================
        // Administrador de Institución B intenta rotar grupo de Institución A
        $resCrossTenant = $this->actingAs($this->adminB)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ]);
        // Debe ser rechazado con 404 (o 403) por RotationGroupPolicy
        $this->assertContains($resCrossTenant->status(), [403, 404]);
    }
}
