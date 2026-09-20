<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $teacherRole = Role::where('name', 'DOCENTE')->first();
        $institution = \App\Models\Institution::first();

        // 10 Docentes realistas listos en el sistema (sin asignaciones académicas)
        $teachersData = [
            ['first_name' => 'Carlos', 'last_name' => 'Rodríguez', 'username' => 'profecarlos', 'email' => 'carlos.rodriguez@demo.co', 'document' => '1001000001'],
            ['first_name' => 'María', 'last_name' => 'Gómez', 'username' => 'profemaria', 'email' => 'maria.gomez@demo.co', 'document' => '1001000002'],
            ['first_name' => 'Andrés', 'last_name' => 'López', 'username' => 'profeandres', 'email' => 'andres.lopez@demo.co', 'document' => '1001000003'],
            ['first_name' => 'Claudia', 'last_name' => 'Pérez', 'username' => 'profeclaudia', 'email' => 'claudia.perez@demo.co', 'document' => '1001000004'],
            ['first_name' => 'Javier', 'last_name' => 'Hernández', 'username' => 'profejavier', 'email' => 'javier.hernandez@demo.co', 'document' => '1001000005'],
            ['first_name' => 'Patricia', 'last_name' => 'Martínez', 'username' => 'profepatricia', 'email' => 'patricia.martinez@demo.co', 'document' => '1001000006'],
            ['first_name' => 'Fernando', 'last_name' => 'Torres', 'username' => 'profefernando', 'email' => 'fernando.torres@demo.co', 'document' => '1001000007'],
            ['first_name' => 'Diana', 'last_name' => 'Castro', 'username' => 'profediana', 'email' => 'diana.castro@demo.co', 'document' => '1001000008'],
            ['first_name' => 'Ricardo', 'last_name' => 'Morales', 'username' => 'profericardo', 'email' => 'ricardo.morales@demo.co', 'document' => '1001000009'],
            ['first_name' => 'Sandra', 'last_name' => 'Vargas', 'username' => 'profesandra', 'email' => 'sandra.vargas@demo.co', 'document' => '1001000010'],
        ];

        foreach ($teachersData as $t) {
            $user = User::updateOrCreate(
                ['username' => $t['username']],
                [
                    'institution_id' => $institution->id,
                    'first_name' => $t['first_name'],
                    'last_name' => $t['last_name'],
                    'email' => $t['email'],
                    'password_hash' => Hash::make('docente123'),
                    'is_active' => true,
                ]
            );

            if ($teacherRole) {
                $user->roles()->syncWithoutDetaching([$teacherRole->id]);
            }

            Teacher::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'institution_id' => $institution->id,
                    'document' => $t['document'],
                    'phone' => '310' . rand(1000000, 9999999),
                    'is_active' => true,
                ]
            );
        }

        // NO se crean AcademicAssignments: docentes sin asignar para pruebas libres
    }
}
