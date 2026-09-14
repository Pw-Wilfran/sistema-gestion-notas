<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase0D8FCTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function createAcademicEnvironment(Institution $institution): array
    {
        $grading = GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => 'Sistema Nacional',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
        ]);

        $year = AcademicYear::factory()->create([
            'institution_id'    => $institution->id,
            'status'            => 'ACTIVE',
            'grading_system_id' => $grading->id,
        ]);

        $period = Period::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $year->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => now()->startOfYear()->toDateString(),
            'end_date'         => now()->endOfYear()->toDateString(),
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::factory()->create([
            'institution_id' => $institution->id,
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        $subject = Subject::factory()->create(['institution_id' => $institution->id]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'is_active'      => true,
        ]);

        $section = Section::factory()->create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $year->id,
            'course_id'        => $course->id,
            'name'             => '6A',
            'is_active'        => true,
        ]);

        return compact('grading', 'year', 'period', 'course', 'subject', 'courseSubject', 'section');
    }

    /**
     * H-F-01: GET /api/assignments/{assignment}/observations/form returns student full name correctly.
     */
    public function test_h_f_01_observations_form_returns_student_full_name(): void
    {
        $institution = Institution::factory()->create();
        $env = $this->createAcademicEnvironment($institution);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create([
            'institution_id' => $institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Profesor',
        ]);
        $teacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first());
        $teacher = Teacher::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $env['year']->id,
            'section_id'        => $env['section']->id,
            'course_subject_id' => $env['courseSubject']->id,
            'teacher_id'        => $teacher->id,
            'is_active'         => true,
        ]);

        /** @var User $studentUser */
        $studentUser = User::factory()->create([
            'institution_id' => $institution->id,
            'first_name'     => 'Pepito',
            'last_name'      => 'Pérez',
        ]);
        $studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first());
        $student = Student::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $studentUser->id,
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $env['year']->id,
            'student_id'       => $student->id,
            'section_id'       => $env['section']->id,
            'status'           => 'ACTIVE',
            'is_active'        => true,
            'list_number'      => 1,
            'enrollment_date'  => now()->toDateString(),
        ]);

        $response = $this->actingAs($teacherUser)
            ->getJson("/api/assignments/{$assignment->id}/observations/form?period_id={$env['period']->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('students.0.enrollment_id', $enrollment->id);
        $response->assertJsonPath('students.0.student', 'Pepito Pérez');
        $this->assertNotNull($response->json('students.0.student'));
        $this->assertEquals('Pepito Pérez', $response->json('students.0.student'));
    }

    /**
     * H-F-04: ADMINISTRADOR with teacher profile can manage attendance of another teacher's assignment.
     */
    public function test_h_f_04_admin_with_teacher_profile_can_manage_attendance_of_another_assignment(): void
    {
        $institution = Institution::factory()->create();
        $env = $this->createAcademicEnvironment($institution);

        // Teacher 1 (assigned to assignment)
        /** @var User $teacherUser1 */
        $teacherUser1 = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser1->roles()->attach(Role::where('name', 'DOCENTE')->first());
        $teacher1 = Teacher::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser1->id,
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $env['year']->id,
            'section_id'        => $env['section']->id,
            'course_subject_id' => $env['courseSubject']->id,
            'teacher_id'        => $teacher1->id,
            'is_active'         => true,
        ]);

        // Admin who also has a Teacher profile (Dual profile)
        /** @var User $adminUser */
        $adminUser = User::factory()->create(['institution_id' => $institution->id]);
        $adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());
        $teacher2 = Teacher::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $adminUser->id,
            'is_active'      => true,
        ]);

        $response = $this->actingAs($adminUser)
            ->getJson("/api/assignments/{$assignment->id}/attendances/form?date=2026-03-10&period_id={$env['period']->id}");

        $response->assertStatus(200);
    }

    /**
     * H-F-04: DOCENTE without admin role can only manage their own assignment's attendance.
     */
    public function test_h_f_04_docente_cannot_manage_attendance_of_another_teacher_assignment(): void
    {
        $institution = Institution::factory()->create();
        $env = $this->createAcademicEnvironment($institution);

        // Teacher 1 (assigned)
        /** @var User $teacherUser1 */
        $teacherUser1 = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser1->roles()->attach(Role::where('name', 'DOCENTE')->first());
        $teacher1 = Teacher::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser1->id,
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $env['year']->id,
            'section_id'        => $env['section']->id,
            'course_subject_id' => $env['courseSubject']->id,
            'teacher_id'        => $teacher1->id,
            'is_active'         => true,
        ]);

        // Teacher 2 (different teacher)
        /** @var User $teacherUser2 */
        $teacherUser2 = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser2->roles()->attach(Role::where('name', 'DOCENTE')->first());
        Teacher::factory()->create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser2->id,
            'is_active'      => true,
        ]);

        // Teacher 2 accesses Assignment of Teacher 1 -> 403 Forbidden
        $response = $this->actingAs($teacherUser2)
            ->getJson("/api/assignments/{$assignment->id}/attendances/form?date=2026-03-10&period_id={$env['period']->id}");

        $response->assertStatus(403);
    }

    /**
     * Multitenant isolation: cross-tenant attendance and observations are blocked.
     */
    public function test_cross_tenant_attendance_and_observations_are_blocked(): void
    {
        $institutionA = Institution::factory()->create();
        $envA = $this->createAcademicEnvironment($institutionA);

        $institutionB = Institution::factory()->create();
        /** @var User $adminB */
        $adminB = User::factory()->create(['institution_id' => $institutionB->id]);
        $adminB->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first());

        /** @var User $teacherUserA */
        $teacherUserA = User::factory()->create(['institution_id' => $institutionA->id]);
        $teacherUserA->roles()->attach(Role::where('name', 'DOCENTE')->first());
        $teacherA = Teacher::factory()->create([
            'institution_id' => $institutionA->id,
            'user_id'        => $teacherUserA->id,
            'is_active'      => true,
        ]);

        $assignmentA = AcademicAssignment::create([
            'institution_id'    => $institutionA->id,
            'academic_year_id'  => $envA['year']->id,
            'section_id'        => $envA['section']->id,
            'course_subject_id' => $envA['courseSubject']->id,
            'teacher_id'        => $teacherA->id,
            'is_active'         => true,
        ]);

        // Admin B accesses Assignment A attendance -> 404 (due to InstitutionScope / Policy)
        $response = $this->actingAs($adminB)
            ->getJson("/api/assignments/{$assignmentA->id}/attendances/form?date=2026-03-10&period_id={$envA['period']->id}");

        $this->assertContains($response->status(), [403, 404]);

        // Admin B accesses Assignment A observations -> 404/403
        $obsResponse = $this->actingAs($adminB)
            ->getJson("/api/assignments/{$assignmentA->id}/observations/form?period_id={$envA['period']->id}");

        $this->assertContains($obsResponse->status(), [403, 404]);
    }
}
