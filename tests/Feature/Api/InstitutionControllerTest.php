<?php

namespace Tests\Feature\Api;

use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstitutionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAdminUser(?int $institutionId = null): User
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);

        $role = Role::where('name', 'ADMINISTRADOR')->first();
        DB::table('role_users')->insert([
            'role_id' => $role->id,
            'user_id' => $user->id,
        ]);

        return $user;
    }

    private function createUserWithRole(string $roleName, int $institutionId): User
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);

        $role = Role::where('name', $roleName)->first();
        DB::table('role_users')->insert([
            'role_id' => $role->id,
            'user_id' => $user->id,
        ]);

        return $user;
    }

    public function test_tenant_admin_only_sees_their_own_institution()
    {
        $institution1 = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $institution2 = Institution::create(['name' => 'Colegio 2', 'is_active' => true]);

        $user = $this->createAdminUser($institution2->id);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/institutions');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($institution2->id, $response->json('data.0.id'));
    }

    public function test_super_admin_sees_all_institutions()
    {
        Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        Institution::create(['name' => 'Colegio 2', 'is_active' => true]);

        $superAdmin = $this->createAdminUser(null);

        $this->actingAs($superAdmin, 'sanctum');

        $response = $this->getJson('/api/institutions');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_admin_a_can_view_institution_a()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->getJson("/api/institutions/{$institutionA->id}");

        $response->assertStatus(200);
        $this->assertEquals($institutionA->id, $response->json('data.id'));
    }

    public function test_admin_a_cannot_view_institution_b_returns_404()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $institutionB = Institution::create(['name' => 'Colegio B', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->getJson("/api/institutions/{$institutionB->id}");

        $response->assertStatus(404);
    }

    public function test_admin_a_can_update_institution_a()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->putJson("/api/institutions/{$institutionA->id}", [
            'name' => 'Colegio A Actualizado',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Colegio A Actualizado', $institutionA->fresh()->name);
    }

    public function test_admin_a_cannot_update_institution_b_returns_404()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $institutionB = Institution::create(['name' => 'Colegio B Original', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->putJson("/api/institutions/{$institutionB->id}", [
            'name' => 'Colegio B Hackeado',
        ]);

        $response->assertStatus(404);
        $this->assertEquals('Colegio B Original', $institutionB->fresh()->name);
    }

    public function test_admin_a_cannot_delete_institution_a_nor_b_returns_403()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $institutionB = Institution::create(['name' => 'Colegio B', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $responseA = $this->deleteJson("/api/institutions/{$institutionA->id}");
        $responseA->assertStatus(403);
        $this->assertDatabaseHas('institutions', ['id' => $institutionA->id]);

        $responseB = $this->deleteJson("/api/institutions/{$institutionB->id}");
        $responseB->assertStatus(403);
        $this->assertDatabaseHas('institutions', ['id' => $institutionB->id]);
    }

    public function test_admin_a_can_toggle_institution_a()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->patchJson("/api/institutions/{$institutionA->id}/toggle");

        $response->assertStatus(200);
        $this->assertFalse((bool) $institutionA->fresh()->is_active);

        // Segundo toggle para reactivar
        $responseReactivate = $this->patchJson("/api/institutions/{$institutionA->id}/toggle");
        $responseReactivate->assertStatus(200);
        $this->assertTrue((bool) $institutionA->fresh()->is_active);
    }

    public function test_admin_a_cannot_toggle_institution_b_returns_404()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $institutionB = Institution::create(['name' => 'Colegio B', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->patchJson("/api/institutions/{$institutionB->id}/toggle");

        $response->assertStatus(404);
        $this->assertTrue((bool) $institutionB->fresh()->is_active);
    }

    public function test_admin_a_cannot_create_institutions_returns_403()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $adminA = $this->createAdminUser($institutionA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->postJson('/api/institutions', [
            'name' => 'Colegio No Autorizado',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('institutions', ['name' => 'Colegio No Autorizado']);
    }

    public function test_docente_estudiante_acudiente_cannot_access_institution_operations()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $rolesToTest = ['DOCENTE', 'ESTUDIANTE', 'ACUDIENTE'];

        foreach ($rolesToTest as $roleName) {
            $user = $this->createUserWithRole($roleName, $institutionA->id);
            $this->actingAs($user, 'sanctum');

            // index
            $this->getJson('/api/institutions')->assertStatus(403);

            // show
            $this->getJson("/api/institutions/{$institutionA->id}")->assertStatus(403);

            // store
            $this->postJson('/api/institutions', ['name' => 'Test'])->assertStatus(403);

            // update
            $this->putJson("/api/institutions/{$institutionA->id}", ['name' => 'Test'])->assertStatus(403);

            // delete
            $this->deleteJson("/api/institutions/{$institutionA->id}")->assertStatus(403);

            // toggle
            $this->patchJson("/api/institutions/{$institutionA->id}/toggle")->assertStatus(403);
        }
    }

    public function test_simulated_superadmin_can_perform_permitted_operations()
    {
        $institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);
        $institutionB = Institution::create(['name' => 'Colegio B', 'is_active' => true]);

        $superAdmin = $this->createAdminUser(null);
        $this->actingAs($superAdmin, 'sanctum');

        // index: ve todas
        $this->getJson('/api/institutions')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // show: puede ver A y B
        $this->getJson("/api/institutions/{$institutionA->id}")->assertStatus(200);
        $this->getJson("/api/institutions/{$institutionB->id}")->assertStatus(200);

        // store: puede crear
        $storeResponse = $this->postJson('/api/institutions', [
            'name' => 'Colegio Master Creado',
        ]);
        $storeResponse->assertStatus(201);
        $this->assertDatabaseHas('institutions', ['name' => 'Colegio Master Creado']);

        // update: puede actualizar cualquiera
        $updateResponse = $this->putJson("/api/institutions/{$institutionA->id}", [
            'name' => 'Colegio A Nombre Maestro',
        ]);
        $updateResponse->assertStatus(200);
        $this->assertEquals('Colegio A Nombre Maestro', $institutionA->fresh()->name);

        // toggle: puede alternar cualquiera
        $toggleResponse = $this->patchJson("/api/institutions/{$institutionB->id}/toggle");
        $toggleResponse->assertStatus(200);
        $this->assertFalse((bool) $institutionB->fresh()->is_active);

        // destroy: puede eliminar institución sin años académicos
        $institutionEmpty = Institution::create(['name' => 'Colegio Vacio', 'is_active' => true]);
        $deleteResponse = $this->deleteJson("/api/institutions/{$institutionEmpty->id}");
        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('institutions', ['id' => $institutionEmpty->id]);
    }
}
