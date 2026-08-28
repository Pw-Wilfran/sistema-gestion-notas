<?php

namespace Tests\Feature\Api;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Generar datos base mínimos
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    public function test_user_can_login_with_valid_credentials()
    {
        $institution = Institution::create([
            'name' => 'Colegio Test',
            'nit' => '123456789-0',
            'dane_code' => '123456789012',
            'email' => 'admin@test.com',
            'is_active' => true
        ]);
        
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'username' => 'admin_test',
            'password_hash' => Hash::make('password123'),
            'is_active' => true,
        ]);
        
        // Los seeders ya debieron haber insertado roles. Le asignamos uno al usuario directamente en la tabla pivote o mediante el factory si existiera.
        // Pero para esta prueba, vamos a simular que el usuario tiene un rol asignando en la base de datos.
        \Illuminate\Support\Facades\DB::table('role_users')->insert([
            'role_id' => \App\Models\Role::firstOrCreate(['name' => 'ADMINISTRADOR'])->id,
            'user_id' => $user->id,
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'admin_test',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'full_name',
                    'first_name',
                    'last_name',
                    'email',
                    'roles'
                ],
                'token'
            ]);
            
        $this->assertEquals('admin_test', $user->username);
    }

    public function test_user_cannot_login_with_invalid_credentials()
    {
        $response = $this->postJson('/api/login', [
            'login' => 'nonexistent',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422);
    }
}
