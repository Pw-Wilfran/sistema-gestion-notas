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
use App\Models\PeriodResult;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use App\Enums\ReportType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6ReportCardConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    public function test_report_builder_uses_consolidated_results_not_grades()
    {
        $institution = Institution::create(['name' => 'Colegio Test', 'is_active' => true]);
        
        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Sistema',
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
            'name' => 'Period 1',
            'number' => 1,
            'percentage' => 100,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-30',
            'status' => 'CLOSED',
            'is_active' => true
        ]);

        $course = Course::create(['institution_id' => $institution->id, 'name' => 'Grado 1', 'level' => 'PRIMARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true]);
        $section = Section::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'academic_year_id' => $academicYear->id, 'name' => '1A', 'is_active' => true]);
        
        $studentUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $student = Student::create(['institution_id' => $institution->id, 'user_id' => $studentUser->id, 'document' => '111222', 'is_active' => true]);
        
        $enrollment = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'enrollment_date' => '2026-01-01',
            'status' => 'ACTIVE',
            'is_active' => true
        ]);

        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Area 1', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Subj 1', 'code' => 'S1', 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $subject->id, 'weekly_hours' => 2, 'annual_hours' => 80, 'is_active' => true]);
        
        $teacherUser = User::factory()->create(['institution_id' => $institution->id, 'is_active' => true]);
        $teacher = Teacher::create(['institution_id' => $institution->id, 'user_id' => $teacherUser->id, 'document' => 'T123', 'is_active' => true]);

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
            'name' => 'Tarea',
            'percentage' => 100,
            'is_active' => true
        ]);

        // 1. RAW GRADE IS 1.0 (FAILED)
        Grade::create([
            'institution_id' => $institution->id,
            'enrollment_id' => $enrollment->id,
            'activity_id' => $activity->id,
            'value' => 1.0,
            'graded_by' => $teacherUser->id
        ]);

        // 2. CONSOLIDATED PERIOD RESULT IS 4.5 (PASSED)
        // This represents a "Logical Immutability" check:
        // Even if a grade is modified or exists differently, the Report Card
        // should ALWAYS show the consolidated PeriodResult.
        PeriodResult::create([
            'institution_id' => $institution->id,
            'enrollment_id' => $enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'period_id' => $period->id,
            'subject_average' => 4.5,
            'status' => 'PASSED',
        ]);

        // Build Report Data
        $builder = new ReportDataBuilder(new StudentSummaryService());
        
        // ReportType enum is passed directly if it's enum
        $reportData = $builder->buildReportData($enrollment, $period, ReportType::PERIOD);
        
        // Verify Subjects
        $this->assertNotEmpty($reportData->subjects);
        $subjectRow = $reportData->subjects->first();
        
        // The subject score should be 4.5, NOT 1.0
        // We look at scores for period 1
        $periodScore = $subjectRow->scores[$period->id] ?? null;
        
        $this->assertEquals(4.5, $periodScore);
    }
}
