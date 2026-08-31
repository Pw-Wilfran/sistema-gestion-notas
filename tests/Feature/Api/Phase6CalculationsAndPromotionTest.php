<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\Teacher;
use App\Models\User;
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\GradeCalculationService;
use App\Services\PeriodResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase6CalculationsAndPromotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    protected function setupEnvironment()
    {
        $institution = Institution::create(['name' => 'Colegio Calc', 'is_active' => true]);
        
        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'decimal_places' => 2,
            'is_active' => true,
        ]);
        
        $academicYear = AcademicYear::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);

        $course = Course::create(['institution_id' => $institution->id, 'name' => 'Séptimo', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $section = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '7A', 'is_active' => true]);
        
        $studentUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $student = \App\Models\Student::create(['institution_id' => $institution->id, 'user_id' => $studentUser->id, 'document' => '111222', 'is_active' => true]);
        $enrollment = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'enrollment_date' => '2026-01-01',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);

        return compact('institution', 'gradingSystem', 'academicYear', 'course', 'section', 'enrollment');
    }

    public function test_period_and_final_calculations()
    {
        $env = $this->setupEnvironment();
        
        // 4 periodos de 25%
        $periods = [];
        for ($i = 1; $i <= 4; $i++) {
            $periods[] = Period::create([
                'institution_id' => $env['institution']->id,
                'academic_year_id' => $env['academicYear']->id,
                'name' => "Period $i",
                'number' => $i,
                'percentage' => 25,
                'start_date' => "2026-0$i-01",
                'end_date' => "2026-0$i-28",
                'status' => 'CLOSED',
                'is_active' => true
            ]);
        }

        // Crear Subject and Assignment
        $area = \App\Models\Area::create(['institution_id' => $env['institution']->id, 'name' => 'Area1', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $env['institution']->id, 'area_id' => $area->id, 'name' => 'Subject1', 'code' => 'SUB1', 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $env['institution']->id, 'course_id' => $env['course']->id, 'subject_id' => $subject->id, 'weekly_hours' => 4, 'annual_hours' => 160, 'is_active' => true]);
        
        // Simulate period results
        // P1: 4.0, P2: 3.5, P3: 4.2, P4: 3.8 => Avg: 3.875 -> 3.88
        $grades = [4.0, 3.5, 4.2, 3.8];
        foreach ($periods as $idx => $period) {
            PeriodResult::create([
                'institution_id' => $env['institution']->id,
                'enrollment_id' => $env['enrollment']->id,
                'course_subject_id' => $courseSubject->id,
                'period_id' => $period->id,
                'subject_average' => $grades[$idx],
                'status' => $grades[$idx] >= 3.0 ? 'PASSED' : 'FAILED',
            ]);
            
            // PeriodClosing required by FinalSubjectResultService
            \App\Models\PeriodClosing::create([
                'institution_id' => $env['institution']->id,
                'period_id' => $period->id,
                'closed_by' => 1,
                'grades_closed' => true
            ]);
        }

        $subjectService = app(FinalSubjectResultService::class);
        $finalSubjResult = $subjectService->calculateForStudentAndSubject($env['enrollment']->id, $courseSubject->id);

        $this->assertEqualsWithDelta(3.88, $finalSubjResult->final_average, 0.01);
    }

    public function test_promotion_limits()
    {
        $env = $this->setupEnvironment();
        
        $area = \App\Models\Area::create(['institution_id' => $env['institution']->id, 'name' => 'Area1', 'is_active' => true]);
        
        // Create 3 subjects
        $subjects = [];
        for ($i = 1; $i <= 3; $i++) {
            $subj = Subject::create(['institution_id' => $env['institution']->id, 'area_id' => $area->id, 'name' => "Subj$i", 'code' => "S$i", 'is_active' => true]);
            $cs = CourseSubject::create(['institution_id' => $env['institution']->id, 'course_id' => $env['course']->id, 'subject_id' => $subj->id, 'weekly_hours' => 4, 'annual_hours' => 160, 'is_active' => true]);
            $subjects[] = $cs;
        }

        // Subj 1: FAILED (2.0)
        // Subj 2: PASSED (4.0)
        // Subj 3: PASSED (4.0)
        FinalSubjectResult::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment']->id,
            'course_subject_id' => $subjects[0]->id,
            'final_average' => 2.0,
            'is_failed' => true
        ]);
        FinalSubjectResult::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment']->id,
            'course_subject_id' => $subjects[1]->id,
            'final_average' => 4.0,
            'is_failed' => false
        ]);
        FinalSubjectResult::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment']->id,
            'course_subject_id' => $subjects[2]->id,
            'final_average' => 5.0,
            'is_failed' => false
        ]);

        $finalService = app(FinalResultService::class);

        // Scenario 1: max failed allowed = 0
        SystemSetting::updateOrCreate(['institution_id' => $env['institution']->id, 'key' => 'max_failed_subjects_for_promotion'], ['value' => '0', 'type' => 'number']);
        $result = $finalService->calculateForStudent($env['enrollment']->id);
        $this->assertFalse($result->is_promoted);
        $this->assertEquals('FAILED', $result->final_status);

        // Scenario 2: max failed allowed = 1
        SystemSetting::updateOrCreate(['institution_id' => $env['institution']->id, 'key' => 'max_failed_subjects_for_promotion'], ['value' => '1', 'type' => 'number']);
        $result = $finalService->calculateForStudent($env['enrollment']->id);
        $this->assertTrue($result->is_promoted);
        $this->assertEquals('APPROVED', $result->final_status);
        
        // Let's fail another subject
        FinalSubjectResult::where('course_subject_id', $subjects[1]->id)->update(['final_average' => 2.5, 'is_failed' => true]);
        
        // Now failed subjects = 2. Max allowed = 1.
        $result = $finalService->calculateForStudent($env['enrollment']->id);
        $this->assertFalse($result->is_promoted);
        $this->assertEquals('FAILED', $result->final_status);
        
        // Scenario 3: max failed allowed = 2
        SystemSetting::updateOrCreate(['institution_id' => $env['institution']->id, 'key' => 'max_failed_subjects_for_promotion'], ['value' => '2', 'type' => 'number']);
        $result = $finalService->calculateForStudent($env['enrollment']->id);
        $this->assertTrue($result->is_promoted);
        $this->assertEquals('APPROVED', $result->final_status);
    }
}
