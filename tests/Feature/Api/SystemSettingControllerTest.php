<?php

namespace Tests\Feature\Api;

use App\Models\Institution;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    public function test_tenant_only_accesses_own_settings()
    {
        $institution1 = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $institution2 = Institution::create(['name' => 'Colegio 2', 'is_active' => true]);

        SystemSetting::create(['institution_id' => $institution1->id, 'key' => 'current_academic_year_id', 'value' => '100']);
        SystemSetting::create(['institution_id' => $institution2->id, 'key' => 'current_academic_year_id', 'value' => '200']);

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

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/system-settings/key/current_academic_year_id');

        $response->assertStatus(200);
        $this->assertEquals('200', $response->json('data.value'));
    }
}
