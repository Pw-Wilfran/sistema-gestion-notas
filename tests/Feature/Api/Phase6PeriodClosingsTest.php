<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\Role;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase6PeriodClosingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    /**
     * @return array{
     *     institution: Institution,
     *     teacher: Teacher,
     *     user: User,
     *     assignment: AcademicAssignment,
     *     period: Period,
     *     enrollment: Enrollment,
     *     activity: \App\Models\Activity
     * }
     */
    protected function createBaseStructure(): array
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

        /** @var User $user */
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

        /** @var User $studentUser */
        $studentUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        DB::table('role_users')->insert(['role_id' => $studentRole->id, 'user_id' => $studentUser->id]);
        $student = \App\Models\Student::create(['institution_id' => $institution->id, 'user_id' => $studentUser->id, 'document' => '987654321', 'is_active' => true]);
        
        $enrollment = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $sectionA->id,
            'enrollment_date' => '2026-01-01',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);
        
        $activity = \App\Models\Activity::create([
            'institution_id' => $institution->id,
            'assignment_id' => $assignment->id,
            'period_id' => $period->id,
            'name' => 'Examen 1',
            'percentage' => 100,
            'type' => 'COGNITIVE',
            'is_active' => true
        ]);

        return [
            'institution' => $institution,
            'teacher' => $teacher,
            'user' => $user,
            'assignment' => $assignment,
            'period' => $period,
            'enrollment' => $enrollment,
            'activity' => $activity
        ];
    }

    public function test_period_closing_state_transitions()
    {
        $data = $this->createBaseStructure();
        
        /** @var User $user */
        $user = $data['user'];
        $this->actingAs($user);
        
        // --- 1. GRADES ABIERTAS ---
        $response = $this->postJson("/api/activities/{$data['activity']->id}/grades/bulk", [
            'period_id' => $data['period']->id,
            'grades' => [
                ['enrollment_id' => $data['enrollment']->id, 'value' => 4.5]
            ]
        ]);
        $response->assertStatus(200);

        // --- 2. GRADES CERRADAS ---
        // Insertamos un PeriodClosing
        $closing = PeriodClosing::create([
            'institution_id' => $data['institution']->id,
            'period_id' => $data['period']->id,
            'closed_by' => $data['user']->id,
            'grades_closed' => true,
            'recoveries_enabled' => false
        ]);

        $response = $this->postJson("/api/activities/{$data['activity']->id}/grades/bulk", [
            'period_id' => $data['period']->id,
            'grades' => [
                ['enrollment_id' => $data['enrollment']->id, 'value' => 4.6]
            ]
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['period']);
                 
        // --- 3. ATTENDANCE ABIERTA ---
        // Borramos el PeriodClosing para simular que está abierto
        $closing->delete();
        
        $response = $this->postJson("/api/assignments/{$data['assignment']->id}/attendances/bulk", [
            'period_id' => $data['period']->id,
            'date' => '2026-02-02',
            'attendances' => [
                ['enrollment_id' => $data['enrollment']->id, 'status' => 'PRESENT']
            ]
        ]);
        $response->assertStatus(200);
        
        // --- 4. ATTENDANCE CERRADA ---
        $closing = PeriodClosing::create([
            'institution_id' => $data['institution']->id,
            'period_id' => $data['period']->id,
            'closed_by' => $data['user']->id,
            'grades_closed' => true,
            'recoveries_enabled' => false
        ]);
        
        $response = $this->postJson("/api/assignments/{$data['assignment']->id}/attendances/bulk", [
            'period_id' => $data['period']->id,
            'date' => '2026-02-02',
            'attendances' => [
                ['enrollment_id' => $data['enrollment']->id, 'status' => 'PRESENT']
            ]
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['period']);
                 
        // --- 5. RECOVERIES DISABLED ---
        $response = $this->postJson("/api/recoveries", [
            'enrollment_id' => $data['enrollment']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'teacher_id' => $data['teacher']->id,
            'recovery_score' => 3.5,
            'observation' => 'Recuperación 1'
        ]);
        $response->assertStatus(422)
                 ->assertJson(['message' => 'El registro de recuperaciones no está habilitado para este periodo.']);
                 
        // --- 6. RECOVERIES ENABLED ---
        $closing->update(['recoveries_enabled' => true]);
        
        \App\Models\PeriodResult::updateOrCreate(
            [
                'enrollment_id' => $data['enrollment']->id,
                'course_subject_id' => $data['assignment']->course_subject_id,
                'period_id' => $data['period']->id,
            ],
            [
                'institution_id' => $data['institution']->id,
                'subject_average' => 2.0,
                'approval_status' => 'FAILED',
            ]
        );
        
        $response = $this->postJson("/api/recoveries", [
            'enrollment_id' => $data['enrollment']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'teacher_id' => $data['teacher']->id,
            'recovery_score' => 3.5,
            'observation' => 'Recuperación 1'
        ]);
        $response->assertStatus(201); // Created
    }
}
