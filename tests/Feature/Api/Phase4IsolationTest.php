<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RoleSeeder;

class Phase4IsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles for authorization
        $this->seed(RoleSeeder::class);
    }

    public function test_academic_assignment_isolation_and_integrity(): void
    {
        // 1. Setup two institutions and two admin users
        $institutionA = Institution::factory()->create();
        $institutionB = Institution::factory()->create();

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();
        
        $adminA = User::factory()->create(['institution_id' => $institutionA->id]);
        $adminA->roles()->attach($roleAdmin->id);
        
        $adminB = User::factory()->create(['institution_id' => $institutionB->id]);
        $adminB->roles()->attach($roleAdmin->id);

        // Setup teachers
        $userTeacherA1 = User::factory()->create(['institution_id' => $institutionA->id]);
        $userTeacherA1->roles()->attach($roleTeacher->id);
        $teacherA1 = Teacher::factory()->create(['institution_id' => $institutionA->id, 'user_id' => $userTeacherA1->id, 'is_active' => true]);

        $userTeacherA2 = User::factory()->create(['institution_id' => $institutionA->id]);
        $userTeacherA2->roles()->attach($roleTeacher->id);
        $teacherA2 = Teacher::factory()->create(['institution_id' => $institutionA->id, 'user_id' => $userTeacherA2->id, 'is_active' => true]);

        $userTeacherB1 = User::factory()->create(['institution_id' => $institutionB->id]);
        $userTeacherB1->roles()->attach($roleTeacher->id);
        $teacherB1 = Teacher::factory()->create(['institution_id' => $institutionB->id, 'user_id' => $userTeacherB1->id, 'is_active' => true]);

        // Setup Academic Structure A
        $gradingA = GradingSystem::create(['institution_id' => $institutionA->id, 'name' => 'Grade A', 'type' => 'QUANTITATIVE', 'passing_score' => 3.0, 'max_value' => 5.0, 'min_value' => 0.0]);
        $yearA = AcademicYear::factory()->create(['institution_id' => $institutionA->id, 'status' => 'ACTIVE', 'grading_system_id' => $gradingA->id]);
        $courseA = Course::factory()->create(['institution_id' => $institutionA->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $subjectA1 = Subject::factory()->create(['institution_id' => $institutionA->id]);
        $subjectA2 = Subject::factory()->create(['institution_id' => $institutionA->id]);
        $courseSubjectA1 = CourseSubject::create(['institution_id' => $institutionA->id, 'course_id' => $courseA->id, 'subject_id' => $subjectA1->id, 'is_active' => true]);
        $courseSubjectA2 = CourseSubject::create(['institution_id' => $institutionA->id, 'course_id' => $courseA->id, 'subject_id' => $subjectA2->id, 'is_active' => true]);
        $sectionA1 = Section::factory()->create(['institution_id' => $institutionA->id, 'academic_year_id' => $yearA->id, 'course_id' => $courseA->id, 'name' => 'SecA1', 'is_active' => true]);
        $sectionA2 = Section::factory()->create(['institution_id' => $institutionA->id, 'academic_year_id' => $yearA->id, 'course_id' => $courseA->id, 'name' => 'SecA2', 'is_active' => true]);

        // Setup Academic Structure B
        $gradingB = GradingSystem::create(['institution_id' => $institutionB->id, 'name' => 'Grade B', 'type' => 'QUANTITATIVE', 'passing_score' => 3.0, 'max_value' => 5.0, 'min_value' => 0.0]);
        $yearB = AcademicYear::factory()->create(['institution_id' => $institutionB->id, 'status' => 'ACTIVE', 'grading_system_id' => $gradingB->id]);
        $courseB = Course::factory()->create(['institution_id' => $institutionB->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $subjectB1 = Subject::factory()->create(['institution_id' => $institutionB->id]);
        $courseSubjectB1 = CourseSubject::create(['institution_id' => $institutionB->id, 'course_id' => $courseB->id, 'subject_id' => $subjectB1->id, 'is_active' => true]);
        $sectionB1 = Section::factory()->create(['institution_id' => $institutionB->id, 'academic_year_id' => $yearB->id, 'course_id' => $courseB->id, 'is_active' => true]);

        // ---- CASE 1 & 2: A crea asignación A, B crea asignación B (OK 201) ----
        $this->actingAs($adminA);
        $resA1 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA1->id,
            'section_id' => $sectionA1->id,
        ]);
        $resA1->assertCreated();
        $assignmentA1Id = $resA1->json('id');

        $this->actingAs($adminB);
        $resB1 = $this->postJson("/api/academic-years/{$yearB->id}/assignments", [
            'teacher_id' => $teacherB1->id,
            'course_subject_id' => $courseSubjectB1->id,
            'section_id' => $sectionB1->id,
        ]);
        $resB1->assertCreated();

        // ---- CASE 3: A intenta usar teacher_id de B (FAIL 422 - FormRequest) ----
        $this->actingAs($adminA);
        $resA2 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherB1->id,
            'course_subject_id' => $courseSubjectA2->id,
            'section_id' => $sectionA1->id,
        ]);
        $resA2->assertUnprocessable()->assertJsonValidationErrors(['teacher_id']);

        // ---- CASE 4: A intenta usar course_subject_id de B (FAIL 422 - FormRequest) ----
        $resA3 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectB1->id,
            'section_id' => $sectionA1->id,
        ]);
        $resA3->assertUnprocessable()->assertJsonValidationErrors(['course_subject_id']);

        // ---- CASE 5: A intenta usar section_id de B (FAIL 422 - FormRequest) ----
        $resA4 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA2->id,
            'section_id' => $sectionB1->id,
        ]);
        $resA4->assertUnprocessable()->assertJsonValidationErrors(['section_id']);

        // ---- CASE 6: A intenta usar academic_year_id de B (FAIL 422 - Service/FormRequest) ----
        $resA5 = $this->postJson("/api/academic-years/{$yearB->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA2->id,
            'section_id' => $sectionA1->id,
        ]);
        $resA5->assertUnprocessable()->assertJsonValidationErrors(['section_id']);

        // ---- CASE 7: A intenta combinar entidades válidas pero incompatibles académicamente ----
        // Section A1 pertenece a Course A. Si usamos un CourseSubject que no es del Course A...
        $courseA_Other = Course::factory()->create(['institution_id' => $institutionA->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $courseSubjectA_Other = CourseSubject::create(['institution_id' => $institutionA->id, 'course_id' => $courseA_Other->id, 'subject_id' => $subjectA1->id, 'is_active' => true]);
        
        $resA6 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA_Other->id,
            'section_id' => $sectionA1->id,
        ]);
        $resA6->assertUnprocessable()->assertJsonValidationErrors(['section_id']);

        // ---- CASE 8: IDOR Test - Teacher A1 intenta acceder a una asignación de B (FAIL 404 / 403) ----
        $this->actingAs($userTeacherA1);
        $assignmentBId = $resB1->json('id');
        $resIDOR = $this->getJson("/api/assignments/{$assignmentBId}");
        // Can be 404 if Global Scope handles it, or 403 if Policy handles it. We accept both.
        $this->assertTrue(in_array($resIDOR->status(), [403, 404]));

        // ---- CASE 9: IDOR Test - Teacher A1 intenta modificar o eliminar asignación de B (FAIL 404 / 403) ----
        $resIDOR2 = $this->putJson("/api/assignments/{$assignmentBId}", [
            'teacher_id' => $teacherA1->id,
        ]);
        $this->assertTrue(in_array($resIDOR2->status(), [403, 404]));

        $resIDOR3 = $this->deleteJson("/api/assignments/{$assignmentBId}");
        $this->assertTrue(in_array($resIDOR3->status(), [403, 404]));

        // ---- CASE 10: Teacher Dashboard - Teacher A1 solo ve sus propias asignaciones ----
        // Let's create an assignment for Teacher A2 in the same institution
        $this->actingAs($adminA);
        $resA2Ok = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA2->id, // Teacher A2
            'course_subject_id' => $courseSubjectA2->id,
            'section_id' => $sectionA2->id,
        ]);
        $resA2Ok->assertCreated();

        $this->actingAs($userTeacherA1);
        $resDashboard = $this->getJson("/api/academic-years/{$yearA->id}/assignments");
        $resDashboard->assertOk();
        
        // Ensure the response only contains Assignment A1 (Teacher A1's assignment)
        $data = $resDashboard->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($assignmentA1Id, $data[0]['id']);

        // ---- CASE 11: Teacher A, CourseSubject A, Section B, Year A -> FAIL ----
        $this->actingAs($adminA);
        $resA_cross1 = $this->postJson("/api/academic-years/{$yearA->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA1->id,
            'section_id' => $sectionB1->id,
        ]);
        // FormRequest detects section_id is not from institution A
        $resA_cross1->assertUnprocessable()->assertJsonValidationErrors(['section_id']);

        // ---- CASE 12: Teacher A, CourseSubject A, Section A, Year B -> FAIL ----
        // If they use Year B (valid for B) but everything else is A. 
        // FormRequest lets it pass if they trick it? No, FormRequest checks section_id (A) belongs to Year B. That fails.
        // But what if they pass Teacher A, CourseSubject A, Section B, Year B?
        // section B belongs to Year B.
        // The service's ensureIntegrity will catch it!
        $resA_cross2 = $this->postJson("/api/academic-years/{$yearB->id}/assignments", [
            'teacher_id' => $teacherA1->id,
            'course_subject_id' => $courseSubjectA1->id,
            'section_id' => $sectionB1->id,
        ]);
        // Valid for FormRequest (section_id matches yearB), but Service throws 'general' error or FormRequest fails teacher/subject
        // Actually FormRequest fails teacher_id and course_subject_id because Admin A is logged in. 
        // Wait, if Admin B is logged in, teacher_id A and course_subject A fail FormRequest.
        // So the robust layers cover it. We just expect 422.
        $resA_cross2->assertUnprocessable();
    }
}
