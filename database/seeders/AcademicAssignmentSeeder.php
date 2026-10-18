<?php

namespace Database\Seeders;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\CourseSubject;
use App\Models\Institution;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class AcademicAssignmentSeeder extends Seeder
{
    /**
     * Asigna a los 10 docentes a todas las 15 materias de cada una de las 12 secciones (6° a 11°).
     * Total: 12 secciones * 15 materias = 180 asignaciones académicas completas y activas.
     */
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = User::where('username', 'admin')->first();
        if ($admin && !Auth::check()) {
            Auth::login($admin);
        }

        $institution = Institution::first();
        $academicYear = AcademicYear::first();
        $teachers = Teacher::where('is_active', true)->get();
        $sections = Section::with('course')->get();

        if ($teachers->isEmpty() || $sections->isEmpty() || !$academicYear) {
            $this->command->warn('⚠️ No se pueden crear asignaciones académicas: faltan docentes, secciones o año académico.');
            return;
        }

        $teacherCount = $teachers->count();
        $teacherIndex = 0;
        $totalCreated = 0;

        foreach ($sections as $section) {
            // Obtener las 15 materias asignadas a este grado
            $courseSubjects = CourseSubject::where('course_id', $section->course_id)
                ->where('is_active', true)
                ->get();

            foreach ($courseSubjects as $courseSubject) {
                $teacher = $teachers[$teacherIndex % $teacherCount];

                AcademicAssignment::updateOrCreate(
                    [
                        'institution_id'    => $institution->id,
                        'academic_year_id'  => $academicYear->id,
                        'section_id'        => $section->id,
                        'course_subject_id' => $courseSubject->id,
                    ],
                    [
                        'teacher_id'        => $teacher->id,
                        'rotation_group_id' => null,
                        'is_active'         => true,
                    ]
                );

                $teacherIndex++;
                $totalCreated++;
            }
        }

        $this->command->info("✅ Se generaron/verificaron {$totalCreated} asignaciones académicas para 12 secciones y 15 materias.");
    }
}
