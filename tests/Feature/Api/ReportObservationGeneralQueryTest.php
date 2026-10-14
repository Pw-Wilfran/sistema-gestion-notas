<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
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

/**
 * H-BOL-OBS-GEN-18: Pruebas aisladas para consulta y gestión segura de observaciones generales.
 */
class ReportObservationGeneralQueryTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institutionA;
    protected Institution $institutionB;
    protected GradingSystem $gradingSystemA;
    protected AcademicYear $academicYearA;
    protected Period $periodA1;
    protected Period $periodA2;
    protected Period $periodAClosed;
    protected Course $courseA;
    protected Section $sectionA;

    protected User $teacherUserDirectorA;
    protected Teacher $teacherDirectorA;

    protected User $teacherUserNoDirectorA;
    protected Teacher $teacherNoDirectorA;

    protected User $adminUserA;
    protected User $teacherUserB;
    protected Teacher $teacherB;

    protected Student $studentA1;
    protected Enrollment $enrollmentA1;
    protected Student $studentA2;
    protected Enrollment $enrollmentA2;

    protected CourseSubject $courseSubjectA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $teacherRole = Role::where('name', 'DOCENTE')->first();
        $adminRole   = Role::where('name', 'ADMINISTRADOR')->first();
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();

        // 1. Instituciones A y B
        $this->institutionA = Institution::create([
            'name'       => 'Institución Educativa Canoas',
            'city'       => 'Santander de Quilichao',
            'department' => 'Cauca',
            'nit'        => '900123456-1',
            'is_active'  => true,
        ]);

        $this->institutionB = Institution::create([
            'name'       => 'Institución Educativa San José',
            'city'       => 'Cali',
            'department' => 'Valle',
            'nit'        => '900654321-2',
            'is_active'  => true,
        ]);

        // 2. Sistema de calificación y año lectivo
        $this->gradingSystemA = GradingSystem::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Escala General A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->academicYearA = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->periodA1 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Primer Periodo',
            'number'           => 1,
            'percentage'       => 50.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->periodA2 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Segundo Periodo',
            'number'           => 2,
            'percentage'       => 50.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->periodAClosed = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Tercer Periodo (Cerrado)',
            'number'           => 3,
            'percentage'       => 50.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 3. Usuarios y Docentes
        $this->teacherUserDirectorA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Director',
            'last_name'      => 'Seccion 9-1',
            'email'          => 'dir91@canoas.edu.co',
            'username'       => 'dir91',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserDirectorA->roles()->attach($teacherRole->id);
        $this->teacherDirectorA = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserDirectorA->id,
            'document'       => 'DOC-DIR-91',
            'is_active'      => true,
        ]);

        $this->teacherUserNoDirectorA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'No Director',
            'email'          => 'nodir@canoas.edu.co',
            'username'       => 'nodir',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserNoDirectorA->roles()->attach($teacherRole->id);
        $this->teacherNoDirectorA = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserNoDirectorA->id,
            'document'       => 'DOC-NO-DIR',
            'is_active'      => true,
        ]);

        $this->adminUserA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Institucional',
            'email'          => 'admin@canoas.edu.co',
            'username'       => 'admin_canoas',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->adminUserA->roles()->attach($adminRole->id);

        $this->teacherUserB = User::create([
            'institution_id' => $this->institutionB->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Colegio B',
            'email'          => 'docente@colegiob.edu.co',
            'username'       => 'docente_b',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserB->roles()->attach($teacherRole->id);
        $this->teacherB = Teacher::create([
            'institution_id' => $this->institutionB->id,
            'user_id'        => $this->teacherUserB->id,
            'document'       => 'DOC-COLEGIO-B',
            'is_active'      => true,
        ]);

        // 4. Curso y Sección
        $this->courseA = Course::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'      => $this->institutionA->id,
            'course_id'           => $this->courseA->id,
            'academic_year_id'    => $this->academicYearA->id,
            'name'                => '9-1',
            'director_teacher_id' => $this->teacherDirectorA->id,
            'capacity'            => 30,
            'is_active'           => true,
        ]);

        // 5. Estudiantes y Matrículas
        $userStudent1 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Uno',
            'email'          => 'estudiante1@canoas.edu.co',
            'username'       => 'estudiante1',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $userStudent1->roles()->attach($studentRole->id);
        $this->studentA1 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $userStudent1->id,
            'document'       => 'STD-CANOAS-01',
            'is_active'      => true,
        ]);
        $this->enrollmentA1 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->studentA1->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $userStudent2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Dos',
            'email'          => 'estudiante2@canoas.edu.co',
            'username'       => 'estudiante2',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $userStudent2->roles()->attach($studentRole->id);
        $this->studentA2 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $userStudent2->id,
            'document'       => 'STD-CANOAS-02',
            'is_active'      => true,
        ]);
        $this->enrollmentA2 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->studentA2->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // 6. Asignatura para pruebas académicas
        $area = Area::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);
        $subject = Subject::create([
            'institution_id' => $this->institutionA->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT9',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);
        $this->courseSubjectA = CourseSubject::create([
            'institution_id' => $this->institutionA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // 7. Cierre de período
        PeriodClosing::create([
            'institution_id'     => $this->institutionA->id,
            'period_id'          => $this->periodAClosed->id,
            'closed_by'          => $this->adminUserA->id,
            'closed_at'          => now(),
            'grades_closed'      => true,
            'recoveries_enabled' => false,
            'observations'       => 'Periodo cerrado por administración',
            'total_students'     => 1,
            'passed_count'       => 1,
            'failed_count'       => 0,
        ]);
    }

    /**
     * 1. El director autorizado puede recuperar la observación de su sección (200 OK con texto o data null).
     */
    public function test_01_director_autorizado_puede_recuperar_observacion_de_su_seccion(): void
    {
        // Caso A: Sin observación previa registrada -> devuelve 200 con data: null
        $responseEmpty = $this->actingAs($this->teacherUserDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA1->id}");

        $responseEmpty->assertStatus(200);
        $this->assertNull($responseEmpty->json('data'));

        // Caso B: Con observación guardada previamente -> devuelve 200 con el texto
        ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Estudiante con excelente desempeño integral.',
        ]);

        $responseFilled = $this->actingAs($this->teacherUserDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA1->id}");

        $responseFilled->assertStatus(200);
        $this->assertEquals('Estudiante con excelente desempeño integral.', $responseFilled->json('data.observation'));
        $this->assertEquals($this->enrollmentA1->id, $responseFilled->json('data.enrollment_id'));
        $this->assertEquals($this->periodA1->id, $responseFilled->json('data.period_id'));
    }

    /**
     * 2. El director puede crearla y actualizarla desde los endpoints seguros.
     */
    public function test_02_director_puede_crear_y_actualizar_observacion_general(): void
    {
        // Creación
        $postResponse = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id' => $this->enrollmentA1->id,
                'period_id'     => $this->periodA1->id,
                'type'          => 'GENERAL',
                'observation'   => 'Primera versión de observación general.',
            ]);

        $postResponse->assertStatus(201);
        $obsId = $postResponse->json('id') ?? $postResponse->json('data.id');

        // Actualización directa vía PUT
        $putResponse = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obsId}", [
                'observation' => 'Observación actualizada con nuevo progreso.',
            ]);

        $putResponse->assertStatus(200);

        // Verificación de recuperación
        $getResponse = $this->actingAs($this->teacherUserDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA1->id}");

        $getResponse->assertStatus(200);
        $this->assertEquals('Observación actualizada con nuevo progreso.', $getResponse->json('data.observation'));
    }

    /**
     * 3. Un docente ajeno recibe una respuesta de autorización adecuada (403 Forbidden).
     */
    public function test_03_docente_ajeno_recibe_403_al_consultar_o_modificar(): void
    {
        ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación confidencial de la sección 9-1.',
        ]);

        // Docente no director consulta
        $getResponse = $this->actingAs($this->teacherUserNoDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA1->id}");

        $getResponse->assertStatus(403);

        // Docente no director intenta crear
        $postResponse = $this->actingAs($this->teacherUserNoDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id' => $this->enrollmentA1->id,
                'period_id'     => $this->periodA1->id,
                'type'          => 'GENERAL',
                'observation'   => 'Intento no autorizado de observación.',
            ]);

        $postResponse->assertStatus(403);
    }

    /**
     * 4. Se rechazan los cruces entre instituciones (404 Not Found).
     */
    public function test_04_cruce_entre_instituciones_devuelve_404(): void
    {
        $response = $this->actingAs($this->teacherUserB)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA1->id}");

        $response->assertStatus(404);
    }

    /**
     * 5. No se recupera una observación de otro estudiante o período.
     */
    public function test_05_no_recupera_observacion_de_otro_estudiante_o_periodo(): void
    {
        // Observación guardada solo para estudiante 1 en período 1
        ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Texto exclusivo de estudiante 1 en periodo 1.',
        ]);

        // Consultar estudiante 2 en período 1 -> debe ser null
        $responseStudent2 = $this->actingAs($this->teacherUserDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA2->id}/period/{$this->periodA1->id}");

        $responseStudent2->assertStatus(200);
        $this->assertNull($responseStudent2->json('data'));

        // Consultar estudiante 1 en período 2 -> debe ser null
        $responsePeriod2 = $this->actingAs($this->teacherUserDirectorA)
            ->getJson("/api/report-observations/student/{$this->enrollmentA1->id}/period/{$this->periodA2->id}");

        $responsePeriod2->assertStatus(200);
        $this->assertNull($responsePeriod2->json('data'));
    }

    /**
     * 6. El período cerrado continúa bloqueando modificaciones (422 Unprocessable Content).
     */
    public function test_06_periodo_cerrado_continua_bloqueando_modificaciones(): void
    {
        // En período cerrado
        $response = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id' => $this->enrollmentA1->id,
                'period_id'     => $this->periodAClosed->id,
                'type'          => 'GENERAL',
                'observation'   => 'Intento de guardar en período cerrado.',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }

    /**
     * 7. Las observaciones académicas siguen funcionando sin cambios.
     */
    public function test_07_observaciones_academicas_siguen_funcionando_sin_cambios(): void
    {
        $response = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA1->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => $this->courseSubjectA->id,
                'type'              => 'ACADEMIC',
                'observation'       => 'Observación académica por asignatura legítima.',
            ]);

        $response->assertStatus(201);
        $this->assertEquals('ACADEMIC', $response->json('type') ?? $response->json('data.type'));
        $this->assertNotNull($response->json('course_subject_id') ?? $response->json('data.course_subject_id'));
    }
}
