<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Section;
use App\Models\Subject;
use App\Models\CourseSubject;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = \App\Models\AcademicYear::first();
        
        // 1. Crear Areas
        $area = \App\Models\Area::create([
            'name' => 'General',
            'is_active' => true,
        ]);
        
        // 2. Crear Cursos
        $courses = [
            ['name' => '6°', 'level' => 6],
            ['name' => '7°', 'level' => 7],
            ['name' => '8°', 'level' => 8],
            ['name' => '9°', 'level' => 9],
            ['name' => '10°', 'level' => 10],
            ['name' => '11°', 'level' => 11],
        ];

        $courseModels = [];
        foreach ($courses as $courseData) {
            $courseModels[] = Course::create([
                'name' => $courseData['name'],
                'level' => $courseData['level'],
                'is_active' => true,
            ]);
        }

        // 3. Crear Materias
        $subjects = [
            ['name' => 'Matemáticas', 'code' => 'MAT'],
            ['name' => 'Español', 'code' => 'ESP'],
            ['name' => 'Inglés', 'code' => 'ING'],
            ['name' => 'Ciencias Naturales', 'code' => 'CIE'],
            ['name' => 'Sociales', 'code' => 'SOC'],
            ['name' => 'Informática', 'code' => 'INF'],
            ['name' => 'Educación Física', 'code' => 'EDF'],
            ['name' => 'Educación Ética', 'code' => 'EDE'],
        ];

        $subjectModels = [];
        foreach ($subjects as $subjectData) {
            $subjectModels[] = Subject::create([
                'area_id' => $area->id,
                'name' => $subjectData['name'],
                'code' => $subjectData['code'],
                'is_active' => true,
            ]);
        }

        // 3. Crear Secciones y Asignaciones de Materias
        foreach ($courseModels as $course) {
            // Crear una sección por curso (A
            $section = Section::create([
                'course_id' => $course->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'A',
                'shift' => 'FULL',
                'is_active' => true,
            ]);

            // Asignar todas las materias al curso
            foreach ($subjectModels as $subject) {
                CourseSubject::create([
                    'course_id' => $course->id,
                    'subject_id' => $subject->id,
                    'is_active' => true,
                ]);
            }
        }
    }
}
