<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Section;
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\Period;
use Laravel\Sanctum\Sanctum;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Setup initial roles or seeds if needed
        $this->seed();
    }

    public function test_teacher_can_only_view_own_assignment_activities()
    {
        // 1. Create two teachers
        $teacher1 = Teacher::factory()->create();
        $user1 = $teacher1->user;
        $user1->roles()->attach(\App\Models\Role::where('name', 'DOCENTE')->first());
        $user1->institution_id = 1;
        $user1->save();

        $teacher2 = Teacher::factory()->create();
        $user2 = $teacher2->user;
        $user2->roles()->attach(\App\Models\Role::where('name', 'DOCENTE')->first());
        $user2->institution_id = 1;
        $user2->save();

        // 2. Create assignments
        $assignment1 = AcademicAssignment::factory()->create(['teacher_id' => $teacher1->id]);
        $assignment2 = AcademicAssignment::factory()->create(['teacher_id' => $teacher2->id]);

        // 3. Authenticate Teacher 1
        Sanctum::actingAs($user1);

        // 4. Act
        $response1 = $this->getJson("/api/assignments/{$assignment1->id}/activities");
        $response2 = $this->getJson("/api/assignments/{$assignment2->id}/activities");

        // 5. Assert
        $response1->assertStatus(200); // Own assignment
        $response2->assertStatus(403); // Other teacher's assignment
    }
}
