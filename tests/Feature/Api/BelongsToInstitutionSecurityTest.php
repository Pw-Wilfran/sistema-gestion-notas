<?php

namespace Tests\Feature\Api;

use App\Models\Institution;
use App\Models\Role;
use App\Models\Subject;
use App\Models\Area;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RoleSeeder;

class BelongsToInstitutionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_authenticated_user_cannot_inject_foreign_institution_id_on_create(): void
    {
        $institutionA = Institution::factory()->create();
        $institutionB = Institution::factory()->create();

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();

        /** @var User $adminA */
        $adminA = User::factory()->create(['institution_id' => $institutionA->id]);
        $adminA->roles()->attach($roleAdmin->id);

        $areaA = Area::factory()->create(['institution_id' => $institutionA->id]);

        $this->actingAs($adminA);

        // Intento explícito de enviar institution_id de B en el payload
        $response = $this->postJson('/api/subjects', [
            'institution_id' => $institutionB->id,
            'area_id' => $areaA->id,
            'name' => 'Física Cuántica',
            'code' => 'FIS-C',
        ]);

        $response->assertCreated();

        // El registro DEBE pertenecer a la Institución A (se ignora el valor enviado)
        $subject = Subject::where('code', 'FIS-C')->first();
        $this->assertNotNull($subject);
        $this->assertEquals($institutionA->id, $subject->institution_id);
        $this->assertNotEquals($institutionB->id, $subject->institution_id);
    }

    public function test_authenticated_user_cannot_mutate_institution_id_on_update(): void
    {
        $institutionA = Institution::factory()->create();
        $institutionB = Institution::factory()->create();

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();

        /** @var User $adminA */
        $adminA = User::factory()->create(['institution_id' => $institutionA->id]);
        $adminA->roles()->attach($roleAdmin->id);

        $areaA = Area::factory()->create(['institution_id' => $institutionA->id]);

        $subjectA = Subject::factory()->create([
            'institution_id' => $institutionA->id,
            'area_id' => $areaA->id,
            'name' => 'Química',
            'code' => 'QUI',
        ]);

        $this->actingAs($adminA);

        // Intento explícito de cambiar el institution_id al actualizar
        $response = $this->putJson("/api/subjects/{$subjectA->id}", [
            'institution_id' => $institutionB->id,
            'name' => 'Química Orgánica',
            'code' => 'QUI',
        ]);

        $response->assertOk();

        // El registro debe mantener intacta la Institución A
        $subjectA->refresh();
        $this->assertEquals($institutionA->id, $subjectA->institution_id);
    }

    public function test_unauthenticated_processes_such_as_seeders_can_set_institution_id_explicitly(): void
    {
        $institution = Institution::factory()->create();
        $area = Area::factory()->create(['institution_id' => $institution->id]);

        // Sin Auth::user()
        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id' => $area->id,
            'name' => 'Biología Celular',
            'code' => 'BIO-C',
        ]);

        $this->assertEquals($institution->id, $subject->institution_id);
    }
}
