<?php

namespace Database\Seeders;

use App\Models\Period;
use App\Models\AcademicAssignment;
use App\Models\Activity;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $institution = \App\Models\Institution::first();
        $periods = Period::where('is_active', true)->orderBy('number')->get();
        $academicAssignments = AcademicAssignment::where('is_active', true)->get();

        if ($periods->isEmpty() || $academicAssignments->isEmpty()) {
            $this->command->warn('⚠️ No se pueden crear actividades: faltan periodos o asignaciones académicas.');
            return;
        }

        $activitiesPlan = [
            ['name' => 'Taller', 'percentage' => 30.0, 'sub_days' => 8],
            ['name' => 'Parcial', 'percentage' => 40.0, 'sub_days' => 4],
            ['name' => 'Proyecto', 'percentage' => 30.0, 'sub_days' => 1],
        ];

        $totalCreated = 0;

        foreach ($academicAssignments as $assignment) {
            foreach ($periods as $period) {
                $endDate = \Carbon\Carbon::parse($period->end_date);

                foreach ($activitiesPlan as $act) {
                    Activity::updateOrCreate(
                        [
                            'period_id'     => $period->id,
                            'assignment_id' => $assignment->id,
                            'name'          => $act['name'],
                        ],
                        [
                            'institution_id' => $institution ? $institution->id : $assignment->institution_id,
                            'percentage'     => $act['percentage'],
                            'due_date'       => $endDate->copy()->subDays($act['sub_days'])->format('Y-m-d'),
                            'is_active'      => true,
                        ]
                    );
                    $totalCreated++;
                }
            }
        }

        $this->command->info("✅ Se generaron/verificaron {$totalCreated} actividades (3 actividades por periodo por asignación, sumando exactamente 100%).");
    }
}
