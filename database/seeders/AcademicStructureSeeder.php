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
        $institution = \App\Models\Institution::first();
        
        // 1. Crear Areas
        $area = \App\Models\Area::updateOrCreate(
            ['name' => 'General', 'institution_id' => $institution->id],
            ['is_active' => true]
        );
        
        // 2. Crear Cursos
        $courses = [
            ['name' => '6°', 'level' => 6, 'academic_stage' => 'BASIC_SECONDARY'],
            ['name' => '7°', 'level' => 7, 'academic_stage' => 'BASIC_SECONDARY'],
            ['name' => '8°', 'level' => 8, 'academic_stage' => 'BASIC_SECONDARY'],
            ['name' => '9°', 'level' => 9, 'academic_stage' => 'BASIC_SECONDARY'],
            ['name' => '10°', 'level' => 10, 'academic_stage' => 'ACADEMIC'],
            ['name' => '11°', 'level' => 11, 'academic_stage' => 'ACADEMIC'],
        ];

        $courseModels = [];
        foreach ($courses as $courseData) {
            $courseModels[] = Course::updateOrCreate(
                ['level' => $courseData['level'], 'institution_id' => $institution->id],
                [
                    'name' => $courseData['name'],
                    'academic_stage' => $courseData['academic_stage'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Crear Materias (Total 14)
        $subjects = [
            ['name' => 'Matemáticas', 'code' => 'MAT'],
            ['name' => 'Español', 'code' => 'ESP'],
            ['name' => 'Inglés', 'code' => 'ING'],
            ['name' => 'Ciencias Naturales', 'code' => 'CIE'],
            ['name' => 'Sociales', 'code' => 'SOC'],
            ['name' => 'Informática', 'code' => 'INF'],
            ['name' => 'Educación Física', 'code' => 'EDF'],
            ['name' => 'Educación Ética', 'code' => 'EDE'],
            ['name' => 'Religión', 'code' => 'REL'],
            ['name' => 'Educación Artística', 'code' => 'ART'],
            ['name' => 'Física', 'code' => 'FIS'],
            ['name' => 'Química', 'code' => 'QUI'],
            ['name' => 'Filosofía', 'code' => 'FIL'],
            ['name' => 'Economía y Política', 'code' => 'ECO'],
        ];

        $subjectModels = [];
        foreach ($subjects as $subjectData) {
            $subjectModels[] = Subject::updateOrCreate(
                ['code' => $subjectData['code'], 'area_id' => $area->id],
                [
                    'area_id' => $area->id,
                    'name' => $subjectData['name'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Crear Secciones y Asignaciones de Materias
        foreach ($courseModels as $course) {
            // Crear una sección por curso (A
            $section = Section::updateOrCreate(
                [
                    'course_id' => $course->id,
                    'academic_year_id' => $academicYear->id,
                    'name' => 'A',
                ],
                [
                    'shift' => 'FULL',
                    'is_active' => true,
                ]
            );

            // Asignar todas las materias al curso
            foreach ($subjectModels as $subject) {
                CourseSubject::updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
