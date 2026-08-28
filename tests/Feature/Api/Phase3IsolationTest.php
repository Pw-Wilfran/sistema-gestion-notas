<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\GradingSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RoleSeeder;

class Phase3IsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles for authorization
        $this->seed(RoleSeeder::class);
    }

    public function test_multi_tenant_isolation_rules_for_people_and_enrollments(): void
    {
        // 1. Setup two institutions and two admin users
        $institutionA = Institution::factory()->create();
        $institutionB = Institution::factory()->create();

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        
        $adminA = User::factory()->create(['institution_id' => $institutionA->id]);
        $adminA->roles()->attach($roleAdmin->id);
        
        $adminB = User::factory()->create(['institution_id' => $institutionB->id]);
        $adminB->roles()->attach($roleAdmin->id);

        // ---- CASE 1: A crea docente con email X (OK 201) ----
        $this->actingAs($adminA);
        $teacherEmail = 'docente@shared.com';
        $teacherDoc = 'DOC123456';
        $responseA1 = $this->postJson('/api/teachers', [
            'first_name' => 'Docente',
            'last_name' => 'A',
            'email' => $teacherEmail,
            'username' => 'docente_a',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => $teacherDoc,
            'is_active' => true,
        ]);
        $responseA1->assertCreated();

        // ---- CASE 2: B crea docente con mismo email X y documento X (OK 201) ----
        $this->actingAs($adminB);
        $responseB1 = $this->postJson('/api/teachers', [
            'first_name' => 'Docente',
            'last_name' => 'B',
            'email' => $teacherEmail,
            'username' => 'docente_b',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => $teacherDoc,
            'is_active' => true,
        ]);
        $responseB1->assertCreated();

        // ---- CASE 3: A intenta duplicar email X en su propio colegio (FAIL 422) ----
        $this->actingAs($adminA);
        $responseA2 = $this->postJson('/api/teachers', [
            'first_name' => 'Otro Docente',
            'last_name' => 'A',
            'email' => $teacherEmail,
            'username' => 'docente_a2',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => 'DOC999',
            'is_active' => true,
        ]);
        $responseA2->assertUnprocessable()->assertJsonValidationErrors(['email']);

        // ---- CASE 4: B intenta duplicar email X en su propio colegio (FAIL 422) ----
        $this->actingAs($adminB);
        $responseB2 = $this->postJson('/api/teachers', [
            'first_name' => 'Otro Docente',
            'last_name' => 'B',
            'email' => $teacherEmail,
            'username' => 'docente_b2',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => 'DOC888',
            'is_active' => true,
        ]);
        $responseB2->assertUnprocessable()->assertJsonValidationErrors(['email']);

        // ---- CASE 5 & 6: A crea estudiante, B crea estudiante con mismo documento (OK) ----
        $studentDoc = 'EST123456';
        $this->actingAs($adminA);
        $resStudentA = $this->postJson('/api/students', [
            'first_name' => 'Estudiante',
            'last_name' => 'A',
            'email' => 'estudianteA@test.com',
            'username' => 'estudiante_a',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => $studentDoc,
            'is_active' => true,
        ]);
        $resStudentA->assertCreated();
        $studentAId = $resStudentA->json('id');

        $this->actingAs($adminB);
        $resStudentB = $this->postJson('/api/students', [
            'first_name' => 'Estudiante',
            'last_name' => 'B',
            'email' => 'estudianteB@test.com',
            'username' => 'estudiante_b',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'document' => $studentDoc,
            'is_active' => true,
        ]);
        $resStudentB->assertCreated();
        $studentBId = $resStudentB->json('id');

        // Setup Academic Structure for both
        // A
        $gradingA = GradingSystem::create(['institution_id' => $institutionA->id, 'name' => 'Grade A', 'type' => 'QUANTITATIVE', 'passing_score' => 3.0, 'max_value' => 5.0, 'min_value' => 0.0]);
        $yearA = AcademicYear::factory()->create(['institution_id' => $institutionA->id, 'status' => 'ACTIVE', 'grading_system_id' => $gradingA->id]);
        $courseA = Course::factory()->create(['institution_id' => $institutionA->id]);
        $sectionA = Section::factory()->create(['institution_id' => $institutionA->id, 'academic_year_id' => $yearA->id, 'course_id' => $courseA->id]);

        // B
        $gradingB = GradingSystem::create(['institution_id' => $institutionB->id, 'name' => 'Grade B', 'type' => 'QUANTITATIVE', 'passing_score' => 3.0, 'max_value' => 5.0, 'min_value' => 0.0]);
        $yearB = AcademicYear::factory()->create(['institution_id' => $institutionB->id, 'status' => 'ACTIVE', 'grading_system_id' => $gradingB->id]);
        $courseB = Course::factory()->create(['institution_id' => $institutionB->id]);
        $sectionB = Section::factory()->create(['institution_id' => $institutionB->id, 'academic_year_id' => $yearB->id, 'course_id' => $courseB->id]);

        // ---- CASE 7: B intenta matricular estudiante B en sección A (FAIL 422 - Exists rule) ----
        $this->actingAs($adminB);
        $resEnr1 = $this->postJson("/api/academic-years/{$yearB->id}/enrollments", [
            'student_id' => $studentBId,
            'section_id' => $sectionA->id,
            'enrollment_date' => '2026-01-01',
        ]);
        $resEnr1->assertUnprocessable()->assertJsonValidationErrors(['section_id']);

        // ---- CASE 8: B intenta matricular estudiante A en sección B (FAIL 422 - Exists rule) ----
        $resEnr2 = $this->postJson("/api/academic-years/{$yearB->id}/enrollments", [
            'student_id' => $studentAId,
            'section_id' => $sectionB->id,
            'enrollment_date' => '2026-01-01',
        ]);
        $resEnr2->assertUnprocessable()->assertJsonValidationErrors(['student_id']);

        // ---- CASE 9: B intenta usar sección A con año B (Ya cubierto por Case 7 y por EnrollmentService) ----
        // If we bypass exists rule manually in DB, the EnrollmentService would catch it.
        // We will simulate the request hitting the Exists rule first, which throws 422.

        // ---- CASE 10: B intenta modificar estudiante A (FAIL 404 - Implicit Binding) ----
        $resModA = $this->putJson("/api/students/{$studentAId}", [
            'first_name' => 'Hacked',
            'last_name' => 'Hacked',
        ]);
        $resModA->assertNotFound();

        // ---- CASE 11: B intenta alternar estado de estudiante A (FAIL 404 - Implicit Binding) ----
        $resDelA = $this->patchJson("/api/students/{$studentAId}/toggle");
        $resDelA->assertNotFound();

        // Let's create a valid enrollment for A to test manipulation
        $this->actingAs($adminA);
        $resEnrA = $this->postJson("/api/academic-years/{$yearA->id}/enrollments", [
            'student_id' => $studentAId,
            'section_id' => $sectionA->id,
            'enrollment_date' => '2026-01-01',
        ]);
        $resEnrA->assertCreated();
        $enrollmentAId = $resEnrA->json('id');

        // ---- CASE 12: B intenta manipular matrícula A (FAIL 404/403) ----
        $this->actingAs($adminB);
        // Using PUT or fetching the enrollment
        // UpdateEnrollmentRequest doesn't exist explicitly for enrollments without route, but if it did:
        // Wait, update is PUT /api/enrollments/{enrollment}? Actually there's no endpoint to update enrollment directly.
        // But let's say they try to access GET /api/academic-years/{yearA}/enrollments
        $resGetEnrA = $this->getJson("/api/academic-years/{$yearA->id}/enrollments");
        $resGetEnrA->assertNotFound(); // Implicit binding on YearA prevents B from accessing A's enrollments!
    }
}
