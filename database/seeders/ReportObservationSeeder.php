<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\ReportObservation;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class ReportObservationSeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $institution = \App\Models\Institution::first();
        $enrollments = Enrollment::with('section.directorTeacher')->where('is_active', true)->get();
        $periods = \App\Models\Period::where('is_active', true)->orderBy('number')->get();
        $fallbackTeacher = Teacher::first();

        if ($enrollments->isEmpty() || $periods->isEmpty() || !$fallbackTeacher) {
            $this->command->warn('⚠️ No se pueden generar observaciones: faltan datos base.');
            return;
        }

        $comments = [
            'Demuestra gran compromiso y responsabilidad en sus actividades académicas.',
            'Excelente rendimiento académico y liderazgo positivo en el aula.',
            'Participa activamente en clase y muestra interés constante por aprender.',
            'Mantiene un buen desempeño y excelente convivencia con sus compañeros.',
            'Estudiante puntual, respetuoso y dedicado a sus deberes escolares.',
            'Evidencia progreso significativo y motivación hacia la superación continua.',
        ];

        $totalObs = 0;

        foreach ($enrollments as $enrollment) {
            $teacher = $enrollment->section->directorTeacher ?? $fallbackTeacher;

            foreach ($periods as $period) {
                $observation = $comments[($enrollment->id + $period->id) % count($comments)];

                ReportObservation::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'period_id'     => $period->id,
                        'type'          => 'GENERAL',
                    ],
                    [
                        'teacher_id'  => $teacher->id,
                        'observation' => $observation,
                    ]
                );
                $totalObs++;
            }
        }

        $this->command->info("✅ Se generaron/verificaron {$totalObs} observaciones de boletín.");
    }
}
