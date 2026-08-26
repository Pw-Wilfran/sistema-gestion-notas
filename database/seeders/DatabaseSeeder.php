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
            RoleSeeder::class,
            BaseDataSeeder::class,
        ]);

        // Autenticar al admin para que los siguientes seeders obtengan el institution_id del trait BelongsToInstitution
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $this->call([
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
        ]);
    }
}
