<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Guardian;
use App\Models\StudentGuardian;
use Illuminate\Database\Seeder;

class StudentGuardianSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::all();
        $guardians = Guardian::all();

        foreach ($students as $index => $student) {
            // Assign 1 or 2 guardians per student
            $numGuardians = rand(1, 2);
            $selectedGuardians = $guardians->random($numGuardians);

            foreach ($selectedGuardians as $gIndex => $guardian) {
                StudentGuardian::updateOrCreate(
                    [
                        'student_id'  => $student->id,
                        'guardian_id' => $guardian->id,
                    ],
                    [
                        'is_primary' => $gIndex === 0, // first guardian is primary
                        'is_active'  => true,
                    ]
                );
            }
        }
    }
}
