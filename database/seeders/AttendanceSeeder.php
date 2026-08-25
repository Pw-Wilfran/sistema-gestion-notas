<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Attendance;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = ['PRESENT', 'ABSENT', 'LATE'];
        $enrollments = Enrollment::all();
        $periods = \App\Models\Period::all();
        $assignments = \App\Models\AcademicAssignment::all();

        foreach ($enrollments as $enrollment) {
            foreach ($periods as $period) {
                // Crear entre 5 y 10 registros de asistencia por estudiante por periodo
                $days = rand(5, 10);
                $usedDates = [];
                for ($i = 0; $i < $days; $i++) {
                    do {
                        $date = fake()->dateTimeBetween($period->start_date, $period->end_date)->format('Y-m-d');
                    } while (in_array($date, $usedDates));
                    $usedDates[] = $date;
                    $assignment = $assignments->where('section_id', $enrollment->section_id)->random();
                    Attendance::updateOrCreate(
                        [
                            'enrollment_id' => $enrollment->id,
                            'assignment_id' => $assignment->id,
                            'date' => $date,
                        ],
                        [
                            'period_id' => $period->id,
                            'status' => $statuses[array_rand($statuses)],
                        ]
                    );
                }
            }
        }
    }
}
