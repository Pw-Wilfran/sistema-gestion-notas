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
        $periods = Period::all();
        $academicAssignments = AcademicAssignment::all();

        foreach ($academicAssignments as $assignment) {
            foreach ($periods as $period) {
                Activity::create([
                    'period_id' => $period->id,
                    'assignment_id' => $assignment->id,
                    'name' => 'Taller',
                    'percentage' => 30,
                    'due_date' => $period->end_date->subDays(5),
                    'is_active' => true,
                ]);
                Activity::create([
                    'period_id' => $period->id,
                    'assignment_id' => $assignment->id,
                    'name' => 'Parcial',
                    'percentage' => 40,
                    'due_date' => $period->end_date->subDays(3),
                    'is_active' => true,
                ]);
                Activity::create([
                    'period_id' => $period->id,
                    'assignment_id' => $assignment->id,
                    'name' => 'Proyecto',
                    'percentage' => 30,
                    'due_date' => $period->end_date->subDay(),
                    'is_active' => true,
                ]);
            }
        }
    }
}
