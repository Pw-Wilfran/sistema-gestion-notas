<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $studentRole = Role::where('name', 'ESTUDIANTE')->first();

        // Crear 50 estudiantes
        for ($i = 1; $i <= 50; $i++) {
            $user = User::factory()->create();
            $user->roles()->attach($studentRole->id);
            Student::factory()->create(['user_id' => $user->id]);
        }
    }
}
