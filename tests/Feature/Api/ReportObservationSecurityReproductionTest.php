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
 * H-BOL-OBS-GEN-07: Pruebas automatizadas de seguridad, integridad y regresión para observaciones generales.
 *
 * Cubre los 14 escenarios obligatorios de autorización, integridad de naturaleza de observación,
 * aislamiento entre instituciones y protección de campos inmutables.
 */
class ReportObservationSecurityReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institutionA;
    protected Institution $institutionB;
    protected GradingSystem $gradingSystemA;
    protected AcademicYear $academicYearA;
    protected Period $periodA1;
    protected Period $periodAClosed;
    protected Course $courseA;
    protected Section $sectionA;
    protected Section $sectionB;

    protected User $teacherUserDirectorA;
    protected Teacher $teacherDirectorA;

    protected User $teacherUserDirectorA2;
    protected Teacher $teacherDirectorA2;

    protected User $teacherUserDirectorB;
    protected Teacher $teacherDirectorB;

    protected User $teacherUserNoDirectorA;
    protected Teacher $teacherNoDirectorA;

    protected User $adminUserA;
    protected User $teacherUserB;
    protected Teacher $teacherB;

    protected Student $studentA;
    protected Enrollment $enrollmentA;

    protected Area $areaA;
    protected Subject $subjectMathA;
    protected CourseSubject $courseSubjectMathA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $adminRole   = Role::where('name', 'ADMINISTRADOR')->first();
        $teacherRole = Role::where('name', 'DOCENTE')->first();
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

        $this->periodAClosed = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Segundo Periodo (Cerrado)',
            'number'           => 2,
            'percentage'       => 50.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 3. Usuarios y Docentes
        // Director de Sección 9-1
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

        // Nuevo director posterior para 9-1 (para probar herencia de permisos)
        $this->teacherUserDirectorA2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Nuevo Director',
            'last_name'      => 'Reemplazo 9-1',
            'email'          => 'dir91_nuevo@canoas.edu.co',
            'username'       => 'dir91_nuevo',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserDirectorA2->roles()->attach($teacherRole->id);
        $this->teacherDirectorA2 = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserDirectorA2->id,
            'document'       => 'DOC-DIR-91-NUEVO',
            'is_active'      => true,
        ]);

        // Director de Sección 9-2
        $this->teacherUserDirectorB = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Director',
            'last_name'      => 'Seccion 9-2',
            'email'          => 'dir92@canoas.edu.co',
            'username'       => 'dir92',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->teacherUserDirectorB->roles()->attach($teacherRole->id);
        $this->teacherDirectorB = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserDirectorB->id,
            'document'       => 'DOC-DIR-92',
            'is_active'      => true,
        ]);

        // Docente sin dirección de grupo en Institución A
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

        // Administrador en Institución A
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

        // Docente en Institución B (Cross-tenant)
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

        // 4. Curso y Secciones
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

        $this->sectionB = Section::create([
            'institution_id'      => $this->institutionA->id,
            'course_id'           => $this->courseA->id,
            'academic_year_id'    => $this->academicYearA->id,
            'name'                => '9-2',
            'director_teacher_id' => $this->teacherDirectorB->id,
            'capacity'            => 30,
            'is_active'           => true,
        ]);

        // 5. Estudiante y Matrícula en Sección 9-1
        $studentUserA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Canoas 1',
            'email'          => 'estudiante1@canoas.edu.co',
            'username'       => 'estudiante1',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $studentUserA->roles()->attach($studentRole->id);

        $this->studentA = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $studentUserA->id,
            'document'       => 'STD-CANOAS-01',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->studentA->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // 6. Asignatura y CourseSubject para pruebas académicas
        $this->areaA = Area::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $this->subjectMathA = Subject::create([
            'institution_id' => $this->institutionA->id,
            'area_id'        => $this->areaA->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT9',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->courseSubjectMathA = CourseSubject::create([
            'institution_id' => $this->institutionA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $this->subjectMathA->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // 7. Cierre del período 2
        PeriodClosing::create([
            'institution_id'          => $this->institutionA->id,
            'period_id'               => $this->periodAClosed->id,
            'closed_by'               => $this->adminUserA->id,
            'closed_at'               => now(),
            'grades_closed'           => true,
            'recoveries_enabled'      => false,
            'observations'            => 'Periodo cerrado por administración',
            'total_students'          => 1,
            'total_results_generated' => 1,
        ]);
    }

    /**
     * 1. Docente no director: no puede crear observación general (403 Forbidden).
     */
    public function test_01_docente_no_director_no_puede_crear_observacion_general(): void
    {
        $response = $this->actingAs($this->teacherUserNoDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento de creación por docente no director.',
            ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'observation'   => 'Intento de creación por docente no director.',
        ]);
    }

    /**
     * 2. Director de otra sección: no puede crear observación general para matrícula ajena (403 Forbidden).
     */
    public function test_02_director_de_otra_seccion_no_puede_crear_observacion_general_en_seccion_ajena(): void
    {
        $response = $this->actingAs($this->teacherUserDirectorB)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento por director de 9-2 en matrícula de 9-1.',
            ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'observation'   => 'Intento por director de 9-2 en matrícula de 9-1.',
        ]);
    }

    /**
     * 3. Director legítimo: puede crear observación general (201 Created).
     */
    public function test_03_director_legitimo_puede_crear_observacion_general(): void
    {
        $response = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Observación general válida registrada por el director legítimo.',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación general válida registrada por el director legítimo.',
        ]);
    }

    /**
     * 4. Nuevo director: puede actualizar observación general previa de su sección (200 OK).
     */
    public function test_04_nuevo_director_puede_actualizar_observacion_general_previa_de_su_seccion(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Texto inicial por director saliente.',
        ]);

        // Se reasigna la sección al nuevo director
        $this->sectionA->update(['director_teacher_id' => $this->teacherDirectorA2->id]);

        $response = $this->actingAs($this->teacherUserDirectorA2)
            ->putJson("/api/report-observations/{$obs->id}", [
                'observation' => 'Texto actualizado legítimamente por el nuevo director de grupo.',
            ]);

        $response->assertStatus(200);
        $this->assertEquals(
            'Texto actualizado legítimamente por el nuevo director de grupo.',
            $obs->fresh()->observation
        );
    }

    /**
     * 5. Nuevo director: puede eliminar observación general previa de su sección (200 OK).
     */
    public function test_05_nuevo_director_puede_eliminar_observacion_general_previa_de_su_seccion(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación a eliminar por nuevo director.',
        ]);

        $this->sectionA->update(['director_teacher_id' => $this->teacherDirectorA2->id]);

        $response = $this->actingAs($this->teacherUserDirectorA2)
            ->deleteJson("/api/report-observations/{$obs->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('report_observations', ['id' => $obs->id]);
    }

    /**
     * 6. Docente ajeno: no puede actualizar observación general (403 Forbidden).
     */
    public function test_06_docente_ajeno_no_puede_actualizar_observacion_general(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Texto original protegido.',
        ]);

        $response = $this->actingAs($this->teacherUserNoDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'observation' => 'Intento de edición por docente no director.',
            ]);

        $response->assertStatus(403);
        $this->assertEquals('Texto original protegido.', $obs->fresh()->observation);
    }

    /**
     * 7. Docente ajeno: no puede eliminar observación general (403 Forbidden).
     */
    public function test_07_docente_ajeno_no_puede_eliminar_observacion_general(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Texto original a proteger de eliminación.',
        ]);

        $response = $this->actingAs($this->teacherUserNoDirectorA)
            ->deleteJson("/api/report-observations/{$obs->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('report_observations', ['id' => $obs->id]);
    }

    /**
     * 8. Administrador: conserva el acceso autorizado dentro de su institución (201 / 200 / 200).
     */
    public function test_08_administrador_conserva_acceso_autorizado_dentro_de_su_institucion(): void
    {
        // Crear
        $createResponse = $this->actingAs($this->adminUserA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'teacher_id'        => $this->teacherDirectorA->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Observación general creada por admin.',
            ]);

        $createResponse->assertStatus(201);
        $obsId = $createResponse->json('id') ?? $createResponse->json('data.id');

        // Actualizar
        $updateResponse = $this->actingAs($this->adminUserA)
            ->putJson("/api/report-observations/{$obsId}", [
                'observation' => 'Observación general actualizada por admin.',
            ]);

        $updateResponse->assertStatus(200);

        // Eliminar
        $deleteResponse = $this->actingAs($this->adminUserA)
            ->deleteJson("/api/report-observations/{$obsId}");

        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('report_observations', ['id' => $obsId]);
    }

    /**
     * 9. Cruce entre instituciones: rechazo controlado sin HTTP 500 (422 en store y 403 en show).
     */
    public function test_09_cruce_entre_instituciones_rechaza_creacion_y_acceso_sin_error_500(): void
    {
        // 1. Docente de Institución B intenta crear en matrícula de Institución A
        $teacherCrossResponse = $this->actingAs($this->teacherUserB)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento cross-tenant por docente de Colegio B.',
            ]);

        // Rechazo controlado 422: matrícula no pertenece a la institución
        $teacherCrossResponse->assertStatus(422);
        $teacherCrossResponse->assertJsonValidationErrors('enrollment_id');
        $this->assertNotEquals(500, $teacherCrossResponse->status(), 'No debe producirse HTTP 500 en cruce de instituciones.');

        // 2. Admin A intenta atribuir a docente de Colegio B
        $adminCrossResponse = $this->actingAs($this->adminUserA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'teacher_id'        => $this->teacherB->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento de asignar docente de otra institución.',
            ]);

        $adminCrossResponse->assertStatus(422);
        $adminCrossResponse->assertJsonValidationErrors('teacher_id');

        // 3. Consulta de observación ajena
        $obsA = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación legítima de Canoas.',
        ]);

        $showResponse = $this->actingAs($this->teacherUserB)
            ->getJson("/api/report-observations/{$obsA->id}");

        $showResponse->assertStatus(403);
    }

    /**
     * 10. Observación académica: no puede convertirse en general (422 Unprocessable Entity).
     */
    public function test_10_observacion_academica_no_puede_convertirse_en_general(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => $this->courseSubjectMathA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación académica original de matemáticas.',
        ]);

        // Intento 1: enviar course_subject_id como null
        $response1 = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento de convertir materia en general.',
            ]);

        $response1->assertStatus(422);
        $response1->assertJsonValidationErrors('course_subject_id');

        // Intento 2: omitir course_subject_id pero enviar type GENERAL
        $response2 = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'type'        => 'GENERAL',
                'observation' => 'Intento de cambiar tipo a general.',
            ]);

        $response2->assertStatus(422);
        $response2->assertJsonValidationErrors('type');

        // Comprobación de persistencia: conserva materia y tipo original
        $freshObs = $obs->fresh();
        $this->assertEquals($this->courseSubjectMathA->id, $freshObs->course_subject_id);
        $this->assertEquals('ACADEMIC', $freshObs->type);
        $this->assertEquals('Observación académica original de matemáticas.', $freshObs->observation);
    }

    /**
     * 11. Observación general: no puede convertirse en académica mediante campos no autorizados (422).
     */
    public function test_11_observacion_general_no_puede_convertirse_en_academica(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación general original.',
        ]);

        // Intento 1: enviar course_subject_id en la actualización
        $response1 = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'course_subject_id' => $this->courseSubjectMathA->id,
                'observation'       => 'Intento de asociar materia a general.',
            ]);

        $response1->assertStatus(422);
        $response1->assertJsonValidationErrors('course_subject_id');

        // Intento 2: cambiar tipo a ACADEMIC
        $response2 = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'type'        => 'ACADEMIC',
                'observation' => 'Intento de cambiar tipo a academico.',
            ]);

        $response2->assertStatus(422);
        $response2->assertJsonValidationErrors('type');

        $freshObs = $obs->fresh();
        $this->assertNull($freshObs->course_subject_id);
        $this->assertEquals('GENERAL', $freshObs->type);
    }

    /**
     * 12. Observaciones académicas válidas: sus actualizaciones legítimas siguen funcionando (200 OK).
     */
    public function test_12_observaciones_academicas_validas_conservan_actualizaciones_legitimas(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => $this->courseSubjectMathA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Texto inicial de materia matemáticas.',
        ]);

        $response = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'observation' => 'Texto actualizado legítimamente por el docente de matemáticas.',
            ]);

        $response->assertStatus(200);
        $freshObs = $obs->fresh();
        $this->assertEquals('Texto actualizado legítimamente por el docente de matemáticas.', $freshObs->observation);
        $this->assertEquals($this->courseSubjectMathA->id, $freshObs->course_subject_id);
        $this->assertEquals('ACADEMIC', $freshObs->type);
    }

    /**
     * 13. Período cerrado: se mantiene el rechazo de las operaciones correspondientes (422).
     */
    public function test_13_periodo_cerrado_rechaza_creacion_actualizacion_y_eliminacion(): void
    {
        // Crear en período cerrado
        $createResponse = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodAClosed->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Intento de creación en periodo cerrado.',
            ]);

        $createResponse->assertStatus(422);
        $createResponse->assertJsonValidationErrors('period');

        // Observación preexistente en período cerrado
        $obsClosed = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodAClosed->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación guardada antes de cerrar el periodo.',
        ]);

        // Actualizar en período cerrado
        $updateResponse = $this->actingAs($this->teacherUserDirectorA)
            ->putJson("/api/report-observations/{$obsClosed->id}", [
                'observation' => 'Intento de modificar en periodo cerrado.',
            ]);

        $updateResponse->assertStatus(422);
        $updateResponse->assertJsonValidationErrors('period');

        // Eliminar en período cerrado
        $deleteResponse = $this->actingAs($this->teacherUserDirectorA)
            ->deleteJson("/api/report-observations/{$obsClosed->id}");

        $deleteResponse->assertStatus(422);
        $deleteResponse->assertJsonValidationErrors('period');
        $this->assertDatabaseHas('report_observations', ['id' => $obsClosed->id]);
    }

    /**
     * 14. Campos inmutables teacher_id, enrollment_id y period_id continúan protegidos (422).
     */
    public function test_14_campos_inmutables_continuan_protegidos(): void
    {
        $obs = ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Observación para prueba de inmutabilidad.',
        ]);

        // Intento de modificar teacher_id
        $respTeacher = $this->actingAs($this->adminUserA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'teacher_id'  => $this->teacherDirectorB->id,
                'observation' => 'Intento de cambio de docente.',
            ]);
        $respTeacher->assertStatus(422);
        $respTeacher->assertJsonValidationErrors('teacher_id');

        // Intento de modificar enrollment_id
        $respEnrollment = $this->actingAs($this->adminUserA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'enrollment_id' => 99999,
                'observation'   => 'Intento de cambio de matrícula.',
            ]);
        $respEnrollment->assertStatus(422);
        $respEnrollment->assertJsonValidationErrors('enrollment_id');

        // Intento de modificar period_id
        $respPeriod = $this->actingAs($this->adminUserA)
            ->putJson("/api/report-observations/{$obs->id}", [
                'period_id'   => 99999,
                'observation' => 'Intento de cambio de período.',
            ]);
        $respPeriod->assertStatus(422);
        $respPeriod->assertJsonValidationErrors('period_id');

        // Comprobación de que ninguno cambió en BD
        $fresh = $obs->fresh();
        $this->assertEquals($this->teacherDirectorA->id, $fresh->teacher_id);
        $this->assertEquals($this->enrollmentA->id, $fresh->enrollment_id);
        $this->assertEquals($this->periodA1->id, $fresh->period_id);
    }

    /**
     * 15. Guardado idempotente: reutiliza el registro de la misma matrícula y período sin duplicar (Paso 3.1, 3.2, 3.3).
     */
    public function test_15_guardado_idempotente_reutiliza_registro_sin_duplicar_en_bd(): void
    {
        // 1. Primer guardado: crea la observación general
        $resp1 = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Texto inicial de la observación general.',
            ]);

        $resp1->assertStatus(201);
        $obsId1 = $resp1->json('data.id') ?? $resp1->json('id');

        $this->assertEquals(
            1,
            ReportObservation::where('enrollment_id', $this->enrollmentA->id)
                ->where('period_id', $this->periodA1->id)
                ->whereNull('course_subject_id')
                ->count(),
            'Debe existir exactamente 1 registro tras el primer guardado.'
        );

        // 2. Segundo guardado (mismo estudiante y período con POST): debe reutilizar y actualizar texto
        $resp2 = $this->actingAs($this->teacherUserDirectorA)
            ->postJson('/api/report-observations', [
                'enrollment_id'     => $this->enrollmentA->id,
                'period_id'         => $this->periodA1->id,
                'course_subject_id' => null,
                'type'              => 'GENERAL',
                'observation'       => 'Texto actualizado en el segundo guardado idempotente.',
            ]);

        $resp2->assertStatus(201);
        $obsId2 = $resp2->json('data.id') ?? $resp2->json('id');

        // El ID debe ser el mismo (reutilizado)
        $this->assertEquals($obsId1, $obsId2, 'El guardado idempotente debe reutilizar el mismo registro.');

        // Debe seguir habiendo exactamente 1 registro en BD (sin duplicados)
        $this->assertEquals(
            1,
            ReportObservation::where('enrollment_id', $this->enrollmentA->id)
                ->where('period_id', $this->periodA1->id)
                ->whereNull('course_subject_id')
                ->count(),
            'No deben generarse registros duplicados al volver a guardar.'
        );

        // El texto en BD debe reflejar la actualización
        $this->assertDatabaseHas('report_observations', [
            'id'          => $obsId1,
            'observation' => 'Texto actualizado en el segundo guardado idempotente.',
        ]);
    }

    /**
     * 16. Observaciones generales independientes para distintos estudiantes o períodos (Paso 3.4).
     */
    public function test_16_observaciones_generales_independientes_para_distintos_estudiantes_o_periodos(): void
    {
        // Crear segundo estudiante en la misma sección 9-1
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        $studentUser2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Segundo',
            'last_name'      => 'Estudiante',
            'email'          => 'std2@canoas.edu.co',
            'username'       => 'std2',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $studentUser2->roles()->attach($studentRole->id);

        $student2 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $studentUser2->id,
            'document'       => 'STD-02',
            'is_active'      => true,
        ]);

        $enrollment2 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // Crear tercer período activo
        $period3 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Tercer Periodo',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-07-01',
            'end_date'         => '2026-09-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 1. Estudiante 1, Período 1
        $r1 = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Obs Estudiante 1 Periodo 1.',
        ]);
        $r1->assertStatus(201);

        // 2. Estudiante 2, Período 1
        $r2 = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $enrollment2->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Obs Estudiante 2 Periodo 1.',
        ]);
        $r2->assertStatus(201);

        // 3. Estudiante 1, Período 3
        $r3 = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $period3->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Obs Estudiante 1 Periodo 3.',
        ]);
        $r3->assertStatus(201);

        // Deben existir exactamente 3 observaciones distintas
        $this->assertEquals(3, ReportObservation::whereNull('course_subject_id')->count());
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $this->periodA1->id,
            'observation'   => 'Obs Estudiante 1 Periodo 1.',
        ]);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $enrollment2->id,
            'period_id'     => $this->periodA1->id,
            'observation'   => 'Obs Estudiante 2 Periodo 1.',
        ]);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $period3->id,
            'observation'   => 'Obs Estudiante 1 Periodo 3.',
        ]);
    }

    /**
     * 17. Rechazar texto de más de 350 caracteres en general, pero permitir en académica (Paso 3.5, 3.8).
     */
    public function test_17_limite_de_350_caracteres_aplica_solo_a_observacion_general(): void
    {
        $texto351 = str_repeat('A', 351);
        $texto350 = str_repeat('B', 350);
        $textoLargoAcademico = str_repeat('C', 500);

        // 1. Observación general con 351 caracteres: RECHAZADA (422)
        $rExcess = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => $texto351,
        ]);
        $rExcess->assertStatus(422);
        $rExcess->assertJsonValidationErrors('observation');

        // 2. Observación general con exactamente 350 caracteres: ACEPTADA (201)
        $rExact = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => $texto350,
        ]);
        $rExact->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'observation'       => $texto350,
        ]);

        // 3. Observación académica con 500 caracteres: ACEPTADA (201)
        $rAcademic = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => $this->courseSubjectMathA->id,
            'type'              => 'ACADEMIC',
            'observation'       => $textoLargoAcademico,
        ]);
        $rAcademic->assertStatus(201);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => $this->courseSubjectMathA->id,
            'observation'       => $textoLargoAcademico,
        ]);
    }

    /**
     * 18. Administrador y Director legítimo pueden actualizar idempotentemente (Paso 3.6).
     */
    public function test_18_administrador_y_director_pueden_actualizar_idempotentemente(): void
    {
        // Director crea observación inicial
        $rDir = $this->actingAs($this->teacherUserDirectorA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Creada por director de grupo.',
        ]);
        $rDir->assertStatus(201);

        // Administrador vuelve a guardar por POST para el mismo estudiante y período
        $rAdmin = $this->actingAs($this->adminUserA)->postJson('/api/report-observations', [
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->periodA1->id,
            'teacher_id'        => $this->teacherDirectorA->id,
            'course_subject_id' => null,
            'type'              => 'GENERAL',
            'observation'       => 'Actualizada por administrador institucional.',
        ]);
        $rAdmin->assertStatus(201);

        // Verifica que no hay duplicados y el texto fue actualizado
        $this->assertEquals(
            1,
            ReportObservation::where('enrollment_id', $this->enrollmentA->id)
                ->where('period_id', $this->periodA1->id)
                ->whereNull('course_subject_id')
                ->count()
        );
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id' => $this->enrollmentA->id,
            'period_id'     => $this->periodA1->id,
            'observation'   => 'Actualizada por administrador institucional.',
        ]);
    }
}
