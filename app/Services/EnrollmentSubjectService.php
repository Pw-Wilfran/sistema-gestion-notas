<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\EnrollmentSubject;
use App\Models\Grade;
use App\Models\Attendance;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\Recovery;
use App\Models\ReportObservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        $enrollment = $enrollmentSubject->enrollment;
        if ($enrollment && $enrollment->academicYear && $enrollment->academicYear->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'enrollment_subject' => 'No se puede modificar una materia de matrícula en un año académico cerrado.',
            ]);
        }

        $enrollmentId    = $enrollmentSubject->enrollment_id;
        $courseSubjectId = $enrollmentSubject->course_subject_id;

        // 1. Grade
        $hasGrades = Grade::where('enrollment_id', $enrollmentId)
            ->whereHas('activity.assignment', fn($q) => $q->where('course_subject_id', $courseSubjectId))
            ->exists();

        // 2. Attendance
        $hasAttendances = Attendance::where('enrollment_id', $enrollmentId)
            ->whereHas('assignment', fn($q) => $q->where('course_subject_id', $courseSubjectId))
            ->exists();

        // 3. PeriodResult
        $hasPeriodResults = PeriodResult::where('enrollment_id', $enrollmentId)
            ->where('course_subject_id', $courseSubjectId)
            ->exists();

        // 4. FinalSubjectResult
        $hasFinalResults = FinalSubjectResult::where('enrollment_id', $enrollmentId)
            ->where('course_subject_id', $courseSubjectId)
            ->exists();

        // 5. Recovery
        $hasRecoveries = Recovery::where('enrollment_id', $enrollmentId)
            ->whereHas('assignment', fn($q) => $q->where('course_subject_id', $courseSubjectId))
            ->exists();

        // 6. ReportObservation
        $hasObservations = ReportObservation::where('enrollment_id', $enrollmentId)
            ->where('course_subject_id', $courseSubjectId)
            ->exists();

        if ($hasGrades || $hasAttendances || $hasPeriodResults || $hasFinalResults || $hasRecoveries || $hasObservations) {
            throw ValidationException::withMessages([
                'enrollment_subject' => 'No se puede desactivar la materia porque el estudiante ya registra calificaciones, asistencias, recuperaciones o resultados académicos asociados.',
            ]);
        }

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