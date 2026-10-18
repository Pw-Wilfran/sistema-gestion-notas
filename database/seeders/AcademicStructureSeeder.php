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

        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        // 1. Crear Áreas (9 Áreas obligatorias y fundamentales según Ley 115 / MEN)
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

        // 3. Crear exactamente 15 Materias (Plan de estudios equilibrado de 30 horas semanales)
        $subjectsData = [
            ['name' => 'Matemáticas', 'code' => 'MAT', 'area' => 'Ciencias Exactas y Matemáticas', 'weekly_hours' => 4],
            ['name' => 'Geometría y Estadística', 'code' => 'GEO', 'area' => 'Ciencias Exactas y Matemáticas', 'weekly_hours' => 2],
            ['name' => 'Lengua Castellana', 'code' => 'ESP', 'area' => 'Humanidades y Lengua Castellana', 'weekly_hours' => 4],
            ['name' => 'Inglés', 'code' => 'ING', 'area' => 'Idiomas Extranjeros', 'weekly_hours' => 3],
            ['name' => 'Biología y Educación Ambiental', 'code' => 'BIO', 'area' => 'Ciencias Naturales y Educación Ambiental', 'weekly_hours' => 3],
            ['name' => 'Química', 'code' => 'QUI', 'area' => 'Ciencias Naturales y Educación Ambiental', 'weekly_hours' => 2],
            ['name' => 'Física', 'code' => 'FIS', 'area' => 'Ciencias Naturales y Educación Ambiental', 'weekly_hours' => 2],
            ['name' => 'Ciencias Sociales', 'code' => 'SOC', 'area' => 'Ciencias Sociales y Humanas', 'weekly_hours' => 3],
            ['name' => 'Filosofía', 'code' => 'FIL', 'area' => 'Ciencias Sociales y Humanas', 'weekly_hours' => 2],
            ['name' => 'Ciencias Económicas y Políticas', 'code' => 'ECO', 'area' => 'Ciencias Sociales y Humanas', 'weekly_hours' => 1],
            ['name' => 'Tecnología e Informática', 'code' => 'INF', 'area' => 'Tecnología e Informática', 'weekly_hours' => 2],
            ['name' => 'Educación Física y Deportes', 'code' => 'EDF', 'area' => 'Educación Física y Deportes', 'weekly_hours' => 2],
            ['name' => 'Educación Artística', 'code' => 'ART', 'area' => 'Educación Artística', 'weekly_hours' => 2],
            ['name' => 'Ética y Valores Humanos', 'code' => 'ETI', 'area' => 'Ética, Valores y Religión', 'weekly_hours' => 1],
            ['name' => 'Educación Religiosa', 'code' => 'REL', 'area' => 'Ética, Valores y Religión', 'weekly_hours' => 1],
        ];

        $subjectModels = [];
        foreach ($subjectsData as $s) {
            $areaId = $areas[$s['area']]->id;
            $subjectModels[] = [
                'model' => Subject::updateOrCreate(
                    ['code' => $s['code'], 'institution_id' => $institution->id],
                    [
                        'area_id' => $areaId,
                        'name' => $s['name'],
                        'is_active' => true,
                    ]
                ),
                'weekly_hours' => $s['weekly_hours'],
            ];
        }

        // 4. Crear Secciones (A y B por cada curso) y vincular las 15 materias a cada curso (CourseSubject)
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

            // Desactivar cualquier materia antigua del curso que no forme parte de las 15 oficiales
            $activeSubjectIds = collect($subjectModels)->pluck('model.id')->all();
            CourseSubject::where('course_id', $course->id)
                ->whereNotIn('subject_id', $activeSubjectIds)
                ->update(['is_active' => false]);

            // Asignar las 15 materias al curso con intensidad horaria y nota mínima aprobatoria
            foreach ($subjectModels as $sItem) {
                $subject = $sItem['model'];
                $weeklyHours = $sItem['weekly_hours'];

                CourseSubject::updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'institution_id' => $institution->id,
                        'weekly_hours' => $weeklyHours,
                        'annual_hours' => $weeklyHours * 40,
                        'passing_score' => 3.0,
                        'is_required' => true,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
