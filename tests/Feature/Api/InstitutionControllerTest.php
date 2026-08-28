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

    public function test_tenant_admin_only_sees_their_own_institution()
    {
        // Crear dos instituciones distintas
        $institution1 = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $institution2 = Institution::create(['name' => 'Colegio 2', 'is_active' => true]);

        // Crear un usuario para el Colegio 2
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'institution_id' => $institution2->id,
            'is_active' => true,
        ]);
        
        $role = Role::firstOrCreate(['name' => 'ADMINISTRADOR']);
        DB::table('role_users')->insert([
            'role_id' => $role->id,
            'user_id' => $user->id,
        ]);

        // Autenticar como el admin del Colegio 2
        $this->actingAs($user, 'sanctum');

        // Hacer la petición GET a institutions
        $response = $this->getJson('/api/institutions');

        $response->assertStatus(200);
        
        // Debería ver EXACTAMENTE 1 institución (la suya)
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($institution2->id, $response->json('data.0.id'));
    }

    public function test_super_admin_sees_all_institutions()
    {
        $institution1 = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $institution2 = Institution::create(['name' => 'Colegio 2', 'is_active' => true]);

        // Un Super Admin tiene institution_id = null
        /** @var \App\Models\User $superAdmin */
        $superAdmin = User::factory()->create([
            'institution_id' => null,
            'is_active' => true,
        ]);
        
        $role = Role::firstOrCreate(['name' => 'ADMINISTRADOR']);
        DB::table('role_users')->insert([
            'role_id' => $role->id,
            'user_id' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin, 'sanctum');

        $response = $this->getJson('/api/institutions');

        $response->assertStatus(200);
        
        // Debería ver TODAS las instituciones (en este caso 2)
        $this->assertCount(2, $response->json('data'));
    }
}
