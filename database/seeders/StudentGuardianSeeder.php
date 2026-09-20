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

        if ($students->isEmpty() || $guardians->isEmpty()) {
            return;
        }

        $guardianCount = $guardians->count();

        foreach ($students as $index => $student) {
            $guardian = $guardians[$index % $guardianCount];
            StudentGuardian::updateOrCreate(
                [
                    'student_id'  => $student->id,
                    'guardian_id' => $guardian->id,
                ],
                [
                    'is_primary' => true,
                    'is_active'  => true,
                ]
            );
        }
    }
}
