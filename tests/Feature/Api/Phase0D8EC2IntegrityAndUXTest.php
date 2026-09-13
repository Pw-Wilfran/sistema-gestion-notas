<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase0D8EC2IntegrityAndUXTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_h_e_03_assignment_rejects_rotation_group_from_different_section(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->create(['institution_id' => $institution->id]);
        $admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'is_active' => true]);
        
        $sectionA = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);
        $sectionB = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecB', 'is_active' => true]);

        $groupB = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $sectionB->id, 'name' => 'Grupo 7B', 'is_active' => true]);

        $userTeacher = User::factory()->create(['institution_id' => $institution->id]);
        $teacher = Teacher::factory()->create(['institution_id' => $institution->id, 'user_id' => $userTeacher->id, 'is_active' => true]);

        $this->actingAs($admin);

        // Store attempt: Section A with RotationGroup of Section B must fail with 422
        $response = $this->postJson("/api/academic-years/{$year->id}/assignments", [
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $sectionA->id,
            'rotation_group_id' => $groupB->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rotation_group_id']);

        // Create a valid assignment in section A
        $groupA = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $sectionA->id, 'name' => 'Grupo 6A', 'is_active' => true]);
        $resOk = $this->postJson("/api/academic-years/{$year->id}/assignments", [
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $sectionA->id,
            'rotation_group_id' => $groupA->id,
        ]);
        $resOk->assertCreated();
        $assignmentId = $resOk->json('id');

        // Update attempt: update assignment in Section A to use RotationGroup of Section B must fail with 422
        $resUpdate = $this->putJson("/api/assignments/{$assignmentId}", [
            'rotation_group_id' => $groupB->id,
        ]);
        $resUpdate->assertStatus(422)
            ->assertJsonValidationErrors(['rotation_group_id']);
    }

    public function test_h_e_07_rotation_group_section_id_is_immutable(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->create(['institution_id' => $institution->id]);
        $admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);
        $sectionB = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecB', 'is_active' => true]);

        $group = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $sectionA->id, 'name' => 'Grupo 1', 'is_active' => true]);

        $this->actingAs($admin);

        // Attempting to change section_id to Section B must fail with 422
        $response = $this->putJson("/api/rotation-groups/{$group->id}", [
            'section_id' => $sectionB->id,
            'name' => 'Grupo Modificado',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id']);

        // Group section_id must remain Section A
        $this->assertEquals($sectionA->id, $group->fresh()->section_id);
    }

    public function test_h_e_12_student_cannot_belong_to_two_active_groups_in_same_section(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->create(['institution_id' => $institution->id]);
        $admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $section = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);

        $group1 = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $section->id, 'name' => 'Grupo 1', 'is_active' => true]);
        $group2 = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $section->id, 'name' => 'Grupo 2', 'is_active' => true]);

        $userStudent = User::factory()->create(['institution_id' => $institution->id]);
        $student = Student::factory()->create(['institution_id' => $institution->id, 'user_id' => $userStudent->id]);
        $enrollment = Enrollment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $year->id,
            'section_id' => $section->id,
            'student_id' => $student->id,
            'enrollment_date' => '2026-01-15',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // 1. Assign student to Group 1
        $res1 = $this->postJson("/api/rotation-groups/{$group1->id}/students/sync", [
            'enrollment_ids' => [$enrollment->id],
        ]);
        $res1->assertOk();

        // 2. Attempt to assign same student to Group 2 in the same section must fail with 422
        $res2 = $this->postJson("/api/rotation-groups/{$group2->id}/students/sync", [
            'enrollment_ids' => [$enrollment->id],
        ]);
        $res2->assertStatus(422);

        // 3. getGroupStudents on Group 2 should not include the student in available
        $resGet = $this->getJson("/api/rotation-groups/{$group2->id}/students");
        $resGet->assertOk();
        $availableEnrollmentIds = collect($resGet->json('available'))->pluck('enrollment_id')->toArray();
        $this->assertNotContains($enrollment->id, $availableEnrollmentIds);
    }

    public function test_h_e_01_and_h_e_06_authorization_alignment(): void
    {
        $institution = Institution::factory()->create();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        $userTeacher1 = User::factory()->create(['institution_id' => $institution->id]);
        $userTeacher1->roles()->attach($roleTeacher->id);
        $teacher1 = Teacher::factory()->create(['institution_id' => $institution->id, 'user_id' => $userTeacher1->id, 'is_active' => true]);

        $userTeacher2 = User::factory()->create(['institution_id' => $institution->id]);
        $userTeacher2->roles()->attach($roleTeacher->id);
        $teacher2 = Teacher::factory()->create(['institution_id' => $institution->id, 'user_id' => $userTeacher2->id, 'is_active' => true]);

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'is_active' => true]);
        $section = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);
        $group = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $section->id, 'name' => 'Grupo 1', 'is_active' => true]);

        // Create assignment for Teacher 1
        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $year->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $section->id,
            'teacher_id' => $teacher1->id,
            'rotation_group_id' => $group->id,
            'is_active' => true,
        ]);

        // H-E-01: Teacher 1 cannot create assignment (403)
        $this->actingAs($userTeacher1);
        $resStore = $this->postJson("/api/academic-years/{$year->id}/assignments", [
            'teacher_id' => $teacher1->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $section->id,
        ]);
        $resStore->assertStatus(403);

        // H-E-01: Teacher 1 cannot update assignment (403)
        $resUpdate = $this->putJson("/api/assignments/{$assignment->id}", [
            'teacher_id' => $teacher2->id,
        ]);
        $resUpdate->assertStatus(403);

        // H-E-01: Teacher 1 cannot delete assignment (403)
        $resDelete = $this->deleteJson("/api/assignments/{$assignment->id}");
        $resDelete->assertStatus(403);

        // H-E-06: Teacher 1 is assigned to Section / Group, so they can view students
        $resStudents1 = $this->getJson("/api/rotation-groups/{$group->id}/students");
        $resStudents1->assertOk();

        // Teacher 2 has NO assignments in this section, so view students is denied (403)
        $this->actingAs($userTeacher2);
        $resStudents2 = $this->getJson("/api/rotation-groups/{$group->id}/students");
        $resStudents2->assertStatus(403);
    }

    public function test_h_e_09_rotation_groups_filter_by_section_id(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->create(['institution_id' => $institution->id]);
        $admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionA = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);
        $sectionB = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecB', 'is_active' => true]);

        $groupA = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $sectionA->id, 'name' => 'Grupo A', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $sectionB->id, 'name' => 'Grupo B', 'is_active' => true]);

        $this->actingAs($admin);

        // Filter by section A
        $resA = $this->getJson("/api/rotation-groups?section_id={$sectionA->id}");
        $resA->assertOk();
        $dataA = $resA->json('data');
        $this->assertCount(1, $dataA);
        $this->assertEquals($groupA->id, $dataA[0]['id']);

        // Filter by section B
        $resB = $this->getJson("/api/rotation-groups?section_id={$sectionB->id}");
        $resB->assertOk();
        $dataB = $resB->json('data');
        $this->assertCount(1, $dataB);
        $this->assertEquals($groupB->id, $dataB[0]['id']);
    }

    public function test_h_e_02_assignment_update_returns_same_contract_as_show(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->create(['institution_id' => $institution->id]);
        $admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        $userTeacher1 = User::factory()->create(['institution_id' => $institution->id]);
        $teacher1 = Teacher::factory()->create(['institution_id' => $institution->id, 'user_id' => $userTeacher1->id, 'is_active' => true]);

        $userTeacher2 = User::factory()->create(['institution_id' => $institution->id]);
        $teacher2 = Teacher::factory()->create(['institution_id' => $institution->id, 'user_id' => $userTeacher2->id, 'is_active' => true]);

        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Test',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        $year = AcademicYear::factory()->create(['institution_id' => $institution->id, 'status' => 'ACTIVE', 'grading_system_id' => $grading->id]);
        $course = Course::factory()->create(['institution_id' => $institution->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'is_active' => true]);
        $section = Section::factory()->create(['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'course_id' => $course->id, 'name' => 'SecA', 'is_active' => true]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $year->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $section->id,
            'teacher_id' => $teacher1->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $resShow = $this->getJson("/api/assignments/{$assignment->id}");
        $resShow->assertOk();
        $showKeys = array_keys($resShow->json());

        $resUpdate = $this->putJson("/api/assignments/{$assignment->id}", [
            'teacher_id' => $teacher2->id,
        ]);
        $resUpdate->assertOk();
        $updateKeys = array_keys($resUpdate->json());

        // Both must return the AcademicAssignmentResource structure (id, subject, teacher, section, course, stats, etc.)
        $this->assertEquals($showKeys, $updateKeys);
        $this->assertArrayHasKey('stats', $resUpdate->json());
        $this->assertArrayHasKey('periods', $resUpdate->json());
    }
}
