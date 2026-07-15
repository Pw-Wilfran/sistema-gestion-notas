<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\EnrollmentSubject;
use Illuminate\Database\Seeder;

class EnrollmentSubjectSeeder extends Seeder
{
    public function run(): void
    {
        $enrollments = Enrollment::with('section.course')->get();

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->section->course;
            $courseSubjects = CourseSubject::where('course_id', $course->id)->get();

            foreach ($courseSubjects as $courseSubject) {
                EnrollmentSubject::create([
                    'enrollment_id'     => $enrollment->id,
                    'course_subject_id' => $courseSubject->id,
                    'type'              => $courseSubject->is_required ? 'REQUIRED' : 'ELECTIVE',
                    'status'            => 'ENROLLED',
                    'selected_at'       => $enrollment->enrollment_date,
                    'is_active'         => true,
                ]);
            }
        }
    }
}
