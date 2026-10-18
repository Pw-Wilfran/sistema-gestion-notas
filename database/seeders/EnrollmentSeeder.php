<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $students = Student::all();
        $sections = Section::all();
        $academicYear = AcademicYear::first();
        $institution = \App\Models\Institution::first();

        if ($students->isEmpty() || $sections->isEmpty() || !$academicYear) {
            $this->command->warn('⚠️ No hay estudiantes, secciones o año académico para matricular.');
            return;
        }

        $sectionCounts = [];
        $totalEnrolled = 0;

        foreach ($students as $index => $student) {
            $section = $sections[$index % $sections->count()];
            $sectionId = $section->id;

            if (!isset($sectionCounts[$sectionId])) {
                $sectionCounts[$sectionId] = 0;
            }
            $sectionCounts[$sectionId]++;
            $listNumber = $sectionCounts[$sectionId];

            Enrollment::updateOrCreate(
                [
                    'institution_id'   => $institution->id,
                    'student_id'       => $student->id,
                    'academic_year_id' => $academicYear->id,
                ],
                [
                    'section_id'      => $sectionId,
                    'enrollment_date' => $academicYear->start_date,
                    'list_number'     => $listNumber,
                    'status'          => 'ACTIVE',
                    'is_active'       => true,
                ]
            );
            $totalEnrolled++;
        }

        $this->command->info("✅ Se matricularon {$totalEnrolled} estudiantes en estado ACTIVE a través de {$sections->count()} secciones.");
    }
}
