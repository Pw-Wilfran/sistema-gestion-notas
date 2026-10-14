<?php

namespace Tests\Feature\Api;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportCardService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * H-BOL-OBS-GEN-12: Reproducción automatizada del bloqueo de acceso a boletines
 * para un docente que es director de grupo de una sección pero no tiene asignaciones académicas en ella.
 */
class ReportCardDirectorAccessReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $instA;
    protected Institution $instB;

    protected User $adminUserA;
    protected User $directorUserA;
    protected User $assignedTeacherUserA;
    protected User $otherTeacherUserA;
    protected User $tenantBTeacherUser;

    protected Teacher $directorTeacherA;
    protected Teacher $assignedTeacherA;
    protected Teacher $otherTeacherA;
    protected Teacher $tenantBTeacher;

    protected User $studentUserA;
    protected Student $studentA;
    protected Enrollment $enrollmentA;

    protected AcademicYear $yearA;
    protected Period $periodA1;
    protected Course $courseA6;
    protected Section $sectionA;

    protected Subject $subjectMath;
    protected CourseSubject $courseSubjectMath;
    protected AcademicAssignment $mathAssignmentA;

    protected PeriodResult $periodResultA;
    protected Activity $activityA;
    protected Grade $gradeA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->firstOrFail();
        $roleTeacher = Role::where('name', 'DOCENTE')->firstOrFail();
        $roleStudent = Role::where('name', 'ESTUDIANTE')->firstOrFail();

        // 1. Institución A
        $this->instA = Institution::factory()->create([
            'name' => 'Colegio San Martin',
            'city' => 'Bogota',
        ]);

        $this->adminUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminUserA->roles()->attach($roleAdmin->id);

        // Docente 1: Director de la sección A, SIN asignaciones académicas en ella
        $this->directorUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->directorUserA->roles()->attach($roleTeacher->id);
        $this->directorTeacherA = Teacher::factory()->create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->directorUserA->id,
        ]);

        // Docente 2: Docente CON asignación académica en la sección A (Matemáticas)
        $this->assignedTeacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->assignedTeacherUserA->roles()->attach($roleTeacher->id);
        $this->assignedTeacherA = Teacher::factory()->create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->assignedTeacherUserA->id,
        ]);

        // Docente 3: Docente de Institución A, pero ajeno a la sección A (otra sección/grado)
        $this->otherTeacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->otherTeacherUserA->roles()->attach($roleTeacher->id);
        $this->otherTeacherA = Teacher::factory()->create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->otherTeacherUserA->id,
        ]);

        // Estudiante y Matrícula
        $this->studentUserA = User::factory()->create(['institution_id' => $this->instA->id, 'username' => 'est_1001']);
        $this->studentUserA->roles()->attach($roleStudent->id);
        $this->studentA = Student::factory()->create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->studentUserA->id,
        ]);

        // Sistema de Calificación y Escalas
        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name' => 'Escala Nacional',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);

        GradingScale::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Superior',
            'min_score' => 4.6,
            'max_score' => 5.0,
            'order' => 1,
            'is_passing' => true,
        ]);

        GradingScale::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Alto',
            'min_score' => 4.0,
            'max_score' => 4.5,
            'order' => 2,
            'is_passing' => true,
        ]);

        GradingScale::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Basico',
            'min_score' => 3.0,
            'max_score' => 3.9,
            'order' => 3,
            'is_passing' => true,
        ]);

        // Año Lectivo y Período
        $this->yearA = AcademicYear::factory()->create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => 2026,
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $this->periodA1 = Period::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'number' => 1,
            'name' => 'Periodo 1',
            'percentage' => 25.0,
            'start_date' => '2026-02-01',
            'end_date' => '2026-04-15',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        // Curso y Sección con Director asignado
        $this->courseA6 = Course::factory()->create([
            'institution_id' => $this->instA->id,
            'level' => 6,
            'name' => 'Grado Sexto',
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        $this->sectionA = Section::factory()->create([
            'institution_id' => $this->instA->id,
            'course_id' => $this->courseA6->id,
            'academic_year_id' => $this->yearA->id,
            'name' => '601',
            'director_teacher_id' => $this->directorTeacherA->id, // Director de grupo asignado
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA->id,
            'section_id' => $this->sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-20',
            'is_active' => true,
        ]);

        // Asignatura y Asignación académica asignada a Docente 2 (Math)
        $this->subjectMath = Subject::factory()->create([
            'institution_id' => $this->instA->id,
            'name' => 'Matematicas',
        ]);

        $this->courseSubjectMath = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id' => $this->courseA6->id,
            'subject_id' => $this->subjectMath->id,
            'is_active' => true,
        ]);

        $this->mathAssignmentA = AcademicAssignment::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id' => $this->sectionA->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'teacher_id' => $this->assignedTeacherA->id, // Asignado a Teacher 2, NO al director
            'is_active' => true,
        ]);

        // Prerrequisito académico: PeriodResult para evitar HTTP 422 de prerrequisitos
        $this->periodResultA = PeriodResult::create([
            'institution_id' => $this->instA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'period_id' => $this->periodA1->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'subject_average' => 4.2,
            'accumulated_average' => 4.2,
        ]);

        // Actividad y Calificación para verificar aislamiento de permisos académicos
        $this->activityA = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id' => $this->mathAssignmentA->id,
            'period_id' => $this->periodA1->id,
            'name' => 'Evaluacion Diagnostica',
            'percentage' => 100,
            'due_date' => '2026-03-10',
            'is_active' => true,
        ]);

        $this->gradeA = Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id' => $this->activityA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'graded_by' => $this->assignedTeacherUserA->id,
            'value' => 4.0,
        ]);

        // 2. Institución B (Aislamiento Multi-Tenant)
        $this->instB = Institution::factory()->create([
            'name' => 'Colegio Campestre Beta',
            'city' => 'Cali',
        ]);

        $this->tenantBTeacherUser = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->tenantBTeacherUser->roles()->attach($roleTeacher->id);
        $this->tenantBTeacher = Teacher::factory()->create([
            'institution_id' => $this->instB->id,
            'user_id' => $this->tenantBTeacherUser->id,
        ]);
    }

    /**
     * Caso 1 (Corregido): El director de sección sin asignación académica
     * puede previsualizar exitosamente el boletín de período de su estudiante (HTTP 200 con PDF inline).
     */
    public function test_director_without_assignment_can_preview_report_card(): void
    {
        $this->actingAs($this->directorUserA);

        $response = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}",
            ['preview' => true]
        );

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="preview.pdf"', (string) $response->headers->get('Content-Disposition'));
        $this->assertNotEmpty($response->getContent());
    }

    /**
     * Caso 2 (Corregido): El director de sección sin asignación académica
     * puede generar exitosamente el boletín individual (HTTP 200 con estructura de recurso).
     */
    public function test_director_without_assignment_can_generate_student_period_report(): void
    {
        $this->actingAs($this->directorUserA);

        $response = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}"
        );

        $response->assertOk();
        $response->assertJsonPath('message', 'Boletín de periodo generado correctamente.');
        $response->assertJsonPath('data.enrollment_id', $this->enrollmentA->id);
        $response->assertJsonPath('data.period_id', $this->periodA1->id);
        $this->assertDatabaseHas('report_cards', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $this->periodA1->id,
            'status'        => 'GENERATED',
        ]);
    }

    /**
     * Caso 3 (Corregido): El director de sección sin asignación académica
     * puede generar exitosamente boletines para toda su sección (HTTP 200 con conteo de boletines generados).
     */
    public function test_director_without_assignment_can_generate_section_period_reports(): void
    {
        $this->actingAs($this->directorUserA);

        $response = $this->postJson(
            "/api/report-cards/section/{$this->sectionA->id}/period/{$this->periodA1->id}"
        );

        $response->assertOk();
        $response->assertJsonPath('count', 1);
        $this->assertStringContainsString('boletines de periodo generados para la sección', (string) $response->json('message'));
    }

    /**
     * Caso 4 (Corregido): El director de sección sin asignación académica
     * puede descargar exitosamente el archivo PDF del boletín previamente generado por el Admin (HTTP 200).
     */
    public function test_director_without_assignment_can_download_report_card(): void
    {
        // Administrador genera legítimamente el boletín en BD y en storage
        $service = app(ReportCardService::class);
        $reportCard = $service->generateForStudent(
            $this->enrollmentA->id,
            $this->periodA1->id,
            ReportType::PERIOD,
            false,
            $this->adminUserA
        );

        $this->actingAs($this->directorUserA);

        $response = $this->getJson("/api/report-cards/{$reportCard->id}/download");

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * Caso 5 (Corregido): El director de sección sin asignación académica
     * visualiza a los estudiantes de su sección dirigida en el catálogo de boletines (GET /api/report-cards).
     */
    public function test_director_without_assignment_can_view_section_students_in_catalog(): void
    {
        $this->actingAs($this->directorUserA);

        $response = $this->getJson(
            "/api/report-cards?report_type=PERIOD&period_id={$this->periodA1->id}&section_id={$this->sectionA->id}"
        );

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($this->enrollmentA->id, $response->json('data.0.enrollment_id'));
        $this->assertEquals($this->studentA->id, $response->json('data.0.student.id'));
    }

    /**
     * Caso 6 (Comportamiento legítimo previo): El docente con asignación académica en la sección
     * conserva su acceso autorizado completo (previsualización, generación y listado).
     */
    public function test_assigned_teacher_preserves_authorized_access_to_report_cards(): void
    {
        $this->actingAs($this->assignedTeacherUserA);

        // Previsualización permitida
        $previewRes = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}",
            ['preview' => true]
        );
        $previewRes->assertOk();
        $this->assertEquals('application/pdf', $previewRes->headers->get('Content-Type'));

        // Listado en catálogo incluye a los estudiantes de su sección asignada
        $indexRes = $this->getJson(
            "/api/report-cards?report_type=PERIOD&period_id={$this->periodA1->id}&section_id={$this->sectionA->id}"
        );
        $indexRes->assertOk();
        $this->assertCount(1, $indexRes->json('data'));
        $this->assertEquals($this->enrollmentA->id, $indexRes->json('data.0.enrollment_id'));
    }

    /**
     * Caso 7 (Seguridad negativa): Un docente que NO tiene asignaciones NI es director
     * permanece estrictamente bloqueado con HTTP 403.
     */
    public function test_unassigned_non_director_teacher_remains_strictly_forbidden(): void
    {
        $this->actingAs($this->otherTeacherUserA);

        $response = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}",
            ['preview' => true]
        );

        $response->assertForbidden();
    }

    /**
     * Caso 8 (Aislamiento Multi-Tenant): Un docente de otra institución
     * recibe HTTP 404 Not Found (denyAsNotFound), nunca 403 ni 200.
     */
    public function test_cross_tenant_teacher_access_returns_not_found(): void
    {
        $this->actingAs($this->tenantBTeacherUser);

        // Intento de previsualización sobre matrícula de Institución A
        $response = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}",
            ['preview' => true]
        );

        $response->assertNotFound();

        // Intento de generación de sección de Institución A
        $responseSec = $this->postJson(
            "/api/report-cards/section/{$this->sectionA->id}/period/{$this->periodA1->id}"
        );

        $responseSec->assertNotFound();
    }

    /**
     * Caso 9 (Aislamiento de permisos académicos): Ser director de grupo NO concede
     * privilegios indebidos para modificar calificaciones de materias ajenas.
     */
    public function test_director_does_not_acquire_grade_modification_permissions_for_assigned_subjects(): void
    {
        $this->actingAs($this->directorUserA);

        $response = $this->putJson("/api/grades/{$this->gradeA->id}", [
            'value' => 4.9,
        ]);

        $response->assertForbidden();

        // La calificación en BD permanece inalterada
        $this->assertDatabaseHas('grades', [
            'id' => $this->gradeA->id,
            'value' => 4.0,
        ]);
    }
}
