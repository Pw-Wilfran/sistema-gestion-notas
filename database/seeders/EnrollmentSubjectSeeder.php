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
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $enrollments = Enrollment::with('section.course')->get();
        $institution = \App\Models\Institution::first();
        $totalInscribed = 0;

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->section->course;
            $courseSubjects = CourseSubject::with('subject')
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->get();

            foreach ($courseSubjects as $courseSubject) {
                EnrollmentSubject::updateOrCreate(
                    [
                        'enrollment_id'     => $enrollment->id,
                        'course_subject_id' => $courseSubject->id,
                        'period_id'         => null,
                    ],
                    [
                        'type'        => $courseSubject->is_required ? 'REQUIRED' : 'ELECTIVE',
                        'status'      => 'ENROLLED',
                        'selected_at' => $enrollment->enrollment_date,
                        'is_active'   => true,
                    ]
                );
                $totalInscribed++;
            }
        }

        $this->command->info("✅ Se inscribieron {$totalInscribed} asignaturas en total (15 materias por estudiante en todos los grados).");
    }
}
