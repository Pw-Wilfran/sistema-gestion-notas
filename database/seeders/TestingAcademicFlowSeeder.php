<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Institution;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\StudentGuardian;
use App\Models\Enrollment;
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\ReportObservation;
use Illuminate\Support\Facades\Hash;

class TestingAcademicFlowSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('=== Testing Academic Flow Seeder ===');

        // 1. Run QuickStartSeeder to get base data
        $this->call(QuickStartSeeder::class);
        $this->command->info('Base QuickStartSeeder completed');

        // Get base data
        $academicYear = AcademicYear::where('year', 2026)->first();
        $section6A = Section::where('name', '6-A')->first();
        $periods = Period::where('academic_year_id', $academicYear->id)->orderBy('number')->get();

        $this->command->info('Got base data');

        // 2. Create activities and grades for ALL 4 periods!
        $this->createActivitiesAndGradesForAllPeriods($section6A, $periods);
        $this->command->info('Created activities and grades for all 4 periods');

        // 3. Call our calculation services!
        $this->calculateAllResults($academicYear, $section6A, $periods);
        $this->command->info('Calculated all academic results!');

        // 4. Create test attendance
            $this->createTestAttendance($periods, $section6A);
            $this->command->info('Created test attendance');

            // 5. Create a test recovery scenario for one student
            $this->createTestRecoveryScenario($periods);
            $this->command->info('Created test recovery scenario');

        $this->command->info('=== TestingAcademicFlowSeeder completed ===');
    }

    private function createActivitiesAndGradesForAllPeriods(Section $section, $periods): void
    {
        // Delete existing activities and grades to prevent duplicates
        Grade::whereIn('enrollment_id', Enrollment::where('section_id', $section->id)->pluck('id'))->delete();
        Activity::whereIn('assignment_id', AcademicAssignment::where('section_id', $section->id)->pluck('id'))->delete();

        $assignments = AcademicAssignment::where('section_id', $section->id)->get();
        $enrollments = Enrollment::where('section_id', $section->id)->get();

        foreach ($periods as $period) {
            foreach ($assignments as $assignment) {
                // Create 3 activities per assignment per period
                $activitiesData = [
                    ['name' => "Taller 1 - Periodo {$period->number}", 'type' => 'Taller', 'percentage' => 30, 'max_score' => 5.0, 'calculation_type' => 'PERCENTAGE'],
                    ['name' => "Examen Parcial - Periodo {$period->number}", 'type' => 'Examen', 'percentage' => 40, 'max_score' => 5.0, 'calculation_type' => 'PERCENTAGE'],
                    ['name' => "Proyecto Final - Periodo {$period->number}", 'type' => 'Proyecto', 'percentage' => 30, 'max_score' => 5.0, 'calculation_type' => 'PERCENTAGE'],
                ];

                foreach ($activitiesData as $actData) {
                    $activity = Activity::firstOrCreate(
                        ['assignment_id' => $assignment->id, 'period_id' => $period->id, 'name' => $actData['name']],
                        array_merge($actData, ['is_active' => true])
                    );

                    // Create a grade for each student
                    foreach ($enrollments as $enrollment) {
                        // Give first student some failing grades for recovery test
                        if ($enrollment->id === 1) {
                            $gradeValue = ($period->number <= 2) ? rand(15, 29) / 10 : rand(30, 50) / 10;
                        } else {
                            $gradeValue = rand(30, 50) / 10;
                        }

                        Grade::firstOrCreate(
                            ['enrollment_id' => $enrollment->id, 'activity_id' => $activity->id],
                            [
                                'course_subject_id' => $assignment->course_subject_id,
                                'value' => $gradeValue,
                                'graded_by' => $assignment->teacher->user->id,
                            ]
                        );
                    }
                }
            }
        }
    }

    private function calculateAllResults(AcademicYear $academicYear, Section $section, $periods): void
    {
        // Use services to calculate PeriodResults, FinalSubjectResults, FinalResults
        $periodResultService = app(\App\Services\PeriodResultService::class);
        $finalSubjectResultService = app(\App\Services\FinalSubjectResultService::class);
        $finalResultService = app(\App\Services\FinalResultService::class);

        // First, set all periods back to ACTIVE so we can calculate
        Period::where('academic_year_id', $academicYear->id)->update(['status' => 'ACTIVE']);

        foreach ($periods as $period) {
            $periodResultService->calculateForPeriod($period->id);
            // Close each period after calculating
            $period->update(['status' => 'CLOSED']);
        }

        $enrollments = Enrollment::where('section_id', $section->id)->get();
        foreach ($enrollments as $enrollment) {
            $finalSubjectResultService->calculateAllForStudent($enrollment->id);
        }

        // Calculate Final Results and ranking
        $finalResultService->calculateForSection($section->id);
    }

    private function createTestAttendance($periods, Section $section): void
    {
        $enrollments = Enrollment::where('section_id', $section->id)->get();
        $assignments = AcademicAssignment::where('section_id', $section->id)->get();
        $statuses = ['PRESENT', 'ABSENT', 'LATE', 'JUSTIFIED'];

        foreach ($periods as $period) {
            // Generate 10 attendance records per period per student
            for ($i = 0; $i < 10; $i++) {
                foreach ($enrollments as $enrollment) {
                    $assignment = $assignments->random();
                    \App\Models\Attendance::firstOrCreate(
                        [
                            'enrollment_id' => $enrollment->id,
                            'period_id' => $period->id,
                            'assignment_id' => $assignment->id,
                            'date' => $period->start_date->addDays(rand(0, $period->end_date->diffInDays($period->start_date))),
                        ],
                        [
                            'status' => $statuses[array_rand($statuses)],
                        ]
                    );
                }
            }
        }
    }

    private function createTestRecoveryScenario($periods): void
    {
        $enrollment = Enrollment::find(1);
        $period1 = $periods->first();
        $mathCourseSubject = CourseSubject::whereHas('subject', function ($q) {
            $q->where('code', 'MAT');
        })->first();
        $periodResult = \App\Models\PeriodResult::where('enrollment_id', 1)
            ->where('period_id', $period1->id)
            ->where('course_subject_id', $mathCourseSubject->id)
            ->first();

        if ($periodResult && $periodResult->is_failed) {
            \App\Models\Recovery::firstOrCreate(
                ['period_result_id' => $periodResult->id],
                [
                    'enrollment_id' => $enrollment->id,
                    'period_id' => $period1->id,
                    'course_subject_id' => $mathCourseSubject->id,
                    'recovery_score' => 4.2,
                    'recovery_date' => now()->addDays(15),
                    'status' => 'APPROVED',
                ]
            );
        }
    }
}
