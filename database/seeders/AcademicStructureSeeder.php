<?php

namespace Database\Seeders;

use App\Models\Area;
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

        // 1. Crear Áreas (10 Áreas organizadas según MEN)
        $areasData = [
            'Ciencias Exactas y Matemáticas',
            'Humanidades y Lengua Castellana',
            'Idiomas Extranjeros',
            'Ciencias Naturales y Educación Ambiental',
            'Ciencias Sociales y Humanas',
            'Tecnología e Informática',
            'Educación Física y Deportes',
            'Educación Artística',
            'Ética, Valores y Religión',
            'Educación Técnica y Especialidades',
        ];

        $areas = [];
        foreach ($areasData as $name) {
            $areas[$name] = Area::updateOrCreate(
                ['name' => $name, 'institution_id' => $institution->id],
                ['is_active' => true]
            );
        }

        // 2. Crear Cursos (6° a 11°)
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

        // 3. Crear exactamente 18 Materias
        $subjectsData = [
            ['name' => 'Matemáticas', 'code' => 'MAT', 'area' => 'Ciencias Exactas y Matemáticas'],
            ['name' => 'Geometría y Estadística', 'code' => 'GEO', 'area' => 'Ciencias Exactas y Matemáticas'],
            ['name' => 'Lengua Castellana', 'code' => 'ESP', 'area' => 'Humanidades y Lengua Castellana'],
            ['name' => 'Comprensión Lectora', 'code' => 'LEC', 'area' => 'Humanidades y Lengua Castellana'],
            ['name' => 'Inglés', 'code' => 'ING', 'area' => 'Idiomas Extranjeros'],
            ['name' => 'Biología', 'code' => 'BIO', 'area' => 'Ciencias Naturales y Educación Ambiental'],
            ['name' => 'Química', 'code' => 'QUI', 'area' => 'Ciencias Naturales y Educación Ambiental'],
            ['name' => 'Física', 'code' => 'FIS', 'area' => 'Ciencias Naturales y Educación Ambiental'],
            ['name' => 'Ciencias Sociales', 'code' => 'SOC', 'area' => 'Ciencias Sociales y Humanas'],
            ['name' => 'Filosofía', 'code' => 'FIL', 'area' => 'Ciencias Sociales y Humanas'],
            ['name' => 'Ciencias Económicas y Políticas', 'code' => 'ECO', 'area' => 'Ciencias Sociales y Humanas'],
            ['name' => 'Tecnología e Informática', 'code' => 'INF', 'area' => 'Tecnología e Informática'],
            ['name' => 'Educación Física', 'code' => 'EDF', 'area' => 'Educación Física y Deportes'],
            ['name' => 'Educación Artística', 'code' => 'ART', 'area' => 'Educación Artística'],
            ['name' => 'Ética y Valores Humanos', 'code' => 'ETI', 'area' => 'Ética, Valores y Religión'],
            ['name' => 'Educación Religiosa', 'code' => 'REL', 'area' => 'Ética, Valores y Religión'],
            ['name' => 'Ebanistería', 'code' => 'EBA', 'area' => 'Educación Técnica y Especialidades'],
            ['name' => 'Metalmecánica', 'code' => 'MET', 'area' => 'Educación Técnica y Especialidades'],
        ];

        $subjectModels = [];
        foreach ($subjectsData as $s) {
            $areaId = $areas[$s['area']]->id;
            $subjectModels[] = Subject::updateOrCreate(
                ['code' => $s['code'], 'institution_id' => $institution->id],
                [
                    'area_id' => $areaId,
                    'name' => $s['name'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Crear Secciones (A y B por cada curso) y vincular las 18 materias al curso (CourseSubject)
        foreach ($courseModels as $course) {
            foreach (['A', 'B'] as $secName) {
                Section::updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'academic_year_id' => $academicYear->id,
                        'name' => $secName,
                    ],
                    [
                        'institution_id' => $institution->id,
                        'shift' => 'FULL',
                        'capacity' => 35,
                        'is_active' => true,
                    ]
                );
            }

            // Asignar las 18 materias al curso
            foreach ($subjectModels as $subject) {
                CourseSubject::updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'institution_id' => $institution->id,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
