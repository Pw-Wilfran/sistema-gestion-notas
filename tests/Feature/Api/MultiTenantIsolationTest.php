<?php

namespace Tests\Feature\Api;

use App\Models\Area;
use App\Models\Institution;
use App\Models\Subject;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RoleSeeder;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles for authorization
        $this->seed(RoleSeeder::class);
    }

    public function test_multi_tenant_isolation_rules_for_academic_structure(): void
    {
        // 1. Setup two institutions and two admin users
        $institutionA = Institution::factory()->create();
        $institutionB = Institution::factory()->create();

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        
        $adminA = User::factory()->create(['institution_id' => $institutionA->id]);
        $adminA->roles()->attach($roleAdmin->id);
        
        $adminB = User::factory()->create(['institution_id' => $institutionB->id]);
        $adminB->roles()->attach($roleAdmin->id);

        // Setup an area for both institutions to use for creating subjects
        $areaA = Area::factory()->create(['institution_id' => $institutionA->id, 'name' => 'Ciencias A']);
        $areaB = Area::factory()->create(['institution_id' => $institutionB->id, 'name' => 'Ciencias B']);

        // ---- CASE 1: Colegio A crea MAT (OK) ----
        $this->actingAs($adminA);
        $responseA = $this->postJson('/api/subjects', [
            'area_id' => $areaA->id,
            'name' => 'Matemáticas A',
            'code' => 'MAT',
        ]);
        $responseA->assertCreated();
        $subjectA = Subject::where('institution_id', $institutionA->id)->where('code', 'MAT')->first();
        $this->assertNotNull($subjectA);

        // ---- CASE 2: Colegio B crea MAT (OK) ----
        $this->actingAs($adminB);
        $responseB = $this->postJson('/api/subjects', [
            'area_id' => $areaB->id,
            'name' => 'Matemáticas B',
            'code' => 'MAT',
        ]);
        $responseB->assertCreated();
        $subjectB = Subject::where('institution_id', $institutionB->id)->where('code', 'MAT')->first();
        $this->assertNotNull($subjectB);

        // ---- CASE 3: Colegio A crea nuevamente MAT (FAIL) ----
        $this->actingAs($adminA);
        $responseA2 = $this->postJson('/api/subjects', [
            'area_id' => $areaA->id,
            'name' => 'Matemáticas Alternativa',
            'code' => 'MAT',
        ]);
        $responseA2->assertUnprocessable()
                   ->assertJsonValidationErrors(['code']);

        // ---- CASE 4: Colegio B crea nuevamente MAT (FAIL) ----
        $this->actingAs($adminB);
        $responseB2 = $this->postJson('/api/subjects', [
            'area_id' => $areaB->id,
            'name' => 'Matemáticas Alternativa',
            'code' => 'MAT',
        ]);
        $responseB2->assertUnprocessable()
                   ->assertJsonValidationErrors(['code']);

        // ---- CASE 5: Colegio B actualiza su MAT sin cambiar código (OK) ----
        $responseBUpdate = $this->putJson("/api/subjects/{$subjectB->id}", [
            'name' => 'Matemáticas B Modificada',
            'code' => 'MAT' // Same code
        ]);
        $responseBUpdate->assertOk();
        $this->assertEquals('Matemáticas B Modificada', $subjectB->fresh()->name);

        // ---- CASE 6: Colegio B intenta usar AREA de A mediante ID (FAIL - Exists Rule) ----
        $responseBUseAreaA = $this->postJson('/api/subjects', [
            'area_id' => $areaA->id, // Belongs to Institution A
            'name' => 'Biologia',
            'code' => 'BIO',
        ]);
        $responseBUseAreaA->assertUnprocessable()
                          ->assertJsonValidationErrors(['area_id']);

        // ---- CASE 7: Colegio B intenta consultar/editar entidad de A (FAIL - Implicit Binding / Global Scope) ----
        // Show
        $responseBShowSubjectA = $this->getJson("/api/master/subjects/{$subjectA->id}");
        $responseBShowSubjectA->assertNotFound();

        // Update
        $responseBUpdateSubjectA = $this->putJson("/api/master/subjects/{$subjectA->id}", [
            'name' => 'Hacked by B',
            'code' => 'HACK'
        ]);
        $responseBUpdateSubjectA->assertNotFound();

        // Destroy
        $responseBDestroySubjectA = $this->deleteJson("/api/master/subjects/{$subjectA->id}");
        $responseBDestroySubjectA->assertNotFound();
    }
}
