<?php

namespace Tests\Feature\Api;

use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentGuardianSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function createAdmin(?int $institutionId = null): User
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);
        $role = Role::where('name', 'ADMINISTRADOR')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);
        return $user;
    }

    private function createStudent(int $institutionId): array
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);
        $role = Role::where('name', 'ESTUDIANTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);

        $student = Student::factory()->create([
            'user_id' => $user->id,
            'institution_id' => $institutionId,
        ]);

        return [$user, $student];
    }

    private function createGuardian(int $institutionId): array
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);
        $role = Role::where('name', 'ACUDIENTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);

        $guardian = Guardian::factory()->create([
            'user_id' => $user->id,
            'institution_id' => $institutionId,
        ]);

        return [$user, $guardian];
    }

    private function createDocente(int $institutionId): User
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active' => true,
        ]);
        $role = Role::where('name', 'DOCENTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);
        return $user;
    }

    // ==========================================
    // STUDENT: AUTORIZACIÓN POR ROL
    // ==========================================

    public function test_docente_cannot_perform_student_administrative_operations(): void
    {
        $inst = Institution::factory()->create();
        $docente = $this->createDocente($inst->id);
        [, $student] = $this->createStudent($inst->id);

        $this->actingAs($docente, 'sanctum');

        $this->getJson('/api/students')->assertStatus(403);
        $this->getJson("/api/students/{$student->id}")->assertStatus(403);
        $this->postJson('/api/students', ['first_name' => 'X'])->assertStatus(403);
        $this->putJson("/api/students/{$student->id}", ['first_name' => 'X'])->assertStatus(403);
        $this->patchJson("/api/students/{$student->id}/toggle")->assertStatus(403);
        $this->putJson("/api/students/{$student->id}/guardians", ['guardians' => []])->assertStatus(403);
    }

    public function test_estudiante_cannot_perform_student_administrative_operations(): void
    {
        $inst = Institution::factory()->create();
        [$studentUser, $student] = $this->createStudent($inst->id);
        [, $otherStudent] = $this->createStudent($inst->id);

        $this->actingAs($studentUser, 'sanctum');

        $this->getJson('/api/students')->assertStatus(403);
        $this->postJson('/api/students', ['first_name' => 'X'])->assertStatus(403);
        $this->putJson("/api/students/{$otherStudent->id}", ['first_name' => 'X'])->assertStatus(403);
        $this->patchJson("/api/students/{$otherStudent->id}/toggle")->assertStatus(403);
        $this->putJson("/api/students/{$otherStudent->id}/guardians", ['guardians' => []])->assertStatus(403);
    }

    public function test_acudiente_cannot_perform_student_administrative_operations(): void
    {
        $inst = Institution::factory()->create();
        [$guardianUser] = $this->createGuardian($inst->id);
        [, $student] = $this->createStudent($inst->id);

        $this->actingAs($guardianUser, 'sanctum');

        $this->getJson('/api/students')->assertStatus(403);
        $this->postJson('/api/students', ['first_name' => 'X'])->assertStatus(403);
        $this->putJson("/api/students/{$student->id}", ['first_name' => 'X'])->assertStatus(403);
        $this->patchJson("/api/students/{$student->id}/toggle")->assertStatus(403);
        $this->putJson("/api/students/{$student->id}/guardians", ['guardians' => []])->assertStatus(403);
    }

    // ==========================================
    // STUDENT: OPERACIONES LEGÍTIMAS Y MULTI-TENANT
    // ==========================================

    public function test_admin_a_can_operate_on_students_of_institution_a(): void
    {
        $instA = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $studentA] = $this->createStudent($instA->id);

        $this->actingAs($adminA, 'sanctum');

        // index
        $this->getJson('/api/students')->assertStatus(200);

        // show
        $this->getJson("/api/students/{$studentA->id}")->assertStatus(200);

        // store
        $storeRes = $this->postJson('/api/students', [
            'first_name' => 'Nuevo',
            'last_name' => 'Alumno',
            'email' => 'nuevo.alumno@test.com',
            'username' => 'nuevo_alumno',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => 'DOC112233',
            'is_active' => true,
        ]);
        $storeRes->assertStatus(201);

        // update
        $updateRes = $this->putJson("/api/students/{$studentA->id}", [
            'first_name' => 'Alumno Modificado',
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals('Alumno Modificado', $studentA->fresh()->user->first_name);

        // toggle
        $toggleRes = $this->patchJson("/api/students/{$studentA->id}/toggle");
        $toggleRes->assertStatus(200);
        $this->assertFalse((bool) $studentA->fresh()->is_active);
    }

    public function test_admin_a_accessing_student_b_returns_404(): void
    {
        $instA = Institution::factory()->create();
        $instB = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $studentB] = $this->createStudent($instB->id);

        $this->actingAs($adminA, 'sanctum');

        $this->getJson("/api/students/{$studentB->id}")->assertStatus(404);
        $this->putJson("/api/students/{$studentB->id}", ['first_name' => 'Hack'])->assertStatus(404);
        $this->patchJson("/api/students/{$studentB->id}/toggle")->assertStatus(404);
        $this->putJson("/api/students/{$studentB->id}/guardians", ['guardians' => []])->assertStatus(404);
    }

    public function test_estudiante_can_only_view_own_profile(): void
    {
        $inst = Institution::factory()->create();
        [$studentUser1, $student1] = $this->createStudent($inst->id);
        [, $student2] = $this->createStudent($inst->id);

        $this->actingAs($studentUser1, 'sanctum');

        // Propio perfil: 200
        $this->getJson("/api/students/{$student1->id}")->assertStatus(200);

        // Perfil ajeno: 403
        $this->getJson("/api/students/{$student2->id}")->assertStatus(403);
    }

    public function test_acudiente_can_only_view_linked_students(): void
    {
        $inst = Institution::factory()->create();
        [$guardianUser, $guardian] = $this->createGuardian($inst->id);
        [, $linkedStudent] = $this->createStudent($inst->id);
        [, $unlinkedStudent] = $this->createStudent($inst->id);

        // Asociar linkedStudent al guardian
        DB::table('student_guardians')->insert([
            'student_id' => $linkedStudent->id,
            'guardian_id' => $guardian->id,
            'is_primary' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($guardianUser, 'sanctum');

        // Estudiante vinculado: 200
        $this->getJson("/api/students/{$linkedStudent->id}")->assertStatus(200);

        // Estudiante no vinculado: 403
        $this->getJson("/api/students/{$unlinkedStudent->id}")->assertStatus(403);
    }

    // ==========================================
    // GUARDIAN: AUTORIZACIÓN POR ROL
    // ==========================================

    public function test_docente_cannot_perform_guardian_operations(): void
    {
        $inst = Institution::factory()->create();
        $docente = $this->createDocente($inst->id);
        [, $guardian] = $this->createGuardian($inst->id);

        $this->actingAs($docente, 'sanctum');

        $this->getJson('/api/guardians')->assertStatus(403);
        $this->postJson('/api/guardians', ['first_name' => 'X'])->assertStatus(403);
        $this->getJson("/api/guardians/{$guardian->id}")->assertStatus(403);
        $this->putJson("/api/guardians/{$guardian->id}", ['first_name' => 'X'])->assertStatus(403);
        $this->deleteJson("/api/guardians/{$guardian->id}")->assertStatus(403);
    }

    public function test_estudiante_cannot_perform_guardian_operations(): void
    {
        $inst = Institution::factory()->create();
        [$studentUser] = $this->createStudent($inst->id);
        [, $guardian] = $this->createGuardian($inst->id);

        $this->actingAs($studentUser, 'sanctum');

        $this->getJson('/api/guardians')->assertStatus(403);
        $this->postJson('/api/guardians', ['first_name' => 'X'])->assertStatus(403);
        $this->getJson("/api/guardians/{$guardian->id}")->assertStatus(403);
        $this->putJson("/api/guardians/{$guardian->id}", ['first_name' => 'X'])->assertStatus(403);
        $this->deleteJson("/api/guardians/{$guardian->id}")->assertStatus(403);
    }

    public function test_acudiente_cannot_administer_other_guardians_but_can_view_own_profile(): void
    {
        $inst = Institution::factory()->create();
        [$guardianUser1, $guardian1] = $this->createGuardian($inst->id);
        [, $guardian2] = $this->createGuardian($inst->id);

        $this->actingAs($guardianUser1, 'sanctum');

        // No puede listar todos
        $this->getJson('/api/guardians')->assertStatus(403);
        // No puede crear
        $this->postJson('/api/guardians', ['first_name' => 'X'])->assertStatus(403);
        // No puede modificar
        $this->putJson("/api/guardians/{$guardian1->id}", ['first_name' => 'X'])->assertStatus(403);
        // No puede eliminar
        $this->deleteJson("/api/guardians/{$guardian1->id}")->assertStatus(403);

        // Puede consultar su propio perfil
        $this->getJson("/api/guardians/{$guardian1->id}")->assertStatus(200);

        // No puede consultar el perfil de otro acudiente
        $this->getJson("/api/guardians/{$guardian2->id}")->assertStatus(403);
    }

    public function test_admin_a_can_operate_on_guardians_of_institution_a(): void
    {
        $instA = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $guardianA] = $this->createGuardian($instA->id);

        $this->actingAs($adminA, 'sanctum');

        $this->getJson('/api/guardians')->assertStatus(200);
        $this->getJson("/api/guardians/{$guardianA->id}")->assertStatus(200);

        $storeRes = $this->postJson('/api/guardians', [
            'first_name' => 'Nuevo',
            'last_name' => 'Acudiente',
            'email' => 'nuevo.acudiente@test.com',
            'username' => 'nuevo_acudiente',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => 'GUA998877',
            'relationship' => 'Padre',
            'is_active' => true,
        ]);
        $storeRes->assertStatus(201);

        $updateRes = $this->putJson("/api/guardians/{$guardianA->id}", [
            'relationship' => 'Madre',
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals('Madre', $guardianA->fresh()->relationship);
    }

    public function test_admin_a_accessing_guardian_b_returns_404(): void
    {
        $instA = Institution::factory()->create();
        $instB = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $guardianB] = $this->createGuardian($instB->id);

        $this->actingAs($adminA, 'sanctum');

        $this->getJson("/api/guardians/{$guardianB->id}")->assertStatus(404);
        $this->putJson("/api/guardians/{$guardianB->id}", ['relationship' => 'Tío'])->assertStatus(404);
        $this->deleteJson("/api/guardians/{$guardianB->id}")->assertStatus(404);
    }

    // ==========================================
    // CROSS-TENANT SYNC GUARDIANS
    // ==========================================

    public function test_cross_tenant_sync_guardians_is_rejected_with_422(): void
    {
        $instA = Institution::factory()->create();
        $instB = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $studentA] = $this->createStudent($instA->id);
        [, $guardianB] = $this->createGuardian($instB->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->putJson("/api/students/{$studentA->id}/guardians", [
            'guardians' => [
                ['id' => $guardianB->id, 'is_primary' => true],
            ],
        ]);

        $response->assertStatus(422);

        // Asegurar que NO se creó ningún registro en student_guardians
        $this->assertDatabaseMissing('student_guardians', [
            'student_id' => $studentA->id,
            'guardian_id' => $guardianB->id,
        ]);
    }

    public function test_same_tenant_sync_guardians_succeeds(): void
    {
        $instA = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [, $studentA] = $this->createStudent($instA->id);
        [, $guardianA] = $this->createGuardian($instA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->putJson("/api/students/{$studentA->id}/guardians", [
            'guardians' => [
                ['id' => $guardianA->id, 'is_primary' => true],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $studentA->id,
            'guardian_id' => $guardianA->id,
            'is_primary' => true,
        ]);
    }

    // ==========================================
    // GUARDIAN DELETE: INTEGRIDAD REFERENCIAL
    // ==========================================

    public function test_guardian_delete_fails_with_422_if_has_students(): void
    {
        $instA = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [$guardianUser, $guardianA] = $this->createGuardian($instA->id);
        [, $studentA] = $this->createStudent($instA->id);

        // Asociar estudiante
        DB::table('student_guardians')->insert([
            'student_id' => $studentA->id,
            'guardian_id' => $guardianA->id,
            'is_primary' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->deleteJson("/api/guardians/{$guardianA->id}");

        $response->assertStatus(422);

        // El guardian y el user siguen existiendo
        $this->assertDatabaseHas('guardians', ['id' => $guardianA->id]);
        $this->assertDatabaseHas('users', ['id' => $guardianUser->id]);
    }

    public function test_guardian_delete_succeeds_if_has_no_students(): void
    {
        $instA = Institution::factory()->create();
        $adminA = $this->createAdmin($instA->id);
        [$guardianUser, $guardianA] = $this->createGuardian($instA->id);

        $this->actingAs($adminA, 'sanctum');

        $response = $this->deleteJson("/api/guardians/{$guardianA->id}");

        $response->assertStatus(200);

        // Guardian y usuario fueron eliminados
        $this->assertDatabaseMissing('guardians', ['id' => $guardianA->id]);
        $this->assertDatabaseMissing('users', ['id' => $guardianUser->id]);
    }

    // ==========================================
    // SUPERADMIN SIMULADO (institution_id === null)
    // ==========================================

    public function test_simulated_superadmin_can_perform_global_operations(): void
    {
        $instA = Institution::factory()->create();
        $instB = Institution::factory()->create();
        $superAdmin = $this->createAdmin(null);
        [, $studentA] = $this->createStudent($instA->id);
        [, $guardianA] = $this->createGuardian($instA->id);
        [, $guardianB] = $this->createGuardian($instB->id);

        $this->actingAs($superAdmin, 'sanctum');

        // Puede listar todos los estudiantes y acudientes
        $this->getJson('/api/students')->assertStatus(200);
        $this->getJson('/api/guardians')->assertStatus(200);

        // Puede ver estudiantes de A y B
        $this->getJson("/api/students/{$studentA->id}")->assertStatus(200);

        // Puede ver acudientes de A y B
        $this->getJson("/api/guardians/{$guardianA->id}")->assertStatus(200);
        $this->getJson("/api/guardians/{$guardianB->id}")->assertStatus(200);

        // Puede sincronizar acudientes del mismo colegio
        $syncRes = $this->putJson("/api/students/{$studentA->id}/guardians", [
            'guardians' => [
                ['id' => $guardianA->id, 'is_primary' => true],
            ],
        ]);
        $syncRes->assertStatus(200);

        // Superadmin tampoco puede forzar cross-tenant sync (Student A + Guardian B)
        $crossSyncRes = $this->putJson("/api/students/{$studentA->id}/guardians", [
            'guardians' => [
                ['id' => $guardianB->id, 'is_primary' => true],
            ],
        ]);
        $crossSyncRes->assertStatus(422);
    }
}
