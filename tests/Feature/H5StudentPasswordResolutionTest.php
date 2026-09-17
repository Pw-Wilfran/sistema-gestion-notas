<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class H5StudentPasswordResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected User $adminUser;
    protected User $studentUser;
    protected Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Colegio H5 Test',
            'is_active' => true,
        ]);

        // Crear Admin
        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'email'          => 'admin@h5test.edu.co',
            'is_active'      => true,
        ]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        DB::table('role_users')->insert(['role_id' => $adminRole->id, 'user_id' => $this->adminUser->id]);

        // Crear Estudiante con contraseña inicial conocida
        $this->studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'username'       => 'estudiante_h5',
            'email'          => 'estudiante@h5test.edu.co',
            'password_hash'  => Hash::make('PasswordInicial123!'),
            'is_active'      => true,
        ]);
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        DB::table('role_users')->insert(['role_id' => $studentRole->id, 'user_id' => $this->studentUser->id]);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => 'DOC-H5-100',
            'is_active'      => true,
        ]);
    }

    /**
     * 1. Cambio de contraseña válido: actualiza la contraseña y permite login con la nueva.
     */
    public function test_valid_password_change_updates_password_hash(): void
    {
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'NuevaPassword456!',
                'password_confirmation' => 'NuevaPassword456!',
            ]);

        $response->assertStatus(200);

        $freshUser = $this->studentUser->fresh();
        $this->assertTrue(Hash::check('NuevaPassword456!', $freshUser->password_hash));
        $this->assertFalse(Hash::check('PasswordInicial123!', $freshUser->password_hash));
    }

    /**
     * 2. Contraseña inválida (< 8 caracteres) es rechazada con 422.
     */
    public function test_short_password_is_rejected(): void
    {
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => '1234567',
                'password_confirmation' => '1234567',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // Contraseña anterior permanece intacta
        $this->assertTrue(Hash::check('PasswordInicial123!', $this->studentUser->fresh()->password_hash));
    }

    /**
     * 3. Confirmación de contraseña incorrecta es rechazada con 422.
     */
    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'PasswordValida123!',
                'password_confirmation' => 'NoCoincide123!',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // Contraseña anterior permanece intacta
        $this->assertTrue(Hash::check('PasswordInicial123!', $this->studentUser->fresh()->password_hash));
    }

    /**
     * 4. Contraseña almacenada mediante hashing (no se almacena texto plano en BD).
     */
    public function test_password_is_stored_hashed_never_plain_text(): void
    {
        $plainPassword = 'MiPasswordSegura999!';

        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => $plainPassword,
                'password_confirmation' => $plainPassword,
            ])
            ->assertStatus(200);

        $rawPasswordHash = DB::table('users')->where('id', $this->studentUser->id)->value('password_hash');
        $this->assertNotEquals($plainPassword, $rawPasswordHash);
        $this->assertTrue(Hash::check($plainPassword, $rawPasswordHash));
    }

    /**
     * 5. Contraseña nunca aparece en la respuesta API ni en el Resource.
     */
    public function test_password_is_never_exposed_in_api_response(): void
    {
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'SeguraPassword888!',
                'password_confirmation' => 'SeguraPassword888!',
            ]);

        $response->assertStatus(200);

        $jsonString = $response->getContent();
        $this->assertStringNotContainsString('password_hash', $jsonString);
        $this->assertStringNotContainsString('SeguraPassword888!', $jsonString);
    }

    /**
     * 6. Usuario no autorizado (Docente, Estudiante, Acudiente) no puede cambiar la contraseña (403).
     */
    public function test_unauthorized_users_cannot_update_student_password(): void
    {
        // 6a. Docente
        $teacherUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $docenteRole = Role::where('name', 'DOCENTE')->first();
        DB::table('role_users')->insert(['role_id' => $docenteRole->id, 'user_id' => $teacherUser->id]);
        Teacher::create(['institution_id' => $this->institution->id, 'user_id' => $teacherUser->id, 'document' => 'T1', 'is_active' => true]);

        $this->actingAs($teacherUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'HackerPassword123!',
                'password_confirmation' => 'HackerPassword123!',
            ])
            ->assertStatus(403);

        // 6b. Otro estudiante
        $otherStudentUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        DB::table('role_users')->insert(['role_id' => $studentRole->id, 'user_id' => $otherStudentUser->id]);

        $this->actingAs($otherStudentUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'HackerPassword123!',
                'password_confirmation' => 'HackerPassword123!',
            ])
            ->assertStatus(403);

        // 6c. Acudiente
        $guardianUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $guardianRole = Role::where('name', 'ACUDIENTE')->first();
        DB::table('role_users')->insert(['role_id' => $guardianRole->id, 'user_id' => $guardianUser->id]);
        Guardian::create(['institution_id' => $this->institution->id, 'user_id' => $guardianUser->id, 'document' => 'G1', 'is_active' => true]);

        $this->actingAs($guardianUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'HackerPassword123!',
                'password_confirmation' => 'HackerPassword123!',
            ])
            ->assertStatus(403);
    }

    /**
     * 7. Intento cross-tenant es rechazado (404 por InstitutionScope).
     */
    public function test_cross_tenant_student_update_is_rejected(): void
    {
        $otherInstitution = Institution::create(['name' => 'Otro Colegio', 'is_active' => true]);
        $otherAdmin = User::factory()->create(['institution_id' => $otherInstitution->id, 'is_active' => true]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        DB::table('role_users')->insert(['role_id' => $adminRole->id, 'user_id' => $otherAdmin->id]);

        $this->actingAs($otherAdmin, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'password'              => 'CrossTenantPass123!',
                'password_confirmation' => 'CrossTenantPass123!',
            ])
            ->assertStatus(404);

        // La contraseña permanece intacta
        $this->assertTrue(Hash::check('PasswordInicial123!', $this->studentUser->fresh()->password_hash));
    }

    /**
     * 8. Actualización normal de datos (sin contraseña) funciona correctamente.
     */
    public function test_normal_student_profile_update_succeeds(): void
    {
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'first_name' => 'NombreModificado',
                'last_name'  => 'ApellidoModificado',
                'phone'      => '3119876543',
                'address'    => 'Calle 50 # 10-20',
            ]);

        $response->assertStatus(200);

        $freshUser = $this->studentUser->fresh();
        $this->assertEquals('NombreModificado', $freshUser->first_name);
        $this->assertEquals('ApellidoModificado', $freshUser->last_name);
        $this->assertEquals('3119876543', $this->student->fresh()->phone);
    }

    /**
     * 9. Actualización normal de datos sin contraseña no cambia accidentalmente la contraseña existente.
     */
    public function test_profile_update_without_password_preserves_existing_password(): void
    {
        $originalHash = $this->studentUser->password_hash;

        // Envío sin campos password
        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'first_name' => 'OtroNombre',
            ])
            ->assertStatus(200);

        $this->assertEquals($originalHash, $this->studentUser->fresh()->password_hash);
        $this->assertTrue(Hash::check('PasswordInicial123!', $this->studentUser->fresh()->password_hash));

        // Envío con password null
        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/students/{$this->student->id}", [
                'first_name' => 'TercerNombre',
                'password'   => null,
            ])
            ->assertStatus(200);

        $this->assertEquals($originalHash, $this->studentUser->fresh()->password_hash);
        $this->assertTrue(Hash::check('PasswordInicial123!', $this->studentUser->fresh()->password_hash));
    }
}
