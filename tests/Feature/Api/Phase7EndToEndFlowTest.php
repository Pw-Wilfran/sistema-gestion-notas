<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Area;
use App\Models\GradingSystem;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7EndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createTenantEnvironment($prefix)
    {
        $institution = Institution::create(['name' => "Colegio $prefix", 'is_active' => true]);
        
        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => "Sistema $prefix",
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'decimal_places' => 1,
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
            'name' => "Periodo 1 $prefix",
            'number' => 1,
            'percentage' => 100,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-30',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);

        $course = Course::create(['institution_id' => $institution->id, 'name' => "Grado 6 $prefix", 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $section = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => "6A $prefix", 'is_active' => true]);
        
        $studentUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $studentUser->roles()->attach(\App\Models\Role::where('name', 'ESTUDIANTE')->first());
        $student = Student::create(['institution_id' => $institution->id, 'user_id' => $studentUser->id, 'document' => "DOC_S_$prefix", 'is_active' => true]);
        
        $enrollment = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'enrollment_date' => '2026-01-01',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);

        $area = Area::create(['institution_id' => $institution->id, 'name' => "Area $prefix", 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => "Materia $prefix", 'code' => "M_$prefix", 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'weekly_hours' => 2, 'annual_hours' => 80, 'is_active' => true]);
        
        $teacherUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $teacherUser->roles()->attach(\App\Models\Role::where('name', 'DOCENTE')->first());
        $teacher = Teacher::create(['institution_id' => $institution->id, 'user_id' => $teacherUser->id, 'document' => "DOC_T_$prefix", 'is_active' => true]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'course_subject_id' => $courseSubject->id,
            'teacher_id' => $teacher->id,
            'is_active' => true
        ]);

        $activity = Activity::create([
            'institution_id' => $institution->id,
            'assignment_id' => $assignment->id,
            'period_id' => $period->id,
            'name' => "Tarea $prefix",
            'percentage' => 100,
            'is_active' => true
        ]);

        return compact('institution', 'studentUser', 'teacherUser', 'teacher', 'enrollment', 'assignment', 'activity', 'period', 'section', 'academicYear');
    }

    public function test_end_to_end_flow_and_isolation()
    {
        // 1. Setup Dual
        $envA = $this->createTenantEnvironment('A');
        $envB = $this->createTenantEnvironment('B');

        // 2. Cross-Tenant Rejection ❌
        // Teacher A tries to put a grade on Student B (Using Activity A, but Enrollment B)
        $this->actingAs($envA['teacherUser'])
             ->postJson("/api/activities/{$envA['activity']->id}/grades/bulk", [
                 'grades' => [
                     ['enrollment_id' => $envB['enrollment']->id, 'value' => 4.5]
                 ]
             ])
             ->assertStatus(422) // Fails validation because Enrollment B doesn't belong to Assignment A
             ->assertJsonValidationErrors('enrollments');

        // Student A tries to view Observations from Tenant B
        // Need to create an observation in B first
        $obsB = \App\Models\ReportObservation::create([
            'enrollment_id' => $envB['enrollment']->id,
            'period_id' => $envB['period']->id,
            'teacher_id' => $envB['teacher']->id,
            'type' => 'GENERAL',
            'observation' => 'Test B'
        ]);

        $this->actingAs($envA['studentUser'])
             ->getJson("/api/report-observations/{$obsB->id}")
             ->assertStatus(403); // Forbidden because of Policy

        // 3. Happy Path ✅ (Colegio A)
        // Teacher A sets grade 4.5
        $this->actingAs($envA['teacherUser'])
             ->postJson("/api/activities/{$envA['activity']->id}/grades/bulk", [
                 'grades' => [
                     ['enrollment_id' => $envA['enrollment']->id, 'value' => 4.5]
                 ]
             ])
             ->assertStatus(200);

        // Teacher A sets attendance PRESENT
        $this->actingAs($envA['teacherUser'])
             ->postJson("/api/assignments/{$envA['assignment']->id}/attendances/bulk", [
                 'period_id' => $envA['period']->id,
                 'date' => '2026-05-15',
                 'attendances' => [
                     ['enrollment_id' => $envA['enrollment']->id, 'status' => 'PRESENT']
                 ]
             ])
             ->assertStatus(200);

        // 4. Admin closes the period
        $adminA = User::factory()->create(['institution_id' => $envA['institution']->id]);
        $adminA->roles()->attach(\App\Models\Role::where('name', 'ADMINISTRADOR')->first());

        $this->actingAs($adminA)
             ->postJson("/api/periods/{$envA['period']->id}/close", [
                 'observations' => 'Cierre 1'
             ])
             ->assertStatus(200);

        // Check if PeriodResult is generated (Should be 4.5)
        $this->assertDatabaseHas('period_results', [
            'enrollment_id' => $envA['enrollment']->id,
            'period_id' => $envA['period']->id,
            'subject_average' => 4.5
        ]);

        // Calculate Final Results
        $this->actingAs($adminA)
             ->postJson("/api/sections/{$envA['section']->id}/calculate-final-subject-results")
             ->assertStatus(200);

        $this->actingAs($adminA)
             ->postJson("/api/sections/{$envA['section']->id}/calculate-final-results")
             ->assertStatus(200);

        // Generate Report Card
        $this->withoutExceptionHandling();
        $response = $this->actingAs($adminA)
             ->postJson("/api/report-cards/student/{$envA['enrollment']->id}/final");
        
        $response->assertStatus(200);

        $this->assertDatabaseHas('final_subject_results', [
            'enrollment_id' => $envA['enrollment']->id,
            'course_subject_id' => $envA['assignment']->course_subject_id,
            'final_average' => 4.5
        ]);
    }
}
