<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\EnrollmentSubject;
use Illuminate\Support\Facades\DB;

class EnrollmentSubjectService
{
    public function generateForEnrollment(
        Enrollment $enrollment
    ): void
    {
        DB::transaction(function () use ($enrollment) {

            $courseId = $enrollment
                ->section
                ->course_id;

            $courseSubjects = CourseSubject::query()
                ->where('course_id', $courseId)
                ->where('is_active', true)
                ->get();

            foreach ($courseSubjects as $courseSubject) {

                EnrollmentSubject::firstOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'course_subject_id' => $courseSubject->id,
                        'period_id' => null,
                    ],
                    [
                        'rotation_group_id' => null,
                        'type' => $courseSubject->is_required
                            ? 'REQUIRED'
                            : 'ELECTIVE',
                        'status' => 'ENROLLED',
                        'selected_at' => now(),
                        'is_active' => true,
                    ]
                );
            }
        });
    }

    public function deactivate(
        EnrollmentSubject $enrollmentSubject
    ): EnrollmentSubject
    {
        $enrollmentSubject->update([
            'is_active' => false,
        ]);

        return $enrollmentSubject->fresh();
    }

    public function activate(
        EnrollmentSubject $enrollmentSubject
    ): EnrollmentSubject
    {
        $enrollmentSubject->update([
            'is_active' => true,
        ]);

        return $enrollmentSubject->fresh();
    }
}