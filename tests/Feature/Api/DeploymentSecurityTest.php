<?php

namespace Tests\Feature\Api;

use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DeploymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api');
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function validPayload(): array
    {
        return [
            'first_name'            => 'Rector',
            'last_name'             => 'Prueba',
            'email'                 => 'rector@seguridad.edu.co',
            'username'              => 'rector_seguridad',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'      => 'Colegio de Seguridad',
            'institution_email'     => 'contacto@seguridad.edu.co',
            'institution_phone'     => '3001234567',
        ];
    }

    /**
     * 1. Registro rechazado cuando está deshabilitado.
     */
    public function test_registration_rejected_when_disabled(): void
    {
        config([
            'registration.allow_tenant_registration' => false,
            'registration.tenant_registration_secret' => 'secreto-valido-123',
        ]);

        $response = $this->withHeader('X-Registration-Secret', 'secreto-valido-123')
            ->postJson('/api/register-tenant', $this->validPayload());

        $response->assertStatus(403);
        $this->assertEquals(0, Institution::count());
    }

    /**
     * 2. Registro rechazado cuando está habilitado pero falta el secreto en configuración.
     */
    public function test_registration_rejected_when_enabled_but_secret_not_configured(): void
    {
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => null,
        ]);

        $response = $this->withHeader('X-Registration-Secret', 'algun-secreto')
            ->postJson('/api/register-tenant', $this->validPayload());

        $response->assertStatus(403);
        $this->assertEquals(0, Institution::count());
    }

    /**
     * 3. Registro rechazado con secreto incorrecto o ausente en el request.
     */
    public function test_registration_rejected_with_invalid_or_missing_secret_header(): void
    {
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => 'secreto-oficial-2026',
            'registration.tenant_registration_auto_close' => false,
        ]);

        // Sin encabezado
        $resNoHeader = $this->postJson('/api/register-tenant', $this->validPayload());
        $resNoHeader->assertStatus(403);

        // Con encabezado incorrecto
        $resWrongHeader = $this->withHeader('X-Registration-Secret', 'secreto-falso')
            ->postJson('/api/register-tenant', $this->validPayload());
        $resWrongHeader->assertStatus(403);

        $this->assertEquals(0, Institution::count());
    }

    /**
     * 4. Registro inicial autorizado con secreto válido y autocierre deshabilitado.
     */
    public function test_registration_authorized_with_valid_secret(): void
    {
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => 'secreto-oficial-2026',
            'registration.tenant_registration_auto_close' => false,
        ]);

        $response = $this->withHeader('X-Registration-Secret', 'secreto-oficial-2026')
            ->postJson('/api/register-tenant', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'full_name', 'email', 'roles'],
                'token',
            ]);

        $this->assertDatabaseHas('institutions', [
            'name' => 'Colegio de Seguridad',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'rector@seguridad.edu.co',
        ]);
    }

    /**
     * 5. Autocierre cuando ya existe una institución en el sistema.
     */
    public function test_registration_auto_close_rejects_second_institution(): void
    {
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => 'secreto-oficial-2026',
            'registration.tenant_registration_auto_close' => true,
        ]);

        // Crear una institución previa
        Institution::create([
            'name'          => 'Institución Previa',
            'official_name' => 'Institución Previa',
            'is_active'     => true,
        ]);

        $response = $this->withHeader('X-Registration-Secret', 'secreto-oficial-2026')
            ->postJson('/api/register-tenant', $this->validPayload());

        $response->assertStatus(403);
        $this->assertEquals(1, Institution::count());
    }

    /**
     * 6. Rechazo de creación de instituciones por usuarios sin autorización (InstitutionPolicy).
     */
    public function test_regular_admin_of_institution_cannot_create_another_institution(): void
    {
        $inst = Institution::create([
            'name'          => 'Institución Alpha',
            'official_name' => 'Institución Alpha',
            'is_active'     => true,
        ]);

        $user = User::factory()->create([
            'institution_id' => $inst->id,
            'is_active'      => true,
        ]);
        $adminRole = Role::firstOrCreate(['name' => 'ADMINISTRADOR']);
        $user->roles()->attach($adminRole->id);

        // Un admin ligado a una institución no puede crear otra vía /api/institutions
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/institutions', [
                'name'          => 'Institución Beta No Autorizada',
                'official_name' => 'Institución Beta No Autorizada',
            ]);

        $response->assertStatus(403);
    }

    /**
     * 7. CORS para origen autorizado y origen no autorizado.
     */
    public function test_cors_headers_match_configured_frontend_url(): void
    {
        config([
            'cors.allowed_origins' => ['http://localhost:4200', 'https://sistema-notas.pages.dev'],
        ]);

        // 7a. Origen autorizado en solicitud preflight (OPTIONS)
        $allowedResponse = $this->withHeaders([
            'Origin'                         => 'https://sistema-notas.pages.dev',
            'Access-Control-Request-Method'  => 'POST',
            'Access-Control-Request-Headers' => 'Authorization,Content-Type',
        ])->optionsJson('/api/login');

        $allowedResponse->assertHeader('Access-Control-Allow-Origin', 'https://sistema-notas.pages.dev');

        // 7b. Origen no autorizado en solicitud preflight
        $disallowedResponse = $this->withHeaders([
            'Origin'                         => 'https://sitio-malicioso.com',
            'Access-Control-Request-Method'  => 'POST',
            'Access-Control-Request-Headers' => 'Authorization,Content-Type',
        ])->optionsJson('/api/login');

        $this->assertNotEquals('https://sitio-malicioso.com', $disallowedResponse->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($disallowedResponse->headers->get('Access-Control-Allow-Origin'));
    }

    /**
     * 8. Límite de solicitudes en inicio de sesión (throttle:5,1).
     */
    public function test_rate_limiting_on_login_endpoint(): void
    {
        // 5 solicitudes fallidas permitidas
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/login', [
                'login'    => 'usuario_inexistente',
                'password' => 'clave_erronea',
            ]);
            $this->assertNotEquals(429, $response->status(), "El intento {$i} no debió ser bloqueado.");
        }

        // El 6º intento debe ser bloqueado con 429 Too Many Requests
        $blockedResponse = $this->postJson('/api/login', [
            'login'    => 'usuario_inexistente',
            'password' => 'clave_erronea',
        ]);
        $blockedResponse->assertStatus(429);
    }

    /**
     * 9. Límite de solicitudes en registro de instituciones (throttle:3,1).
     */
    public function test_rate_limiting_on_registration_endpoint(): void
    {
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => 'secreto-test',
            'registration.tenant_registration_auto_close' => false,
        ]);

        // 3 solicitudes permitidas
        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeader('X-Registration-Secret', 'secreto-test')
                ->postJson('/api/register-tenant', []); // Datos incompletos disparan 422, pero consumen cuota
            $this->assertNotEquals(429, $response->status(), "El intento {$i} no debió ser bloqueado.");
        }

        // El 4º intento debe ser bloqueado con 429
        $blockedResponse = $this->withHeader('X-Registration-Secret', 'secreto-test')
            ->postJson('/api/register-tenant', []);
        $blockedResponse->assertStatus(429);
    }

    /**
     * 10. Conservación de autenticación Bearer y estructura de respuesta.
     */
    public function test_bearer_token_authentication_flow_is_preserved(): void
    {
        $inst = Institution::create([
            'name'          => 'Colegio Test',
            'official_name' => 'Colegio Test',
            'is_active'     => true,
        ]);

        $user = User::factory()->create([
            'institution_id' => $inst->id,
            'username'       => 'test_user_bearer',
            'password_hash'  => Hash::make('password123'),
            'is_active'      => true,
        ]);
        $adminRole = Role::firstOrCreate(['name' => 'ADMINISTRADOR']);
        $user->roles()->attach($adminRole->id);

        $loginResponse = $this->postJson('/api/login', [
            'login'    => 'test_user_bearer',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200);
        $token = $loginResponse->json('token');
        $this->assertNotEmpty($token);

        // Validar /api/me con Bearer Token
        $meResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('email', $user->email)
            ->assertJsonPath('id', $user->id);
    }
}
