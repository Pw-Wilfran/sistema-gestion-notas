<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SUITE DE PRUEBAS - UNICIDAD DE ACADEMIC YEAR POR INSTITUCIÓN (FASE 2G)
 *
 * Valida de forma exhaustiva y aislada las reglas de unicidad del atributo `year`:
 * 1. Rechazo (422) de número de año duplicado dentro de la misma institución.
 * 2. Convivencia permitida del mismo número de año en instituciones distintas.
 * 3. Actualización de un año conservando su propio número (sin autobloqueo por unicidad).
 * 4. Rechazo (422) al intentar actualizar un año al número de otro existente en la misma institución.
 */
class AcademicYearUniquenessTest extends TestCase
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
            'name'      => 'Institución Principal Unicidad Test',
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
     * ESCENARIO 1:
     * Crear un año con estado INACTIVE usando un número que ya existe en la misma institución.
     * Debe responder HTTP 422 por duplicidad de `year`, independientemente de la regla de año activo.
     */
    public function test_cannot_create_academic_year_with_duplicate_year_in_same_institution(): void
    {
        // Año preexistente en la misma institución (en estado INACTIVE para aislar la regla de año activo)
        $existingYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'INACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => false,
        ]);

        // Intento de crear un segundo año con el mismo número (2026) e INACTIVE
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/academic-years', [
                'year'              => 2026,
                'grading_system_id' => $this->gradingSystem->id,
                'start_date'        => '2026-02-01',
                'end_date'          => '2026-12-15',
                'status'            => 'INACTIVE',
            ]);

        // Debe ser rechazado con 422 y error de validación en el campo `year`
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['year']);

        // En la base de datos debe permanecer únicamente el registro original
        $count = AcademicYear::where('institution_id', $this->institution->id)
            ->where('year', 2026)
            ->count();
        $this->assertSame(1, $count);

        $existingYear->refresh();
        $this->assertEquals('2026-01-15', $existingYear->start_date->toDateString());
    }

    /**
     * ESCENARIO 2:
     * Crear el mismo número de año en dos instituciones distintas.
     * Debe permitirse cuando no exista previamente en la institución de destino y se cumplan las demás validaciones.
     */
    public function test_can_create_same_academic_year_in_two_different_institutions(): void
    {
        // La Institución 1 ya tiene el año 2027 creado
        AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => false,
        ]);

        // Crear una segunda institución independiente
        $institution2 = Institution::create([
            'name'      => 'Segunda Institución Diferente',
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

        // La Institución 2 crea también el año 2027
        $response = $this->actingAs($adminUser2)
            ->postJson('/api/academic-years', [
                'year'              => 2027,
                'grading_system_id' => $gradingSystem2->id,
                'start_date'        => '2027-01-15',
                'end_date'          => '2027-11-30',
                'status'            => 'INACTIVE',
            ]);

        // Debe responder 201 Created sin conflictos de unicidad con la Institución 1
        $response->assertCreated();
        $response->assertJsonPath('data.year', 2027);

        // Ambas instituciones deben poseer su propio registro para el año 2027
        $this->assertDatabaseHas('academic_years', [
            'institution_id' => $this->institution->id,
            'year'           => 2027,
        ]);

        $this->assertDatabaseHas('academic_years', [
            'institution_id' => $institution2->id,
            'year'           => 2027,
        ]);
    }

    /**
     * ESCENARIO 3:
     * Actualizar un año conservando su propio número.
     * Debe permitirse si los demás datos son válidos (la regla ignore previene autobloqueo).
     */
    public function test_updating_academic_year_retaining_own_year_is_allowed(): void
    {
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'INACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => false,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/academic-years/{$year2026->id}", [
                'year'       => 2026,
                'start_date' => '2026-02-01',
                'end_date'   => '2026-12-15',
            ]);

        $response->assertOk();
        $response->assertJsonPath('data.year', 2026);
        $response->assertJsonPath('data.start_date', '2026-02-01');
        $response->assertJsonPath('data.end_date', '2026-12-15');

        $year2026->refresh();
        $this->assertEquals(2026, $year2026->year);
        $this->assertEquals('2026-02-01', $year2026->start_date->toDateString());
    }

    /**
     * ESCENARIO 4:
     * Intentar actualizar un año asignándole el número de otro año existente en la misma institución.
     * Debe responder HTTP 422 y no modificar el registro original.
     */
    public function test_cannot_update_academic_year_to_another_existing_year_in_same_institution(): void
    {
        // Existen dos años distintos en la misma institución
        $year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'INACTIVE',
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

        // Intentar actualizar el año 2027 para que use el número 2026 (que ya pertenece a $year2026)
        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/academic-years/{$year2027->id}", [
                'year' => 2026,
            ]);

        // Debe responder 422 con error en el campo `year`
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['year']);

        // Ambos registros deben conservar intactos sus números originales
        $year2026->refresh();
        $this->assertEquals(2026, $year2026->year);

        $year2027->refresh();
        $this->assertEquals(2027, $year2027->year);
    }
}
