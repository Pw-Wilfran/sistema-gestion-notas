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
        $enrollments = Enrollment::take(20)->get();
        $periods = \App\Models\Period::all();
        $types = ['ACADEMIC', 'DISCIPLINARY', 'GENERAL'];
        $comments = [
            'Excelente desempeño.',
            'Debe mejorar hábitos de estudio.',
            'Participa activamente en clase.',
            'Muestra interés por aprender.',
            'Mejorar asistencia.',
            'Buena relación con compañeros.',
        ];

        foreach ($enrollments as $enrollment) {
            $type = $types[array_rand($types)];
            $teacher = Teacher::inRandomOrder()->first();
            $period = $periods->random();
            ReportObservation::create([
                'enrollment_id' => $enrollment->id,
                'period_id' => $period->id,
                'teacher_id' => $teacher->id,
                'type' => $type,
                'observation' => $comments[array_rand($comments)],
            ]);
        }
    }
}
