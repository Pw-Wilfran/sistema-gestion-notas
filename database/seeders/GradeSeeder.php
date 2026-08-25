<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        // Traemos las actividades con su asignación y el docente correspondiente
        $activities = Activity::with('assignment.teacher')->get();
        
        // Docente de respaldo por si alguna asignación no lo tiene
        $fallbackTeacher = User::whereHas('roles', fn($q) => $q->where('name', 'DOCENTE'))->first();

        foreach ($activities as $activity) {
            $assignment = $activity->assignment;
            
            if (!$assignment) {
                continue;
            }

            // Usar el ID del usuario asociado al docente de la asignación
            $gradedBy = $assignment->teacher ? $assignment->teacher->user_id : $fallbackTeacher->id;
            
            // Obtener matrículas usando el helper de AcademicAssignment
            // Esto cubre tanto secciones regulares como grupos de rotación
            $enrollments = $assignment->getEnrollments();
            
            foreach ($enrollments as $enrollment) {
                // Generar notas un poco más realistas con 1 decimal (ej: 3.5, 4.0, 4.8)
                // Sesgamos un poco hacia notas aprobatorias o típicas
                $value = fake()->randomElement([
                    fake()->randomFloat(1, 1.0, 2.9), // Notas bajas
                    fake()->randomFloat(1, 3.0, 4.0), // Notas medias
                    fake()->randomFloat(1, 3.5, 4.8), // Notas buenas
                    fake()->randomFloat(1, 4.0, 5.0)  // Notas excelentes
                ]);

                Grade::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'activity_id' => $activity->id,
                    ],
                    [
                        'value' => round($value, 1),
                        'graded_by' => $gradedBy,
                    ]
                );
            }
        }
    }
}
