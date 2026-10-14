<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SUITE DE REGRESIÓN - CICLO DE VIDA DE ACADEMIC YEAR (H-AÑO-06)
 *
 * Valida y documenta el comportamiento esperado para la creación, activación,
 * actualización, cierre y consistencia de estados (status e is_active),
 * así como el aislamiento multitenant y la prevención de múltiples años activos.
 */
class AcademicYearLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private GradingSystem $gradingSystem;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución Test Ciclo de Vida',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
        ]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole->id);
        }
    }

    /**
     * REGLA 1: Se puede crear un año ACTIVE si la institución no tiene otro año ACTIVE.
     */
    public function test_can_create_academic_year_as_active_when_institution_has_no_active_year(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2026,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2026-01-15',
                'end_date'          => '2026-11-30',
                'status'            => 'ACTIVE',
                'is_active'         => true,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.year', 2026);
        $response->assertJsonPath('data.status', 'ACTIVE');
        $response->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('academic_years', [
            'institution_id' => $this->institution->id,
            'year'           => 2026,
            'status'         => 'ACTIVE',
            'is_active'      => true,
        ]);
    }

    /**
     * REGLA 2: Si ya existe un año ACTIVE, se rechaza la creación de otro ACTIVE con HTTP 422
     * y el año anterior permanece intacto.
     *
     * [FALLO ESPERADO EN PRODUCCIÓN ACTUAL]: El backend actual auto-degrada el año 2026
     * y responde 201 Created en lugar de rechazar con 422 Unprocessable Content.
     */
    public function test_cannot_create_academic_year_as_active_when_one_is_already_active(): void
    {
        $existingYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2027,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2027-01-15',
                'end_date'          => '2027-11-30',
                'status'            => 'ACTIVE',
                'is_active'         => true,
            ]);

        // Regla de negocio esperada: 422 Unprocessable Content
        $response->assertStatus(422);

        // El año 2026 debe conservar su estado ACTIVE sin haber sido degradado
        $existingYear->refresh();
        $this->assertEquals('ACTIVE', $existingYear->status);
        $this->assertTrue($existingYear->is_active);

        // El año 2027 no debe haber sido creado en la base de datos
        $this->assertDatabaseMissing('academic_years', [
            'institution_id' => $this->institution->id,
            'year'           => 2027,
        ]);
    }

    /**
     * REGLA 3: Se puede crear un año INACTIVE aunque exista otro ACTIVE;
     * el nuevo registro debe quedar con is_active = false.
     */
    public function test_can_create_academic_year_as_inactive_when_active_year_exists(): void
    {
        $activeYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2027,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2027-01-15',
                'end_date'          => '2027-11-30',
                'status'            => 'INACTIVE',
                'is_active'         => false,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.year', 2027);
        $response->assertJsonPath('data.status', 'INACTIVE');
        $response->assertJsonPath('data.is_active', false);

        // Año 2026 continúa activo
        $activeYear->refresh();
        $this->assertEquals('ACTIVE', $activeYear->status);
        $this->assertTrue($activeYear->is_active);

        // Año 2027 queda inactivo con is_active = false
        $this->assertDatabaseHas('academic_years', [
            'institution_id' => $this->institution->id,
            'year'           => 2027,
            'status'         => 'INACTIVE',
            'is_active'      => false,
        ]);
    }

    /**
     * REGLA 4: No se permite crear directamente un año CLOSED.
     *
     * [FALLO ESPERADO EN PRODUCCIÓN ACTUAL]: StoreAcademicYearRequest permite
     * 'CLOSED' en la creación y responde 201 Created en lugar de rechazar con 422.
     */
    public function test_cannot_create_academic_year_directly_as_closed(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2025,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2025-01-15',
                'end_date'          => '2025-11-30',
                'status'            => 'CLOSED',
                'is_active'         => false,
            ]);

        // Regla esperada: 422 Unprocessable Content
        $response->assertStatus(422);

        $this->assertDatabaseMissing('academic_years', [
            'institution_id' => $this->institution->id,
            'year'           => 2025,
        ]);
    }

    /**
     * REGLA 5: No se puede activar un año INACTIVE si existe otro ACTIVE en la misma institución.
     *
     * [FALLO ESPERADO EN PRODUCCIÓN ACTUAL]: AcademicYearService::activate() auto-degrada
     * el año 2026 y activa el 2027 con 200 OK en lugar de rechazar con 422.
     */
    public function test_cannot_activate_inactive_year_when_another_year_is_active(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/academic-years/{$year2027->id}/activate");

        // Regla esperada: 422 Unprocessable Content (el año 2026 debe cerrarse primero)
        $response->assertStatus(422);

        // El año 2026 debe permanecer ACTIVE
        $year2026->refresh();
        $this->assertEquals('ACTIVE', $year2026->status);
        $this->assertTrue($year2026->is_active);

        // El año 2027 debe permanecer INACTIVE
        $year2027->refresh();
        $this->assertEquals('INACTIVE', $year2027->status);
        $this->assertFalse($year2027->is_active);
    }

    /**
     * REGLA 6: Actualizar el año que ya está ACTIVE sin cambiar su estado no debe bloquearse a sí mismo.
     */
    public function test_updating_active_year_without_changing_status_does_not_block_itself(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/academic-years/{$year2026->id}", [
                'year'       => 2026,
                'start_date' => '2026-02-01',
                'end_date'   => '2026-12-15',
                'status'     => 'ACTIVE',
            ]);

        $response->assertOk();
        $response->assertJsonPath('data.start_date', '2026-02-01');
        $response->assertJsonPath('data.end_date', '2026-12-15');
        $response->assertJsonPath('data.status', 'ACTIVE');
        $response->assertJsonPath('data.is_active', true);

        $year2026->refresh();
        $this->assertEquals('ACTIVE', $year2026->status);
        $this->assertTrue($year2026->is_active);
    }

    /**
     * REGLA 7: No se puede cerrar un año que tenga períodos sin cerrar.
     */
    public function test_cannot_close_academic_year_with_open_periods(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        // Período 1 cerrado
        Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $year2026->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 50,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-30',
            'status'           => 'CLOSED',
            'is_active'        => false,
        ]);

        // Período 2 todavía activo (abierto)
        Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $year2026->id,
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 50,
            'start_date'       => '2026-07-15',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/academic-years/{$year2026->id}/close");

        $response->assertStatus(422);

        $year2026->refresh();
        $this->assertEquals('ACTIVE', $year2026->status);
        $this->assertTrue($year2026->is_active);
    }

    /**
     * REGLA 8: Se puede cerrar un año ACTIVE cuando todos sus períodos están CLOSED;
     * debe quedar is_active = false.
     */
    public function test_can_close_academic_year_when_all_periods_are_closed(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $year2026->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 50,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-30',
            'status'           => 'CLOSED',
            'is_active'        => false,
        ]);

        Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $year2026->id,
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 50,
            'start_date'       => '2026-07-15',
            'end_date'         => '2026-11-30',
            'status'           => 'CLOSED',
            'is_active'        => false,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/academic-years/{$year2026->id}/close");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'CLOSED');
        $response->assertJsonPath('data.is_active', false);

        $year2026->refresh();
        $this->assertEquals('CLOSED', $year2026->status);
        $this->assertFalse($year2026->is_active);

        // No debe haber ningún año activo en la institución tras el cierre
        $activeCount = AcademicYear::where('institution_id', $this->institution->id)
            ->where('status', 'ACTIVE')
            ->count();
        $this->assertSame(0, $activeCount);
    }

    /**
     * REGLA 9: Después de cerrar el año anterior, se puede activar el siguiente.
     */
    public function test_can_activate_next_year_after_previous_year_is_closed(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'CLOSED',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => false,
        ]);

        $year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patchJson("/api/academic-years/{$year2027->id}/activate");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'ACTIVE');
        $response->assertJsonPath('data.is_active', true);

        $year2027->refresh();
        $this->assertEquals('ACTIVE', $year2027->status);
        $this->assertTrue($year2027->is_active);

        $year2026->refresh();
        $this->assertEquals('CLOSED', $year2026->status);
        $this->assertFalse($year2026->is_active);
    }

    /**
     * REGLA 10: Un año CLOSED no se puede reactivar ni modificar de manera que altere su estado histórico.
     */
    public function test_cannot_activate_or_modify_closed_academic_year(): void
    {
        $closedYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2024,
            'status'            => 'CLOSED',
            'start_date'        => '2024-01-15',
            'end_date'          => '2024-11-30',
            'is_active'         => false,
        ]);

        // 1. Intentar activar un año CLOSED
        $activateResponse = $this->actingAs($this->adminUser)
            ->patchJson("/api/academic-years/{$closedYear->id}/activate");

        $activateResponse->assertStatus(422);

        // 2. Intentar actualizar datos en un año CLOSED
        $updateResponse = $this->actingAs($this->adminUser)
            ->putJson("/api/academic-years/{$closedYear->id}", [
                'start_date' => '2024-02-01',
            ]);

        $updateResponse->assertStatus(422);

        // El registro permanece intacto
        $closedYear->refresh();
        $this->assertEquals('CLOSED', $closedYear->status);
        $this->assertFalse($closedYear->is_active);
        $this->assertEquals('2024-01-15', $closedYear->start_date->toDateString());
    }

    /**
     * REGLA 11: status e is_active deben permanecer estrictamente sincronizados.
     *
     * [FALLO ESPERADO EN PRODUCCIÓN ACTUAL]: Al crear un año INACTIVE omitiendo
     * el parámetro 'is_active', la base de datos le asigna is_active = true por defecto
     * de la migración, dejando el registro desincronizado (INACTIVE con is_active = 1).
     */
    public function test_status_and_is_active_remain_synchronized(): void
    {
        // Crear año como INACTIVE omitiendo el campo 'is_active' en el payload
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2029,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2029-01-15',
                'end_date'          => '2029-11-30',
                'status'            => 'INACTIVE',
            ]);

        $response->assertCreated();

        // En BD, si status es INACTIVE, is_active DEBE ser false (0)
        $persisted = AcademicYear::where('institution_id', $this->institution->id)
            ->where('year', 2029)
            ->firstOrFail();

        $this->assertEquals('INACTIVE', $persisted->status);
        $this->assertFalse($persisted->is_active, 'Un año con status INACTIVE no debe persistirse con is_active = true');
    }

    /**
     * REGLA 12: Dos instituciones diferentes deben conservar sus años activos de forma
     * independiente cuando las operaciones las realiza un administrador de institución.
     */
    public function test_two_different_institutions_maintain_independent_active_years(): void
    {
        // Institución 1 ya tiene su año 2026 activo
        $inst1Year = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        // Institución 2 y su propio Administrador
        $institution2 = Institution::create([
            'name'      => 'Segunda Institución Independiente',
            'is_active' => true,
        ]);

        $gradingSystem2 = GradingSystem::create([
            'institution_id' => $institution2->id,
            'name'           => 'Sistema Cuantitativo Inst 2',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $adminUser2 = User::factory()->create([
            'institution_id' => $institution2->id,
        ]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        if ($adminRole) {
            $adminUser2->roles()->attach($adminRole->id);
        }

        // Institución 2 crea su año 2026 como ACTIVE
        $response = $this->actingAs($adminUser2)
            ->postJson('/api/academic-years', [
                'year'              => 2026,
                'grading_system_id' => $gradingSystem2->id,
                'start_date'        => '2026-01-15',
                'end_date'          => '2026-11-30',
                'status'            => 'ACTIVE',
                'is_active'         => true,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.year', 2026);
        $response->assertJsonPath('data.status', 'ACTIVE');
        $response->assertJsonPath('data.is_active', true);

        // Ambas instituciones deben conservar su año 2026 activo sin interferencias
        $inst1Year->refresh();
        $this->assertEquals('ACTIVE', $inst1Year->status);
        $this->assertTrue($inst1Year->is_active);

        $this->assertDatabaseHas('academic_years', [
            'institution_id' => $institution2->id,
            'year'           => 2026,
            'status'         => 'ACTIVE',
            'is_active'      => true,
        ]);
    }
}
