<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Attendance;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $institution = \App\Models\Institution::first();
        $enrollments = Enrollment::where('is_active', true)->get();
        $periods = \App\Models\Period::where('is_active', true)->get();
        $assignments = \App\Models\AcademicAssignment::where('is_active', true)->get();

        if ($enrollments->isEmpty() || $periods->isEmpty() || $assignments->isEmpty()) {
            $this->command->warn('⚠️ No se pueden registrar asistencias: faltan matrículas, periodos o asignaciones.');
            return;
        }

        $totalAttendances = 0;

        foreach ($enrollments as $enrollment) {
            $sectionAssignments = $assignments->where('section_id', $enrollment->section_id);
            if ($sectionAssignments->isEmpty()) {
                continue;
            }

            foreach ($periods as $period) {
                // Crear 5 registros de asistencia por estudiante por periodo
                $days = 5;
                $usedDates = [];
                for ($i = 0; $i < $days; $i++) {
                    do {
                        $date = fake()->dateTimeBetween($period->start_date, $period->end_date)->format('Y-m-d');
                    } while (in_array($date, $usedDates));
                    $usedDates[] = $date;

                    $assignment = $sectionAssignments->random();
                    $status = fake()->boolean(85) ? 'PRESENT' : (fake()->boolean(60) ? 'LATE' : 'ABSENT');

                    Attendance::updateOrCreate(
                        [
                            'enrollment_id' => $enrollment->id,
                            'assignment_id' => $assignment->id,
                            'date'          => $date,
                        ],
                        [
                            'institution_id' => $institution ? $institution->id : $enrollment->institution_id,
                            'period_id'      => $period->id,
                            'status'         => $status,
                        ]
                    );
                    $totalAttendances++;
                }
            }
        }

        $this->command->info("✅ Se generaron/verificaron {$totalAttendances} registros de asistencia.");
    }
}
