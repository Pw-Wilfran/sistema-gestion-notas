<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\GradingSystem;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Period;
use App\Models\ReportObservation;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicOperationsSecurityAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA;
    private Teacher $teacherA;
    private User $studentUserA;
    private Student $studentA;
    private User $guardianUserA;
    private Guardian $guardianA;
    private AcademicYear $yearA;
    private AcademicYear $yearB;
    private Period $periodA1;
    private Period $periodA2;
    private Period $periodB1;
    private Course $courseA;
    private Section $sectionA;
    private CourseSubject $csA;
    private AcademicAssignment $normalAssignment;
    private Enrollment $enrollmentA1;
    private Enrollment $enrollmentA2;
    private Enrollment $enrollmentB1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin    = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher  = Role::where('name', 'DOCENTE')->first();
        $roleStudent  = Role::where('name', 'ESTUDIANTE')->first();
        $roleGuardian = Role::where('name', 'ACUDIENTE')->first();

        // 1. Instituciones
        $this->instA = Institution::factory()->create(['name' => 'Colegio A', 'is_active' => true]);
        $this->instB = Institution::factory()->create(['name' => 'Colegio B', 'is_active' => true]);

        // 2. Usuarios de diferentes roles para Inst A
        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->teacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA->roles()->attach($roleTeacher->id);
        $this->teacherA = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA->id,
            'document'       => 'DOC-TEA-A',
            'specialty'      => 'Matemáticas',
            'is_active'      => true,
        ]);

        $this->studentUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->studentUserA->roles()->attach($roleStudent->id);
        $this->studentA = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->studentUserA->id,
            'document'       => 'DOC-STD-A',
            'is_active'      => true,
        ]);

        $this->guardianUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->guardianUserA->roles()->attach($roleGuardian->id);
        $this->guardianA = Guardian::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->guardianUserA->id,
            'document'       => 'DOC-GUA-A',
            'phone'          => '3001234567',
            'is_active'      => true,
        ]);

        // 3. Admin B para pruebas cross-tenant
        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        // 4. Grading System y Años Académicos
        $gradingSystemA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Escala A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->yearA = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $gradingSystemA->id,
            'year'              => '2026',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->periodA1 = Period::create([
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

        $this->periodA2 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-16',
            'end_date'         => '2026-06-30',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        // Inst B
        $gradingSystemB = GradingSystem::create([
            'institution_id' => $this->instB->id,
            'name'           => 'Escala B',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->yearB = AcademicYear::create([
            'institution_id'    => $this->instB->id,
            'grading_system_id' => $gradingSystemB->id,
            'year'              => '2026',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->periodB1 = Period::create([
            'institution_id'   => $this->instB->id,
            'academic_year_id' => $this->yearB->id,
            'name'             => 'Periodo B1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 5. Cursos, secciones y asignaciones
        $this->courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Grado 10',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 10,
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->courseA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => '10A',
            'is_active'        => true,
        ]);

        $areaA = Area::create(['institution_id' => $this->instA->id, 'name' => 'Matemáticas', 'is_active' => true]);
        $subjectA = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $areaA->id, 'name' => 'Álgebra', 'code' => 'ALG10', 'is_active' => true]);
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

        $this->normalAssignment = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'is_active'         => true,
        ]);

        // 6. Matrículas en Inst A
        $this->enrollmentA1 = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $this->studentA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->sectionA->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $userStudentA2 = User::factory()->create(['institution_id' => $this->instA->id]);
        $studentA2 = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $userStudentA2->id,
            'document'       => 'DOC-STD-A2',
            'is_active'      => true,
        ]);
        $this->enrollmentA2 = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $studentA2->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->sectionA->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 7. Matrícula en Inst B
        $userStudentB1 = User::factory()->create(['institution_id' => $this->instB->id]);
        $studentB1 = Student::create([
            'institution_id' => $this->instB->id,
            'user_id'        => $userStudentB1->id,
            'document'       => 'DOC-STD-B1',
            'is_active'      => true,
        ]);
        $courseB = Course::create(['institution_id' => $this->instB->id, 'name' => '10B', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $sectionB = Section::create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $this->yearB->id, 'name' => '10-B1', 'is_active' => true]);
        $this->enrollmentB1 = Enrollment::create([
            'institution_id'   => $this->instB->id,
            'student_id'       => $studentB1->id,
            'academic_year_id' => $this->yearB->id,
            'section_id'       => $sectionB->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
    }

    // =========================================================================
    // H-01: ObservationService + RotationGroup
    // =========================================================================

    /**
     * 1. Observación normal válida
     */
    public function test_h01_normal_observation_bulk_store_succeeds(): void
    {
        $this->actingAs($this->teacherUserA, 'sanctum');

        $response = $this->postJson("/api/assignments/{$this->normalAssignment->id}/observations/bulk", [
            'period_id'    => $this->periodA1->id,
            'observations' => [
                [
                    'enrollment_id' => $this->enrollmentA1->id,
                    'type'          => 'ACADEMIC',
                    'observation'   => 'Excelente desempeño en álgebra.',
                ],
                [
                    'enrollment_id' => $this->enrollmentA2->id,
                    'type'          => 'ACADEMIC',
                    'observation'   => 'Debe mejorar en factorización.',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => $this->csA->id,
            'observation'       => 'Excelente desempeño en álgebra.',
        ]);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA2->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => $this->csA->id,
            'observation'       => 'Debe mejorar en factorización.',
        ]);
    }

    /**
     * 2. Observación de rotación válida
     */
    public function test_h01_rotation_group_observation_bulk_store_succeeds_for_rotation_students(): void
    {
        // Crear grupo de rotación y vincular solo a enrollmentA1
        $rotGroup = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Grupo Rotativo Alfa',
            'is_active'      => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        $rotAssignment = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        $this->actingAs($this->teacherUserA, 'sanctum');

        // Guardar observación para el estudiante que SI pertenece a la rotación
        $response = $this->postJson("/api/assignments/{$rotAssignment->id}/observations/bulk", [
            'period_id'    => $this->periodA1->id,
            'observations' => [
                [
                    'enrollment_id' => $this->enrollmentA1->id,
                    'type'          => 'ACADEMIC',
                    'observation'   => 'Observación válida para rotación.',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('report_observations', [
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->periodA1->id,
            'course_subject_id' => $this->csA->id,
            'observation'       => 'Observación válida para rotación.',
        ]);
    }

    /**
     * 3. Estudiante no elegible rechazado (ej. estudiante de la sección pero que NO está en la rotación)
     */
    public function test_h01_student_not_in_rotation_group_is_rejected_with_422(): void
    {
        $rotGroup = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Grupo Rotativo Exclusivo',
            'is_active'      => true,
        ]);

        // Solo enrollmentA1 pertenece a la rotación
        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        $rotAssignment = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        $this->actingAs($this->teacherUserA, 'sanctum');

        // Intentar registrar observación para enrollmentA2 (está en la sección, pero NO en el grupo de rotación)
        $response = $this->postJson("/api/assignments/{$rotAssignment->id}/observations/bulk", [
            'period_id'    => $this->periodA1->id,
            'observations' => [
                [
                    'enrollment_id' => $this->enrollmentA2->id,
                    'type'          => 'ACADEMIC',
                    'observation'   => 'Intento inválido.',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('enrollments');
        $this->assertDatabaseMissing('report_observations', [
            'enrollment_id' => $this->enrollmentA2->id,
            'observation'   => 'Intento inválido.',
        ]);
    }

    /**
     * 4. Cross-tenant rechazado en observaciones
     */
    public function test_h01_cross_tenant_observation_rejected(): void
    {
        $this->actingAs($this->teacherUserA, 'sanctum');

        // Enviar estudiante de Institution B en asignación de Institution A
        $response = $this->postJson("/api/assignments/{$this->normalAssignment->id}/observations/bulk", [
            'period_id'    => $this->periodA1->id,
            'observations' => [
                [
                    'enrollment_id' => $this->enrollmentB1->id,
                    'type'          => 'ACADEMIC',
                    'observation'   => 'Cross-tenant attempt.',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('enrollments');
    }

    // =========================================================================
    // H-02: Mutaciones de Period y AcademicEvent
    // =========================================================================

    /**
     * 5. Administrador puede actualizar período
     */
    public function test_h02_admin_can_update_period(): void
    {
        $this->actingAs($this->adminA, 'sanctum');

        $response = $this->putJson("/api/periods/{$this->periodA2->id}", [
            'name'       => 'Periodo 2 Modificado',
            'percentage' => 30.0,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Periodo 2 Modificado', $this->periodA2->fresh()->name);
    }

    /**
     * 6. Administrador puede eliminar período permitido (INACTIVE sin actividades)
     */
    public function test_h02_admin_can_delete_allowed_period(): void
    {
        $this->actingAs($this->adminA, 'sanctum');

        $response = $this->deleteJson("/api/periods/{$this->periodA2->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('periods', ['id' => $this->periodA2->id]);
    }

    /**
     * 7. Docente recibe 403 al mutar períodos
     */
    public function test_h02_teacher_receives_403_on_period_mutations(): void
    {
        $this->actingAs($this->teacherUserA, 'sanctum');

        $putResp = $this->putJson("/api/periods/{$this->periodA2->id}", [
            'name' => 'Intento Docente',
        ]);
        $putResp->assertStatus(403);

        $delResp = $this->deleteJson("/api/periods/{$this->periodA2->id}");
        $delResp->assertStatus(403);
    }

    /**
     * 8. Estudiante recibe 403 al mutar períodos
     */
    public function test_h02_student_receives_403_on_period_mutations(): void
    {
        $this->actingAs($this->studentUserA, 'sanctum');

        $putResp = $this->putJson("/api/periods/{$this->periodA2->id}", [
            'name' => 'Intento Estudiante',
        ]);
        $putResp->assertStatus(403);

        $delResp = $this->deleteJson("/api/periods/{$this->periodA2->id}");
        $delResp->assertStatus(403);
    }

    /**
     * 9. Acudiente recibe 403 al mutar períodos
     */
    public function test_h02_guardian_receives_403_on_period_mutations(): void
    {
        $this->actingAs($this->guardianUserA, 'sanctum');

        $putResp = $this->putJson("/api/periods/{$this->periodA2->id}", [
            'name' => 'Intento Acudiente',
        ]);
        $putResp->assertStatus(403);

        $delResp = $this->deleteJson("/api/periods/{$this->periodA2->id}");
        $delResp->assertStatus(403);
    }

    /**
     * 10. Mismo comportamiento para AcademicEvent
     */
    public function test_h02_academic_event_mutations_restricted_to_admin(): void
    {
        $event = AcademicEvent::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'created_by'       => $this->adminA->id,
            'title'            => 'Día de la Ciencia',
            'start_date'       => now()->addDays(5)->toDateString(),
            'end_date'         => now()->addDays(5)->toDateString(),
            'type'             => 'GENERAL',
            'is_active'        => true,
        ]);

        // Docente -> 403
        $this->actingAs($this->teacherUserA, 'sanctum');
        $this->putJson("/api/events/{$event->id}", ['title' => 'Docente Event'])->assertStatus(403);
        $this->deleteJson("/api/events/{$event->id}")->assertStatus(403);

        // Estudiante -> 403
        $this->actingAs($this->studentUserA, 'sanctum');
        $this->putJson("/api/events/{$event->id}", ['title' => 'Estudiante Event'])->assertStatus(403);
        $this->deleteJson("/api/events/{$event->id}")->assertStatus(403);

        // Acudiente -> 403
        $this->actingAs($this->guardianUserA, 'sanctum');
        $this->putJson("/api/events/{$event->id}", ['title' => 'Acudiente Event'])->assertStatus(403);
        $this->deleteJson("/api/events/{$event->id}")->assertStatus(403);

        // Administrador -> 200 en update y delete
        $this->actingAs($this->adminA, 'sanctum');
        $updateResp = $this->putJson("/api/events/{$event->id}", ['title' => 'Día de la Ciencia Actualizado']);
        $updateResp->assertStatus(200);
        $this->assertEquals('Día de la Ciencia Actualizado', $event->fresh()->title);

        $deleteResp = $this->deleteJson("/api/events/{$event->id}");
        $deleteResp->assertStatus(200);
        $this->assertDatabaseMissing('academic_events', ['id' => $event->id]);
    }

    // =========================================================================
    // H-03: Creación de períodos
    // =========================================================================

    /**
     * 11. Administrador puede crear período
     */
    public function test_h03_admin_can_create_period(): void
    {
        $this->actingAs($this->adminA, 'sanctum');

        $response = $this->postJson("/api/academic-years/{$this->yearA->id}/periods", [
            'number'     => 3,
            'name'       => 'Periodo 3',
            'percentage' => 25.0,
            'start_date' => '2026-07-01',
            'end_date'   => '2026-09-15',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('periods', [
            'academic_year_id' => $this->yearA->id,
            'number'           => 3,
            'name'             => 'Periodo 3',
        ]);
    }

    /**
     * 12. Docente recibe 403 al intentar crear período
     */
    public function test_h03_teacher_receives_403_on_period_creation(): void
    {
        $this->actingAs($this->teacherUserA, 'sanctum');

        $response = $this->postJson("/api/academic-years/{$this->yearA->id}/periods", [
            'number'     => 3,
            'name'       => 'Periodo 3 Docente',
            'percentage' => 25.0,
            'start_date' => '2026-07-01',
            'end_date'   => '2026-09-15',
        ]);

        $response->assertStatus(403);
    }

    /**
     * 13. Estudiante / Acudiente reciben 403 al intentar crear período
     */
    public function test_h03_student_and_guardian_receive_403_on_period_creation(): void
    {
        $this->actingAs($this->studentUserA, 'sanctum');
        $this->postJson("/api/academic-years/{$this->yearA->id}/periods", [
            'number'     => 3,
            'name'       => 'Periodo 3 Estudiante',
            'percentage' => 25.0,
            'start_date' => '2026-07-01',
            'end_date'   => '2026-09-15',
        ])->assertStatus(403);

        $this->actingAs($this->guardianUserA, 'sanctum');
        $this->postJson("/api/academic-years/{$this->yearA->id}/periods", [
            'number'     => 3,
            'name'       => 'Periodo 3 Acudiente',
            'percentage' => 25.0,
            'start_date' => '2026-07-01',
            'end_date'   => '2026-09-15',
        ])->assertStatus(403);
    }

    /**
     * 14. Cross-tenant rechazado en creación y mutación de períodos y eventos
     */
    public function test_h03_cross_tenant_rejected_for_period_and_event_operations(): void
    {
        // Admin A intentando crear período en año de Inst B
        $this->actingAs($this->adminA, 'sanctum');

        $createPeriodResp = $this->postJson("/api/academic-years/{$this->yearB->id}/periods", [
            'number'     => 4,
            'name'       => 'Periodo Cross Tenant',
            'percentage' => 25.0,
            'start_date' => '2026-09-16',
            'end_date'   => '2026-11-30',
        ]);
        $createPeriodResp->assertStatus(404);

        // Admin A intentando modificar período de Inst B
        $updatePeriodResp = $this->putJson("/api/periods/{$this->periodB1->id}", [
            'name' => 'Cross Mutate Period',
        ]);
        $updatePeriodResp->assertStatus(404);

        // Admin A intentando eliminar período de Inst B
        $deletePeriodResp = $this->deleteJson("/api/periods/{$this->periodB1->id}");
        $deletePeriodResp->assertStatus(404);

        // Evento en Inst B
        $eventB = AcademicEvent::create([
            'institution_id'   => $this->instB->id,
            'academic_year_id' => $this->yearB->id,
            'created_by'       => $this->adminB->id,
            'title'            => 'Evento Inst B',
            'start_date'       => '2026-08-10',
            'end_date'         => '2026-08-10',
            'type'             => 'GENERAL',
            'is_active'        => true,
        ]);

        // Admin A intentando mutar evento de Inst B
        $this->putJson("/api/events/{$eventB->id}", ['title' => 'Cross Event'])->assertStatus(404);
        $this->deleteJson("/api/events/{$eventB->id}")->assertStatus(404);
    }
}
