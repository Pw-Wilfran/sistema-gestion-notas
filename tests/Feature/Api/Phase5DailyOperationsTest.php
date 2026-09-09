<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Institution;
use App\Models\Period;
use App\Models\ReportObservation;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;


class Phase5DailyOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    public function test_grades_fail_fast_on_invalid_enrollment()
    {
        $institution = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        
        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);
        
        $academicYear = AcademicYear::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);
        
        $period = Period::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'P1',
            'number' => 1,
            'percentage' => 25,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);
        
        $course = Course::create(['institution_id' => $institution->id, 'name' => 'Sexto', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Ciencias', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Math', 'code' => 'MAT', 'is_active' => true]);
        
        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject->id,
            'weekly_hours' => 4,
            'annual_hours' => 160,
            'is_active' => true
        ]);

        $sectionA = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '6A', 'is_active' => true]);
        $sectionB = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '6B', 'is_active' => true]);

        $user = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $role = Role::where('name', 'DOCENTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);
        $teacher = Teacher::create(['institution_id' => $institution->id, 'user_id' => $user->id, 'document' => '123456789', 'is_active' => true]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $sectionA->id,
            'is_active' => true
        ]);

        $activity = Activity::create([
            'institution_id' => $institution->id,
            'assignment_id' => $assignment->id,
            'period_id' => $period->id,
            'name' => 'Taller 1',
            'type' => 'TALLER',
            'percentage' => 10,
            'max_score' => 5,
            'due_date' => '2026-02-01',
            'calculation_type' => 'PERCENTAGE',
            'is_active' => true
        ]);

        $studentA = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD1', 'is_active' => true]);
        $enrollmentA = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $studentA->id,
            'section_id' => $sectionA->id,
            'academic_year_id' => $academicYear->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-01',
            'is_active' => true
        ]);

        $studentB = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD2', 'is_active' => true]);
        $enrollmentB = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $studentB->id,
            'section_id' => $sectionB->id,
            'academic_year_id' => $academicYear->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-01',
            'is_active' => true
        ]);
        
        $this->actingAs($user, 'sanctum');

        $response = $this->postJson("/api/activities/{$activity->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $enrollmentA->id, 'value' => 4.5],
                ['enrollment_id' => $enrollmentB->id, 'value' => 3.0], // Inválido, es de sección B
            ]
        ]);

        $response->assertStatus(422);
        $this->assertEquals(0, Grade::count()); // Fail-fast: 0 guardadas
        
        // Test bulk persistence with valid data
        $response2 = $this->postJson("/api/activities/{$activity->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $enrollmentA->id, 'value' => 4.5],
            ]
        ]);
        
        $response2->assertStatus(200);
        $this->assertEquals(1, Grade::count());
    }

    public function test_attendance_fail_fast_on_invalid_enrollment()
    {
        $institution = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);
        $academicYear = AcademicYear::create(['institution_id' => $institution->id, 'grading_system_id' => $gradingSystem->id, 'year' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE', 'is_active' => true]);
        $period = Period::create(['institution_id' => $institution->id, 'academic_year_id' => $academicYear->id, 'name' => 'P1', 'number' => 1, 'percentage' => 25, 'start_date' => '2026-01-01', 'end_date' => '2026-03-31', 'status' => 'ACTIVE', 'is_active' => true]);
        $course = Course::create(['institution_id' => $institution->id, 'name' => 'Sexto', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Ciencias', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Math', 'code' => 'MAT', 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'weekly_hours' => 4, 'annual_hours' => 160, 'is_active' => true]);
        $sectionA = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '6A', 'is_active' => true]);
        
        $user = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        DB::table('role_users')->insert(['role_id' => Role::where('name', 'DOCENTE')->first()->id, 'user_id' => $user->id]);
        $teacher = Teacher::create(['institution_id' => $institution->id, 'user_id' => $user->id, 'document' => '123456789', 'is_active' => true]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $sectionA->id,
            'is_active' => true
        ]);

        $studentA = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD1', 'is_active' => true]);
        $enrollmentA = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $studentA->id, 'section_id' => $sectionA->id, 'academic_year_id' => $academicYear->id, 'status' => 'ACTIVE', 'enrollment_date' => '2026-01-01', 'is_active' => true]);
        
        $studentB = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD2', 'is_active' => true]);
        $enrollmentB = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $studentB->id, 'section_id' => $sectionA->id, 'academic_year_id' => $academicYear->id, 'status' => 'WITHDRAWN', 'enrollment_date' => '2026-01-01', 'is_active' => false]);
        
        $this->actingAs($user, 'sanctum');

        $response = $this->postJson("/api/assignments/{$assignment->id}/attendances/bulk", [
            'period_id' => $period->id,
            'date' => '2026-02-01',
            'attendances' => [
                ['enrollment_id' => $enrollmentA->id, 'status' => 'PRESENT'],
                ['enrollment_id' => $enrollmentB->id, 'status' => 'JUSTIFIED'], // Inválido, estudiante retirado/inactivo
            ]
        ]);

        $response->assertStatus(422);
        $this->assertEquals(0, Attendance::count());

        $response2 = $this->postJson("/api/assignments/{$assignment->id}/attendances/bulk", [
            'period_id' => $period->id,
            'date' => '2026-02-02',
            'attendances' => [
                ['enrollment_id' => $enrollmentA->id, 'status' => 'PRESENT'],
            ]
        ]);
        
        $response2->assertStatus(200);
        $this->assertEquals(1, Attendance::count());
    }
    public function test_observations_fail_fast_on_invalid_enrollment()
    {
        $institution = Institution::create(['name' => 'Colegio 1', 'is_active' => true]);
        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);
        $academicYear = AcademicYear::create(['institution_id' => $institution->id, 'grading_system_id' => $gradingSystem->id, 'year' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE', 'is_active' => true]);
        $period = Period::create(['institution_id' => $institution->id, 'academic_year_id' => $academicYear->id, 'name' => 'P1', 'number' => 1, 'percentage' => 25, 'start_date' => '2026-01-01', 'end_date' => '2026-03-31', 'status' => 'ACTIVE', 'is_active' => true]);
        $course = Course::create(['institution_id' => $institution->id, 'name' => 'Sexto', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Ciencias', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Math', 'code' => 'MAT', 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'weekly_hours' => 4, 'annual_hours' => 160, 'is_active' => true]);
        $sectionA = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '6A', 'is_active' => true]);
        
        $user = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        DB::table('role_users')->insert(['role_id' => Role::where('name', 'DOCENTE')->first()->id, 'user_id' => $user->id]);
        $teacher = Teacher::create(['institution_id' => $institution->id, 'user_id' => $user->id, 'document' => '123456789', 'is_active' => true]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $sectionA->id,
            'is_active' => true
        ]);

        $studentA = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD1', 'is_active' => true]);
        $enrollmentA = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $studentA->id, 'section_id' => $sectionA->id, 'academic_year_id' => $academicYear->id, 'status' => 'ACTIVE', 'enrollment_date' => '2026-01-01', 'is_active' => true]);
        
        $studentB = Student::create(['institution_id' => $institution->id, 'user_id' => User::factory()->create()->id, 'document' => 'STD2', 'is_active' => true]);
        $enrollmentB = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $studentB->id, 'section_id' => $sectionA->id, 'academic_year_id' => $academicYear->id, 'status' => 'WITHDRAWN', 'enrollment_date' => '2026-01-01', 'is_active' => false]);
        
        $this->actingAs($user, 'sanctum');

        $response = $this->postJson("/api/assignments/{$assignment->id}/observations/bulk", [
            'period_id' => $period->id,
            'observations' => [
                ['enrollment_id' => $enrollmentA->id, 'type' => 'ACADEMIC', 'observation' => 'Good'],
                ['enrollment_id' => $enrollmentB->id, 'type' => 'ACADEMIC', 'observation' => 'Bad'], // Inválido, estudiante retirado/inactivo
            ]
        ]);

        $response->assertStatus(422);
        $this->assertEquals(0, ReportObservation::count());

        $response2 = $this->postJson("/api/assignments/{$assignment->id}/observations/bulk", [
            'period_id' => $period->id,
            'observations' => [
                ['enrollment_id' => $enrollmentA->id, 'type' => 'ACADEMIC', 'observation' => 'Good'],
            ]
        ]);
        
        $response2->assertStatus(200);
        $this->assertEquals(1, ReportObservation::count());
    }
}
