<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            BaseDataSeeder::class,
            AcademicStructureSeeder::class,
            TeacherSeeder::class,
            StudentSeeder::class,
            GuardianSeeder::class,
            StudentGuardianSeeder::class,
            EnrollmentSeeder::class,
            EnrollmentSubjectSeeder::class,
            RotationSeeder::class,
            ActivitySeeder::class,
            GradeSeeder::class,
            AttendanceSeeder::class,
            ReportObservationSeeder::class,
            AcademicSimulationSeeder::class,
        ]);
    }
}
