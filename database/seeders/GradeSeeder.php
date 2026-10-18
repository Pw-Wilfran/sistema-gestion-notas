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
        // Autenticar al admin si se ejecuta individualmente
        $admin = User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $institution = \App\Models\Institution::first();

        // Traemos las actividades con su asignación y el docente correspondiente
        $activities = Activity::with('assignment.teacher')->get();
        
        // Docente de respaldo por si alguna asignación no lo tiene
        $fallbackTeacher = User::whereHas('roles', fn($q) => $q->where('name', 'DOCENTE'))->first();

        $totalGrades = 0;

        foreach ($activities as $activity) {
            $assignment = $activity->assignment;
            
            if (!$assignment) {
                continue;
            }

            // Usar el ID del usuario asociado al docente de la asignación
            $gradedBy = $assignment->teacher ? $assignment->teacher->user_id : ($fallbackTeacher ? $fallbackTeacher->id : $admin->id);
            
            // Obtener matrículas usando el helper de AcademicAssignment con el período actual
            $enrollments = $assignment->getEnrollments($activity->period_id);
            
            foreach ($enrollments as $enrollment) {
                // Generar notas con distribución realista (90% aprobatorias 3.2 - 4.9, 10% en recuperación 2.5 - 2.9)
                $isPassing = fake()->boolean(90);
                $value = $isPassing
                    ? fake()->randomElement([3.2, 3.5, 3.8, 4.0, 4.2, 4.5, 4.7, 4.8, 5.0])
                    : fake()->randomElement([2.5, 2.7, 2.8, 2.9]);

                Grade::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'activity_id'   => $activity->id,
                    ],
                    [
                        'institution_id' => $institution ? $institution->id : $enrollment->institution_id,
                        'value'          => round($value, 1),
                        'graded_by'      => $gradedBy,
                    ]
                );
                $totalGrades++;
            }
        }

        $this->command->info("✅ Se generaron/verificaron {$totalGrades} calificaciones de actividades.");
    }
}
