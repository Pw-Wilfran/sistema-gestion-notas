<?php

namespace Tests\Feature\Api;

use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseSubjectEndpointTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private Course $courseA;
    private Subject $subjectA;
    private CourseSubject $csA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();

        $this->instA = Institution::factory()->create(['name' => 'Institución A', 'is_active' => true]);
        $this->instB = Institution::factory()->create(['name' => 'Institución B', 'is_active' => true]);

        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        $areaA = Area::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Matemáticas Inst A',
            'is_active'      => true,
        ]);

        $this->courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => '10° Inst A',
            'level'          => 10,
            'academic_stage' => 'ACADEMIC',
            'is_active'      => true,
        ]);

        $this->subjectA = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id'        => $areaA->id,
            'name'           => 'Álgebra Inst A',
            'code'           => 'ALG10',
            'is_active'      => true,
        ]);

        $this->csA = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $this->subjectA->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);
    }

    public function test_admin_can_toggle_course_subject_active_status(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->assertTrue($this->csA->is_active);

        $response = $this->patchJson("/api/course-subjects/{$this->csA->id}/toggle");

        $response->assertOk();
        $response->assertJsonPath('data.is_active', false);
        $this->assertFalse($this->csA->fresh()->is_active);

        // Toggle back to active
        $response2 = $this->patchJson("/api/course-subjects/{$this->csA->id}/toggle");
        $response2->assertOk();
        $response2->assertJsonPath('data.is_active', true);
        $this->assertTrue($this->csA->fresh()->is_active);
    }

    public function test_cross_tenant_cannot_toggle_course_subject(): void
    {
        Sanctum::actingAs($this->adminB);

        $response = $this->patchJson("/api/course-subjects/{$this->csA->id}/toggle");
        $response->assertNotFound();
    }

    public function test_admin_can_partially_update_course_subject(): void
    {
        Sanctum::actingAs($this->adminA);

        // Send ONLY weekly_hours and passing_score (no course_id, no subject_id)
        $response = $this->putJson("/api/course-subjects/{$this->csA->id}", [
            'weekly_hours'  => 6,
            'passing_score' => 3.5,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.weekly_hours', 6);
        $response->assertJsonPath('data.passing_score', 3.5);

        $fresh = $this->csA->fresh();
        $this->assertEquals(6, $fresh->weekly_hours);
        $this->assertEquals(3.5, $fresh->passing_score);
        $this->assertEquals($this->courseA->id, $fresh->course_id);
        $this->assertEquals($this->subjectA->id, $fresh->subject_id);
    }

    public function test_cross_tenant_cannot_update_course_subject(): void
    {
        Sanctum::actingAs($this->adminB);

        $response = $this->putJson("/api/course-subjects/{$this->csA->id}", [
            'weekly_hours' => 8,
        ]);
        $response->assertNotFound();
    }
}
