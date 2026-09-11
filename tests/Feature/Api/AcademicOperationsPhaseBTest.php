<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\ReportObservation;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicOperationsPhaseBTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA1;
    private Teacher $teacherA1;
    private User $teacherUserA2;
    private Teacher $teacherA2;
    private User $teacherUserB;
    private Teacher $teacherB;
    private User $studentUserA;
    private Student $studentA;
    private AcademicYear $yearA;
    private AcademicYear $yearB;
    private Period $periodA;
    private Course $courseA;
    private Section $sectionA;
    private CourseSubject $csA;
    private AcademicAssignment $assignmentA;
    private Enrollment $enrollmentA;
    private GradingSystem $gradingSystemA;
    private GradingSystem $gradingSystemB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // 1. Instituciones A y B
        $this->instA = Institution::create([
            'name'       => 'Colegio Alpha',
            'identifier' => 'COL-ALPHA',
            'is_active'  => true,
        ]);

        $this->instB = Institution::create([
            'name'       => 'Colegio Beta',
            'identifier' => 'COL-BETA',
            'is_active'  => true,
        ]);

        // 2. Roles
        $adminRole   = Role::where('name', 'ADMINISTRADOR')->first();
        $teacherRole = Role::where('name', 'DOCENTE')->first();
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();

        // 3. Usuarios Admin
        $this->adminA = User::create([
            'institution_id' => $this->instA->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Alpha',
            'email'          => 'admin@alpha.edu',
            'username'       => 'admin.alpha',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->adminA->roles()->attach($adminRole);

        $this->adminB = User::create([
            'institution_id' => $this->instB->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Beta',
            'email'          => 'admin@beta.edu',
            'username'       => 'admin.beta',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->adminB->roles()->attach($adminRole);

        // 4. Docentes
        $this->teacherUserA1 = User::create([
            'institution_id' => $this->instA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Alpha 1',
            'email'          => 'teacher1@alpha.edu',
            'username'       => 'teacher.alpha1',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserA1->roles()->attach($teacherRole);
        $this->teacherA1 = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA1->id,
            'document'       => 'DOC-A1',
            'is_active'      => true,
        ]);

        $this->teacherUserA2 = User::create([
            'institution_id' => $this->instA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Alpha 2',
            'email'          => 'teacher2@alpha.edu',
            'username'       => 'teacher.alpha2',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserA2->roles()->attach($teacherRole);
        $this->teacherA2 = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA2->id,
            'document'       => 'DOC-A2',
            'is_active'      => true,
        ]);

        $this->teacherUserB = User::create([
            'institution_id' => $this->instB->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Beta',
            'email'          => 'teacher@beta.edu',
            'username'       => 'teacher.beta',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserB->roles()->attach($teacherRole);
        $this->teacherB = Teacher::create([
            'institution_id' => $this->instB->id,
            'user_id'        => $this->teacherUserB->id,
            'document'       => 'DOC-B1',
            'is_active'      => true,
        ]);

        // 5. Grading Systems
        $this->gradingSystemA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Sistema Calificación A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->gradingSystemB = GradingSystem::create([
            'institution_id' => $this->instB->id,
            'name'           => 'Sistema Calificación B',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        // 6. Años académicos
        $this->yearA = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->yearB = AcademicYear::create([
            'institution_id'    => $this->instB->id,
            'grading_system_id' => $this->gradingSystemB->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        // 7. Período
        $this->periodA = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 8. Curso, Sección, Materia
        $this->courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Décimo',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 10,
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'course_id'        => $this->courseA->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $areaA = Area::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subjectA = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id'        => $areaA->id,
            'name'           => 'Álgebra',
            'code'           => 'ALG10',
            'is_active'      => true,
        ]);

        $this->csA = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $subjectA->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // 9. Asignación académica
        $this->assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'course_subject_id' => $this->csA->id,
            'teacher_id'        => $this->teacherA1->id,
            'is_active'         => true,
        ]);

        // 10. Estudiante y Matrícula
        $this->studentUserA = User::create([
            'institution_id' => $this->instA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Alpha',
            'email'          => 'student@alpha.edu',
            'username'       => 'student.alpha',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUserA->roles()->attach($studentRole);
        $this->studentA = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->studentUserA->id,
            'document'       => 'DOC-STD-A1',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $this->studentA->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'list_number'      => 1,
            'is_active'        => true,
        ]);
    }

    // =========================================================================
    // H-04 — Integridad de autoría de ReportObservation
    // =========================================================================

    /**
     * 1. Docente no puede atribuir observación a otro teacher_id
     */
    public function test_docente_no_puede_atribuir_observacion_a_otro_teacher_id(): void
    {
        $response = $this->actingAs($this->teacherUserA1)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA2->id, // Intento de spoofing hacia otro docente
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación académica de prueba',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('teacher_id');
    }

    /**
     * 2. Docente registra observación con su teacher_id real
     */
    public function test_docente_registra_observacion_con_su_teacher_id_real(): void
    {
        $response = $this->actingAs($this->teacherUserA1)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id, // Su teacher_id real
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación válida registrada por docente',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'teacher_id'    => $this->teacherA1->id,
            'observation'   => 'Observación válida registrada por docente',
        ]);
    }

    /**
     * 3. Administrador puede seleccionar teacher válido de su tenant
     */
    public function test_admin_puede_seleccionar_teacher_valido_de_su_tenant(): void
    {
        $response = $this->actingAs($this->adminA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA2->id, // Docente válido del mismo tenant
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación registrada por admin asignada a teacherA2',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'teacher_id'    => $this->teacherA2->id,
            'observation'   => 'Observación registrada por admin asignada a teacherA2',
        ]);
    }

    /**
     * 4. Administrador no puede usar teacher de otro tenant
     */
    public function test_admin_no_puede_usar_teacher_de_otro_tenant(): void
    {
        $response = $this->actingAs($this->adminA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherB->id, // Docente de Institución B
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación cross-tenant maliciosa',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('teacher_id');
    }

    /**
     * 5. Update no permite cambiar teacher_id
     */
    public function test_update_no_permite_cambiar_teacher_id(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id,
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación inicial',
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/report-observations/{$obs->id}", [
            'teacher_id'  => $this->teacherA2->id,
            'observation' => 'Observación modificada intentando cambiar docente',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('teacher_id');
        $this->assertEquals($this->teacherA1->id, $obs->fresh()->teacher_id);
    }

    /**
     * 6. Update no permite cambiar enrollment_id
     */
    public function test_update_no_permite_cambiar_enrollment_id(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id,
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación inicial',
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/report-observations/{$obs->id}", [
            'enrollment_id' => 99999,
            'observation'   => 'Observación modificada intentando cambiar matrícula',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('enrollment_id');
        $this->assertEquals($this->enrollmentA->id, $obs->fresh()->enrollment_id);
    }

    /**
     * 7. Update no permite cambiar period_id
     */
    public function test_update_no_permite_cambiar_period_id(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id,
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación inicial',
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/report-observations/{$obs->id}", [
            'period_id'   => 99999,
            'observation' => 'Observación modificada intentando cambiar período',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period_id');
        $this->assertEquals($this->periodA->id, $obs->fresh()->period_id);
    }

    /**
     * 7b. Observación con CourseSubject de otra institución es rechazada con 422 (Docente y Admin)
     */
    public function test_observacion_con_course_subject_de_otra_institucion_es_rechazada(): void
    {
        $courseB = Course::create([
            'institution_id' => $this->instB->id,
            'name'           => 'Décimo B',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 10,
            'is_active'      => true,
        ]);
        $areaB = Area::create(['institution_id' => $this->instB->id, 'name' => 'Ciencias B', 'is_active' => true]);
        $subjectB = Subject::create(['institution_id' => $this->instB->id, 'area_id' => $areaB->id, 'name' => 'Física B', 'code' => 'FIS10B', 'is_active' => true]);
        $csB = CourseSubject::create([
            'institution_id' => $this->instB->id,
            'course_id'      => $courseB->id,
            'subject_id'     => $subjectB->id,
            'weekly_hours'   => 3,
            'annual_hours'   => 120,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Docente intenta asociar materia de Institución B
        $responseDocente = $this->actingAs($this->teacherUserA1)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'course_subject_id' => $csB->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación con materia de otro colegio',
        ]);
        $responseDocente->assertStatus(422);
        $responseDocente->assertJsonValidationErrors('course_subject_id');

        // Admin intenta asociar materia de Institución B
        $responseAdmin = $this->actingAs($this->adminA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id,
            'course_subject_id' => $csB->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación con materia de otro colegio por admin',
        ]);
        $responseAdmin->assertStatus(422);
        $responseAdmin->assertJsonValidationErrors('course_subject_id');
    }

    /**
     * 7c. Observación con CourseSubject de otro curso del mismo tenant es rechazada con 422 (Docente y Admin)
     */
    public function test_observacion_con_course_subject_de_otro_curso_del_mismo_tenant_es_rechazada(): void
    {
        $courseAOther = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Onceavo',
            'level'          => 'MEDIA',
            'academic_stage' => 'ACADEMIC',
            'order'          => 11,
            'is_active'      => true,
        ]);
        $csAOther = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $courseAOther->id,
            'subject_id'     => $this->csA->subject_id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Docente intenta asociar materia de grado 11 a estudiante de grado 10
        $responseDocente = $this->actingAs($this->teacherUserA1)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'course_subject_id' => $csAOther->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación con materia de otro curso',
        ]);
        $responseDocente->assertStatus(422);
        $responseDocente->assertJsonValidationErrors('course_subject_id');

        // Admin intenta lo mismo
        $responseAdmin = $this->actingAs($this->adminA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA->id,
            'teacher_id'        => $this->teacherA1->id,
            'course_subject_id' => $csAOther->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación con materia de otro curso por admin',
        ]);
        $responseAdmin->assertStatus(422);
        $responseAdmin->assertJsonValidationErrors('course_subject_id');
    }

    /**
     * 7d. Observación sin course_subject_id es permitida cuando el tipo es GENERAL o DISCIPLINARY
     */
    public function test_observacion_sin_course_subject_es_permitida_para_tipos_no_academicos(): void
    {
        // Docente registra observación GENERAL sin materia
        $responseGeneral = $this->actingAs($this->teacherUserA1)->postJson('/api/report-observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $this->periodA->id,
            'type'          => 'GENERAL',
            'observation'   => 'Observación general válida sin materia',
        ]);
        $responseGeneral->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación general válida sin materia',
        ]);

        // Admin registra observación DISCIPLINARY sin materia
        $responseDisc = $this->actingAs($this->adminA)->postJson('/api/report-observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $this->periodA->id,
            'teacher_id'    => $this->teacherA1->id,
            'type'          => 'DISCIPLINARY',
            'observation'   => 'Observación disciplinaria válida sin materia',
        ]);
        $responseDisc->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => null,
            'type'              => 'DISCIPLINARY',
            'observation'       => 'Observación disciplinaria válida sin materia',
        ]);
    }

    // =========================================================================
    // H-05 — Actividades con calificaciones
    // =========================================================================

    /**
     * 8. Actividad sin notas puede desactivarse
     */
    public function test_actividad_sin_notas_puede_desactivarse(): void
    {
        $activity = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->periodA->id,
            'name'             => 'Taller 1',
            'type'             => 'TALLER',
            'percentage'       => 20.0,
            'max_score'        => 5.0,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->teacherUserA1)->putJson("/api/activities/{$activity->id}", [
            'is_active' => false,
        ]);

        $response->assertStatus(200);
        $this->assertFalse($activity->fresh()->is_active);
    }

    /**
     * 9. Actividad con notas no puede desactivarse mediante update
     */
    public function test_actividad_con_notas_no_puede_desactivarse_mediante_update(): void
    {
        $activity = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->periodA->id,
            'name'             => 'Evaluación 1',
            'type'             => 'EXAM',
            'percentage'       => 30.0,
            'max_score'        => 5.0,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        Grade::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'activity_id'    => $activity->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUserA1->id,
        ]);

        $response = $this->actingAs($this->teacherUserA1)->putJson("/api/activities/{$activity->id}", [
            'is_active' => false,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('is_active');
        $this->assertTrue($activity->fresh()->is_active);
    }

    /**
     * 10. Actividad con notas conserva sus notas y estado coherente al editar campos seguros
     */
    public function test_actividad_con_notas_conserva_sus_notas_y_estado_coherente(): void
    {
        $activity = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->periodA->id,
            'name'             => 'Parcial Escrito',
            'type'             => 'EXAM',
            'percentage'       => 40.0,
            'max_score'        => 5.0,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        $grade = Grade::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'activity_id'    => $activity->id,
            'value'          => 4.2,
            'graded_by'      => $this->teacherUserA1->id,
        ]);

        // Edición segura de nombre y fecha
        $response = $this->actingAs($this->teacherUserA1)->putJson("/api/activities/{$activity->id}", [
            'name'     => 'Parcial Escrito Actualizado',
            'due_date' => '2026-03-20',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Parcial Escrito Actualizado', $activity->fresh()->name);
        $this->assertTrue($activity->fresh()->is_active);
        $this->assertEquals(4.2, (float) $grade->fresh()->value);
    }

    // =========================================================================
    // H-06 — Eliminación de AcademicYear
    // =========================================================================

    /**
     * 11. Año INACTIVE sin dependencias puede eliminarse
     */
    public function test_ano_inactive_sin_dependencias_puede_eliminarse(): void
    {
        $emptyYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2028,
            'status'            => 'INACTIVE',
            'start_date'        => '2028-01-15',
            'end_date'          => '2028-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$emptyYear->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('academic_years', ['id' => $emptyYear->id]);
    }

    /**
     * 12. Año con períodos/dependencias no puede eliminarse
     */
    public function test_ano_con_periodos_o_dependencias_no_puede_eliminarse(): void
    {
        // Crear un año INACTIVE pero con un período asignado
        $yearWithPeriod = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2029,
            'status'            => 'INACTIVE',
            'start_date'        => '2029-01-15',
            'end_date'          => '2029-11-30',
            'is_active'         => false,
        ]);

        Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $yearWithPeriod->id,
            'name'             => 'P1 Futuro',
            'number'           => 1,
            'percentage'       => 100.0,
            'start_date'       => '2029-01-15',
            'end_date'         => '2029-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$yearWithPeriod->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertDatabaseHas('academic_years', ['id' => $yearWithPeriod->id]);
    }

    /**
     * 13. Año ACTIVE no puede eliminarse
     */
    public function test_ano_active_no_puede_eliminarse(): void
    {
        $response = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$this->yearA->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertDatabaseHas('academic_years', ['id' => $this->yearA->id]);
    }

    /**
     * 14. Año CLOSED no puede eliminarse
     */
    public function test_ano_closed_no_puede_eliminarse(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2025,
            'status'            => 'CLOSED',
            'start_date'        => '2025-01-15',
            'end_date'          => '2025-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$closedYear->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertDatabaseHas('academic_years', ['id' => $closedYear->id]);
    }

    /**
     * 15. Un intento inseguro de DELETE no produce 500
     */
    public function test_intento_inseguro_de_delete_no_produce_500(): void
    {
        // Intento de borrar el año activo con períodos, secciones y matrículas
        $response = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$this->yearA->id}");

        $response->assertStatus(422);
        $this->assertNotEquals(500, $response->getStatusCode());
    }

    // =========================================================================
    // H-07 — AcademicYear CLOSED
    // =========================================================================

    /**
     * 16. Año CLOSED no puede modificarse
     */
    public function test_ano_closed_no_puede_modificarse(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$closedYear->id}", [
            'year' => 2024,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
    }

    /**
     * 17. Intentar cambiar fechas en año cerrado falla
     */
    public function test_intentar_cambiar_fechas_en_ano_cerrado_falla(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$closedYear->id}", [
            'start_date' => '2024-02-01',
            'end_date'   => '2024-12-15',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertEquals('2024-01-15', $closedYear->fresh()->start_date->format('Y-m-d'));
    }

    /**
     * 18. Intentar cambiar grading_system_id en año cerrado falla
     */
    public function test_intentar_cambiar_grading_system_id_en_ano_cerrado_falla(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        $anotherGradingSystem = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Otro Sistema Alpha',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 10.0,
            'passing_score'  => 6.0,
            'is_active'      => true,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$closedYear->id}", [
            'grading_system_id' => $anotherGradingSystem->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertEquals($this->gradingSystemA->id, $closedYear->fresh()->grading_system_id);
    }

    /**
     * 19. Intentar cambiar status en año cerrado falla
     */
    public function test_intentar_cambiar_status_en_ano_cerrado_falla(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$closedYear->id}", [
            'status' => 'ACTIVE',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('academic_year');
        $this->assertEquals('CLOSED', $closedYear->fresh()->status);
    }

    /**
     * 20. Un año ACTIVE/INACTIVE mantiene el comportamiento válido existente
     */
    public function test_ano_active_o_inactive_mantiene_comportamiento_valido(): void
    {
        $inactiveYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2030,
            'status'            => 'INACTIVE',
            'start_date'        => '2030-01-15',
            'end_date'          => '2030-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$inactiveYear->id}", [
            'start_date' => '2030-02-01',
            'end_date'   => '2030-12-10',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('2030-02-01', $inactiveYear->fresh()->start_date->format('Y-m-d'));
        $this->assertEquals('2030-12-10', $inactiveYear->fresh()->end_date->format('Y-m-d'));
    }

    // =========================================================================
    // Multi-tenant isolation tests
    // =========================================================================

    /**
     * 21. Cross-tenant: Admin A no puede modificar ni borrar AcademicYear de Institución B
     */
    public function test_cross_tenant_academic_year_isolation(): void
    {
        // Intento de modificar año de B por Admin de A
        $responseUpdate = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$this->yearB->id}", [
            'start_date' => '2026-03-01',
        ]);
        $responseUpdate->assertStatus(404);

        // Intento de eliminar año de B por Admin de A
        $responseDelete = $this->actingAs($this->adminA)->deleteJson("/api/academic-years/{$this->yearB->id}");
        $responseDelete->assertStatus(404);
    }
}
