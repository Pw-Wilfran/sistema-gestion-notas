<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        $activities = Activity::with('assignment')->get();
        $teacher = User::whereHas('roles', fn($q) => $q->where('name', 'DOCENTE'))->first();

        foreach ($activities as $activity) {
            $assignment = $activity->assignment;
            // Get all enrollments for this assignment's section
            $enrollments = Enrollment::where('section_id', $assignment->section_id)->get();
            
            foreach ($enrollments as $enrollment) {
                Grade::create([
                    'enrollment_id' => $enrollment->id,
                    'activity_id' => $activity->id,
                    'course_subject_id' => $assignment->course_subject_id,
                    'value' => fake()->randomFloat(2, 1, 5),
                    'graded_by' => $teacher->id,
                ]);
            }
        }
    }
}
