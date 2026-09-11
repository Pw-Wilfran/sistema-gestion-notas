<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicYearStatus;
use App\Enums\RecoveryStatus;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicOperationsPhaseCTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA;
    private Teacher $teacherA;
    private GradingSystem $gradingSystemA;
    private GradingSystem $gradingSystemB;
    private AcademicYear $yearA;
    private AcademicYear $yearB;
    private Period $periodA;
    private Course $courseA;
    private Section $sectionA;
    private CourseSubject $csA;
    private AcademicAssignment $assignmentA;
    private Student $studentA;
    private Enrollment $enrollmentA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        $docenteRole = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones
        $this->instA = Institution::create(['name' => 'Institución A Phase C', 'is_active' => true]);
        $this->instB = Institution::create(['name' => 'Institución B Phase C', 'is_active' => true]);

        // 2. Usuarios Admin
        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($adminRole);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($adminRole);

        // 3. Docente
        $this->teacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA->roles()->attach($docenteRole);
        $this->teacherA = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA->id,
            'document'       => 'DOC-PHA-C1',
            'is_active'      => true,
        ]);

        // 4. Grading System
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

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'BAJO',
            'min_score'         => 1.0,
            'max_score'         => 2.99,
            'is_passing'        => false,
        ]);
        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'BASICO',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'is_passing'        => true,
        ]);

        // 5. Años académicos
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

        // 6. Período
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

        // 7. Curso, Sección, Materia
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
            'code'           => 'ALG10-C',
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

        $this->assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'course_subject_id' => $this->csA->id,
            'teacher_id'        => $this->teacherA->id,
            'is_active'         => true,
        ]);

        $studentUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->studentA = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $studentUserA->id,
            'document'       => 'STD-PHA-C1',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'student_id'       => $this->studentA->id,
            'section_id'       => $this->sectionA->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
    }

    // =========================================================================
    // H-08: AcademicYear y tenant
    // =========================================================================

    /**
     * 1. Admin crea AcademicYear sin institution_id -> 201.
     */
    public function test_admin_crea_academic_year_sin_institution_id(): void
    {
        $response = $this->actingAs($this->adminA)->postJson('/api/academic-years', [
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('academic_years', [
            'year'           => 2027,
            'institution_id' => $this->instA->id,
            'status'         => 'INACTIVE',
        ]);
    }

    /**
     * 2. El año queda asociado al tenant del usuario autenticado.
     */
    public function test_ano_queda_asociado_al_tenant_del_usuario_autenticado(): void
    {
        $response = $this->actingAs($this->adminB)->postJson('/api/academic-years', [
            'grading_system_id' => $this->gradingSystemB->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
        ]);

        $response->assertStatus(201);
        $createdId = $response->json('data.id');
        $created = AcademicYear::withoutGlobalScopes()->find($createdId);

        $this->assertNotNull($created);
        $this->assertEquals($this->instB->id, $created->institution_id);
    }

    /**
     * 3. Admin intenta enviar institution_id de otro tenant -> nunca debe quedar en el otro tenant.
     */
    public function test_admin_intenta_enviar_institution_id_de_otro_tenant_se_asocia_a_su_propio_tenant(): void
    {
        $response = $this->actingAs($this->adminA)->postJson('/api/academic-years', [
            'institution_id'    => $this->instB->id, // Intento malicioso de inyectar en tenant B
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2028,
            'status'            => 'INACTIVE',
            'start_date'        => '2028-01-15',
            'end_date'          => '2028-11-30',
        ]);

        $response->assertStatus(201);
        $createdId = $response->json('data.id');
        $created = AcademicYear::withoutGlobalScopes()->find($createdId);

        $this->assertNotNull($created);
        $this->assertEquals($this->instA->id, $created->institution_id);
        $this->assertNotEquals($this->instB->id, $created->institution_id);
    }

    /**
     * 4. Update intentando cambiar institution_id -> 422.
     */
    public function test_update_intentando_cambiar_institution_id_falla_con_422(): void
    {
        $year = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2029,
            'status'            => 'INACTIVE',
            'start_date'        => '2029-01-15',
            'end_date'          => '2029-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$year->id}", [
            'institution_id' => $this->instB->id,
            'year'           => 2029,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('institution_id');
        $this->assertEquals($this->instA->id, $year->fresh()->institution_id);
    }

    /**
     * 5. Cross-tenant AcademicYear continúa protegido (404 al intentar actualizar de otro tenant).
     */
    public function test_cross_tenant_academic_year_continua_protegido(): void
    {
        $response = $this->actingAs($this->adminA)->putJson("/api/academic-years/{$this->yearB->id}", [
            'year' => 2026,
        ]);

        $response->assertStatus(404);
    }

    /**
     * 6. Soporte de seeders y factories sin usuario HTTP continúa funcionando.
     */
    public function test_seeders_y_factories_continuan_funcionando_sin_usuario_http(): void
    {
        $directYear = AcademicYear::create([
            'institution_id'    => $this->instB->id,
            'grading_system_id' => $this->gradingSystemB->id,
            'year'              => 2030,
            'status'            => 'INACTIVE',
            'start_date'        => '2030-01-15',
            'end_date'          => '2030-11-30',
            'is_active'         => false,
        ]);

        $this->assertNotNull($directYear->id);
        $this->assertEquals($this->instB->id, $directYear->institution_id);
    }

    // =========================================================================
    // H-09: Attendance
    // =========================================================================

    /**
     * 1. Attendance: AcademicYear ACTIVE + Period ACTIVE -> 200 OK.
     */
    public function test_attendance_academic_year_active_y_period_active_valido(): void
    {
        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/attendances/bulk", [
            'period_id'   => $this->periodA->id,
            'date'        => '2026-02-10',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT', 'observation' => 'Al día'],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignmentA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'date'          => '2026-02-10',
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * 2. Attendance: AcademicYear CLOSED -> 422.
     */
    public function test_attendance_academic_year_closed_falla_con_422(): void
    {
        $this->yearA->update(['status' => 'CLOSED', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/attendances/bulk", [
            'period_id'   => $this->periodA->id,
            'date'        => '2026-02-10',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('assignment_id');
    }

    /**
     * 3. Attendance: AcademicYear INACTIVE -> 422.
     */
    public function test_attendance_academic_year_inactive_falla_con_422(): void
    {
        $this->yearA->update(['status' => 'INACTIVE', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/attendances/bulk", [
            'period_id'   => $this->periodA->id,
            'date'        => '2026-02-10',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('assignment_id');
    }

    /**
     * 4. Attendance: Period CLOSED -> 422.
     */
    public function test_attendance_period_closed_falla_con_422(): void
    {
        $this->periodA->update(['status' => 'CLOSED', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/attendances/bulk", [
            'period_id'   => $this->periodA->id,
            'date'        => '2026-02-10',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'PRESENT'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }

    /**
     * 5. Attendance: prueba de rotaciones se mantiene válida.
     */
    public function test_attendance_rotaciones_se_mantiene_valida(): void
    {
        $rg = RotationGroup::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id'       => $this->sectionA->id,
            'name'             => 'Grupo Rotación C',
            'is_active'        => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'rotation_group_id' => $rg->id,
            'is_active'         => true,
        ]);

        $rotAssignment = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'academic_year_id'  => $this->yearA->id,
            'section_id'        => $this->sectionA->id,
            'course_subject_id' => $this->csA->id,
            'rotation_group_id' => $rg->id,
            'teacher_id'        => $this->teacherA->id,
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$rotAssignment->id}/attendances/bulk", [
            'period_id'   => $this->periodA->id,
            'date'        => '2026-02-11',
            'attendances' => [
                ['enrollment_id' => $this->enrollmentA->id, 'status' => 'LATE', 'observation' => 'Rotación válida'],
            ],
        ]);

        $response->assertStatus(200);
    }

    // =========================================================================
    // H-09: Recovery
    // =========================================================================

    private function prepareClosedPeriodWithFailedResult(): PeriodClosing
    {
        // El periodo debe tener notas cerradas y recuperaciones habilitadas
        $closing = PeriodClosing::create([
            'institution_id'     => $this->instA->id,
            'period_id'          => $this->periodA->id,
            'closed_by'          => $this->adminA->id,
            'closed_at'          => now(),
            'grades_closed'      => true,
            'recoveries_enabled' => true,
        ]);

        PeriodResult::updateOrCreate(
            [
                'enrollment_id'     => $this->enrollmentA->id,
                'course_subject_id' => $this->csA->id,
                'period_id'         => $this->periodA->id,
            ],
            [
                'institution_id'  => $this->instA->id,
                'subject_average' => 2.0, // Reprobada
                'approval_status' => 'FAILED',
            ]
        );

        return $closing;
    }

    /**
     * 6. Crear Recovery con AcademicYear CLOSED -> 422.
     */
    public function test_crear_recovery_con_academic_year_closed_falla_con_422(): void
    {
        $this->prepareClosedPeriodWithFailedResult();
        $this->yearA->update(['status' => 'CLOSED', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->postJson('/api/recoveries', [
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->periodA->id,
            'teacher_id'     => $this->teacherA->id,
            'recovery_score' => 3.5,
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('cerrado', $response->json('message'));
    }

    /**
     * 7. Actualizar Recovery con AcademicYear CLOSED -> 422.
     */
    public function test_actualizar_recovery_con_academic_year_closed_falla_con_422(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        $recovery = Recovery::create([
            'institution_id'  => $this->instA->id,
            'enrollment_id'   => $this->enrollmentA->id,
            'assignment_id'   => $this->assignmentA->id,
            'period_id'       => $this->periodA->id,
            'teacher_id'      => $this->teacherA->id,
            'previous_score'  => 2.0,
            'recovery_score'  => 3.5,
            'final_score'     => 3.5,
            'status'          => RecoveryStatus::COMPLETED,
            'created_by'      => $this->teacherUserA->id,
        ]);

        $this->yearA->update(['status' => 'CLOSED', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->putJson("/api/recoveries/{$recovery->id}", [
            'recovery_score' => 4.0,
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('cerrado', $response->json('message'));
    }

    /**
     * 8. Cancelar Recovery con AcademicYear CLOSED -> 422.
     */
    public function test_cancelar_recovery_con_academic_year_closed_falla_con_422(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        $recovery = Recovery::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->periodA->id,
            'teacher_id'     => $this->teacherA->id,
            'previous_score' => 2.0,
            'recovery_score' => 3.5,
            'final_score'    => 3.5,
            'status'         => RecoveryStatus::COMPLETED,
            'created_by'     => $this->teacherUserA->id,
        ]);

        $this->yearA->update(['status' => 'CLOSED', 'is_active' => false]);

        $response = $this->actingAs($this->teacherUserA)->patchJson("/api/recoveries/{$recovery->id}/cancel");

        $response->assertStatus(422);
        $this->assertStringContainsString('cerrado', $response->json('message'));
    }

    /**
     * 9. Recovery con Period de otro AcademicYear -> 422.
     */
    public function test_recovery_con_period_de_otro_academic_year_falla_con_422(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        // Period de año 2027 en la misma institución
        $year2027 = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2027,
            'status'            => 'ACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => true,
        ]);
        $periodOtherYear = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $year2027->id,
            'name'             => 'Periodo 1 - 2027',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2027-01-15',
            'end_date'         => '2027-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->teacherUserA)->postJson('/api/recoveries', [
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $periodOtherYear->id,
            'teacher_id'     => $this->teacherA->id,
            'recovery_score' => 3.5,
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('año académico', $response->json('message'));
    }

    /**
     * 10. Recovery cross-tenant (estudiante o periodo de otro tenant) -> 422 / 404.
     */
    public function test_recovery_cross_tenant_es_rechazado(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        // Periodo de Institución B
        $periodB = Period::create([
            'institution_id'   => $this->instB->id,
            'academic_year_id' => $this->yearB->id,
            'name'             => 'Periodo 1 B',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->teacherUserA)->postJson('/api/recoveries', [
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $periodB->id,
            'teacher_id'     => $this->teacherA->id,
            'recovery_score' => 3.5,
        ]);

        $response->assertStatus(422);
    }

    /**
     * 11. ADMINISTRADOR cross-tenant -> rechazado (Policy create() retorna false y endpoint rechaza con 403 o 404).
     */
    public function test_administrador_cross_tenant_es_rechazado_con_403_o_404(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        // 1. Verificación directa de Policy: admin de B sobre asignación de A debe ser false
        $this->assertFalse($this->adminB->can('create', [Recovery::class, $this->assignmentA]));

        // 2. Intento vía endpoint
        $response = $this->actingAs($this->adminB)->postJson('/api/recoveries', [
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->periodA->id,
            'teacher_id'     => $this->teacherA->id,
            'recovery_score' => 3.5,
        ]);

        $this->assertContains($response->status(), [403, 404]);
    }

    /**
     * 12. Recovery válida en contexto ACTIVE -> 201 Created.
     */
    public function test_recovery_valida_en_contexto_active_es_creada(): void
    {
        $this->prepareClosedPeriodWithFailedResult();

        $response = $this->actingAs($this->teacherUserA)->postJson('/api/recoveries', [
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->periodA->id,
            'teacher_id'     => $this->teacherA->id,
            'recovery_score' => 3.5,
            'observation'    => 'Recuperación exitosa',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('recoveries', [
            'enrollment_id' => $this->enrollmentA->id,
            'assignment_id' => $this->assignmentA->id,
            'period_id'     => $this->periodA->id,
            'final_score'   => 3.0,
            'status'        => RecoveryStatus::COMPLETED->value,
        ]);
    }
}
