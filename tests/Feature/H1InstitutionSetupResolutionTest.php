<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

class H1InstitutionSetupResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'registration.allow_tenant_registration' => true,
            'registration.tenant_registration_secret' => 'test-secret',
            'registration.tenant_registration_auto_close' => false,
        ]);
        $this->withHeader('X-Registration-Secret', 'test-secret');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    /**
     * Caso 1: Al registrar una nueva institución, se aprovisionan los datos base pero CERO períodos.
     */
    public function test_new_institution_registration_creates_base_data_with_zero_periods(): void
    {
        $payload = [
            'first_name'        => 'Carlos',
            'last_name'         => 'Rojas',
            'email'             => 'admin@colegionuevo.edu.co',
            'username'          => 'carlos_admin',
            'password'          => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'  => 'Liceo Nuevo Horizonte',
            'institution_email' => 'contacto@colegionuevo.edu.co',
            'institution_phone' => '3001234567',
        ];

        $response = $this->postJson('/api/register-tenant', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'full_name', 'email', 'roles'],
                'token',
            ]);

        // 1. Institución creada
        $institution = Institution::where('name', 'Liceo Nuevo Horizonte')->first();
        $this->assertNotNull($institution);
        $this->assertTrue($institution->is_active);

        // 2. Admin creado con rol ADMINISTRADOR
        $user = User::where('email', 'admin@colegionuevo.edu.co')->first();
        $this->assertNotNull($user);
        $this->assertEquals($institution->id, $user->institution_id);
        $this->assertTrue($user->hasRole('ADMINISTRADOR'));

        // 3. GradingSystem creado (0 - 5, passing 3.0)
        $gradingSystem = GradingSystem::where('institution_id', $institution->id)->first();
        $this->assertNotNull($gradingSystem);
        $this->assertEquals('Escala 0-5', $gradingSystem->name);
        $this->assertEquals(0.00, (float) $gradingSystem->min_value);
        $this->assertEquals(5.00, (float) $gradingSystem->max_value);
        $this->assertEquals(3.00, (float) $gradingSystem->passing_score);
        $this->assertTrue($gradingSystem->is_active);

        // 4. 4 GradingScales creadas
        $scales = GradingScale::where('institution_id', $institution->id)
            ->where('grading_system_id', $gradingSystem->id)
            ->get();
        $this->assertCount(4, $scales);
        $this->assertTrue($scales->contains('name', 'Superior'));
        $this->assertTrue($scales->contains('name', 'Alto'));
        $this->assertTrue($scales->contains('name', 'Básico'));
        $this->assertTrue($scales->contains('name', 'Bajo'));

        // 5. AcademicYear creado (ACTIVE)
        $academicYear = AcademicYear::where('institution_id', $institution->id)->first();
        $this->assertNotNull($academicYear);
        $this->assertEquals(date('Y'), $academicYear->year);
        $this->assertEquals('ACTIVE', $academicYear->status);
        $this->assertTrue($academicYear->is_active);
        $this->assertEquals($gradingSystem->id, $academicYear->grading_system_id);

        // 6. SystemSetting configurado
        $setting = SystemSetting::where('institution_id', $institution->id)
            ->where('key', 'current_academic_year_id')
            ->first();
        $this->assertNotNull($setting);
        $this->assertEquals($academicYear->id, $setting->value);

        // 7. CRÍTICO H1: Cero períodos creados automáticamente
        $periodsCount = Period::where('institution_id', $institution->id)
            ->where('academic_year_id', $academicYear->id)
            ->count();
        $this->assertEquals(0, $periodsCount, 'La institución nueva debe tener exactamente 0 períodos creados.');
    }

    /**
     * Caso 2: El administrador puede configurar una estructura de 2 Semestres (50% - 50%) con fechas personalizadas.
     */
    public function test_administrator_can_configure_two_semesters_with_custom_dates(): void
    {
        // Registrar institución
        $this->postJson('/api/register-tenant', [
            'first_name'        => 'Directora',
            'last_name'         => 'Acosta',
            'email'             => 'directora@semestral.edu.co',
            'username'          => 'directora_semestral',
            'password'          => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'  => 'Instituto Semestral',
            'institution_email' => 'info@semestral.edu.co',
        ])->assertStatus(201);

        $institution = Institution::where('name', 'Instituto Semestral')->first();
        $user = User::where('email', 'directora@semestral.edu.co')->first();
        $academicYear = AcademicYear::where('institution_id', $institution->id)->first();
        $currentYear = date('Y');

        // Autenticar como Administrador
        // 1. Crear Semestre 1 (50%, Febrero a Junio)
        $res1 = $this->actingAs($user, 'sanctum')
            ->postJson("/api/academic-years/{$academicYear->id}/periods", [
                'number'     => 1,
                'name'       => 'Primer Semestre',
                'percentage' => 50,
                'start_date' => "{$currentYear}-02-01",
                'end_date'   => "{$currentYear}-06-30",
            ]);
        $res1->assertStatus(201)
            ->assertJsonPath('name', 'Primer Semestre')
            ->assertJsonPath('percentage', 50);

        // 2. Crear Semestre 2 (50%, Julio a Noviembre)
        $res2 = $this->actingAs($user, 'sanctum')
            ->postJson("/api/academic-years/{$academicYear->id}/periods", [
                'number'     => 2,
                'name'       => 'Segundo Semestre',
                'percentage' => 50,
                'start_date' => "{$currentYear}-07-15",
                'end_date'   => "{$currentYear}-11-30",
            ]);
        $res2->assertStatus(201)
            ->assertJsonPath('name', 'Segundo Semestre')
            ->assertJsonPath('percentage', 50);

        // 3. Consultar listado de períodos
        $listRes = $this->actingAs($user, 'sanctum')
            ->getJson("/api/academic-years/{$academicYear->id}/periods");
        $listRes->assertStatus(200)
            ->assertJsonPath('summary.total_periods', 2)
            ->assertJsonPath('summary.total_percentage', 100);

        // 4. Activar Semestre 1
        $p1 = Period::where('academic_year_id', $academicYear->id)->where('number', 1)->first();
        $actRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/periods/{$p1->id}/activate");
        $actRes->assertStatus(200);
        $this->assertEquals('ACTIVE', $p1->fresh()->status);
    }

    /**
     * Caso 3: El sistema permite configurar el sistema de calificación (H2 compatible).
     */
    public function test_grading_system_can_be_customized_for_new_institution(): void
    {
        $this->postJson('/api/register-tenant', [
            'first_name'        => 'Rector',
            'last_name'         => 'Gomez',
            'email'             => 'rector@decimo.edu.co',
            'username'          => 'rector_decimo',
            'password'          => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'  => 'Colegio Escala Diez',
            'institution_email' => 'rector@decimo.edu.co',
            'institution_phone' => '3009876543',
        ])->assertStatus(201);

        $institution = Institution::where('name', 'Colegio Escala Diez')->first();
        $user = User::where('email', 'rector@decimo.edu.co')->first();
        $gradingSystem = GradingSystem::where('institution_id', $institution->id)->first();

        // Actualizar escala a 0 - 10 con aprobación en 6.0
        $updateRes = $this->actingAs($user, 'sanctum')
            ->putJson("/api/grading-systems/{$gradingSystem->id}", [
                'name'          => 'Escala Nacional 0-10',
                'type'          => 'QUANTITATIVE',
                'min_value'     => 0,
                'max_value'     => 10,
                'passing_score' => 6.0,
                'decimal_places'=> 1,
            ]);

        $updateRes->assertStatus(200);
        $this->assertEquals(10.00, (float) $gradingSystem->fresh()->max_value);
        $this->assertEquals(6.00, (float) $gradingSystem->fresh()->passing_score);
    }

    /**
     * Caso 4: Aislamiento multitenant - Usuario de Tenant B no puede manipular períodos de Tenant A.
     */
    public function test_multitenant_isolation_on_period_management(): void
    {
        // Registrar Tenant A
        $this->postJson('/api/register-tenant', [
            'first_name'        => 'AdminA',
            'last_name'         => 'A',
            'email'             => 'admina@tenanta.com',
            'username'          => 'admin_a',
            'password'          => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'  => 'Tenant A',
            'institution_email' => 'admina@tenanta.com',
            'institution_phone' => '1111111111',
        ])->assertStatus(201);
        $instA = Institution::where('name', 'Tenant A')->first();
        $userA = User::where('email', 'admina@tenanta.com')->first();
        $yearA = AcademicYear::where('institution_id', $instA->id)->first();

        // Registrar Tenant B
        $this->postJson('/api/register-tenant', [
            'first_name'        => 'AdminB',
            'last_name'         => 'B',
            'email'             => 'adminb@tenantb.com',
            'username'          => 'admin_b',
            'password'          => 'Password123!',
            'password_confirmation' => 'Password123!',
            'institution_name'  => 'Tenant B',
            'institution_email' => 'adminb@tenantb.com',
            'institution_phone' => '2222222222',
        ])->assertStatus(201);
        $userB = User::where('email', 'adminb@tenantb.com')->first();

        // Admin A crea Período 1 en Year A
        $currentYear = date('Y');
        $resA = $this->actingAs($userA, 'sanctum')
            ->postJson("/api/academic-years/{$yearA->id}/periods", [
                'number'     => 1,
                'name'       => 'Periodo A1',
                'percentage' => 50,
                'start_date' => "{$currentYear}-01-15",
                'end_date'   => "{$currentYear}-06-15",
            ]);
        $resA->assertStatus(201);
        $periodAId = $resA->json('id');

        // Admin B intenta consultar períodos del Year de Tenant A -> Debe fallar (404 Not Found)
        $this->actingAs($userB, 'sanctum')
            ->getJson("/api/academic-years/{$yearA->id}/periods")
            ->assertStatus(404);

        // Admin B intenta modificar período de Tenant A -> Debe fallar (404 Not Found)
        $this->actingAs($userB, 'sanctum')
            ->putJson("/api/periods/{$periodAId}", [
                'name' => 'Intento Intruso',
            ])
            ->assertStatus(404);
    }
}
