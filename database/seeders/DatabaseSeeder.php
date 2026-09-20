<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Modo limpio: genera institución, admin, períodos, escalas, áreas,
     * 18 materias, cursos de 6° a 11°, docentes sin asignar, estudiantes sin matricular y acudientes.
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
        ]);
    }
}
