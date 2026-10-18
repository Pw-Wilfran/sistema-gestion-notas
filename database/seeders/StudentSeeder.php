<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $studentRole = Role::where('name', 'ESTUDIANTE')->first();
        $institution = \App\Models\Institution::first();

        // 30 estudiantes con nombres claros y realistas (sin matricular)
        $studentsData = [
            ['first_name' => 'Juan David', 'last_name' => 'Pérez Gómez', 'username' => 'juan.perez', 'document' => '1010001001'],
            ['first_name' => 'Valentina', 'last_name' => 'López Muñoz', 'username' => 'valentina.lopez', 'document' => '1010001002'],
            ['first_name' => 'Mateo', 'last_name' => 'Rodríguez Silva', 'username' => 'mateo.rodriguez', 'document' => '1010001003'],
            ['first_name' => 'Sofía', 'last_name' => 'Hernández Castro', 'username' => 'sofia.hernandez', 'document' => '1010001004'],
            ['first_name' => 'Santiago', 'last_name' => 'García Ruiz', 'username' => 'santiago.garcia', 'document' => '1010001005'],
            ['first_name' => 'Isabella', 'last_name' => 'Martínez Morales', 'username' => 'isabella.martinez', 'document' => '1010001006'],
            ['first_name' => 'Samuel', 'last_name' => 'Torres Vargas', 'username' => 'samuel.torres', 'document' => '1010001007'],
            ['first_name' => 'Camila', 'last_name' => 'Ramírez Ospina', 'username' => 'camila.ramirez', 'document' => '1010001008'],
            ['first_name' => 'Alejandro', 'last_name' => 'Díaz Valencia', 'username' => 'alejandro.diaz', 'document' => '1010001009'],
            ['first_name' => 'Mariana', 'last_name' => 'Cruz Parra', 'username' => 'mariana.cruz', 'document' => '1010001010'],
            ['first_name' => 'Nicolás', 'last_name' => 'Mendoza Ríos', 'username' => 'nicolas.mendoza', 'document' => '1010001011'],
            ['first_name' => 'Gabriela', 'last_name' => 'Navarro Cárdenas', 'username' => 'gabriela.navarro', 'document' => '1010001012'],
            ['first_name' => 'Daniel', 'last_name' => 'Salazar Medina', 'username' => 'daniel.salazar', 'document' => '1010001013'],
            ['first_name' => 'Luciana', 'last_name' => 'Velandia Ortiz', 'username' => 'luciana.velandia', 'document' => '1010001014'],
            ['first_name' => 'Sebastián', 'last_name' => 'Rojas Guzmán', 'username' => 'sebastian.rojas', 'document' => '1010001015'],
            ['first_name' => 'Sara', 'last_name' => 'Cabrera Beltrán', 'username' => 'sara.cabrera', 'document' => '1010001016'],
            ['first_name' => 'Emiliano', 'last_name' => 'Paredes León', 'username' => 'emiliano.paredes', 'document' => '1010001017'],
            ['first_name' => 'Salomé', 'last_name' => 'Delgado Soto', 'username' => 'salome.delgado', 'document' => '1010001018'],
            ['first_name' => 'Jerónimo', 'last_name' => 'Suárez Rincón', 'username' => 'jeronimo.suarez', 'document' => '1010001019'],
            ['first_name' => 'Valeria', 'last_name' => 'Guerrero Bravo', 'username' => 'valeria.guerrero', 'document' => '1010001020'],
            ['first_name' => 'Joaquín', 'last_name' => 'Cardona Arias', 'username' => 'joaquin.cardona', 'document' => '1010001021'],
            ['first_name' => 'Antonia', 'last_name' => 'Buitrago Marín', 'username' => 'antonia.buitrago', 'document' => '1010001022'],
            ['first_name' => 'Tomás', 'last_name' => 'Castaño Quintero', 'username' => 'tomas.castano', 'document' => '1010001023'],
            ['first_name' => 'Elena', 'last_name' => 'Montoya Henao', 'username' => 'elena.montoya', 'document' => '1010001024'],
            ['first_name' => 'Simón', 'last_name' => 'Jaramillo Osorio', 'username' => 'simon.jaramillo', 'document' => '1010001025'],
            ['first_name' => 'Martina', 'last_name' => 'Zapata Giraldo', 'username' => 'martina.zapata', 'document' => '1010001026'],
            ['first_name' => 'Felipe', 'last_name' => 'Restrepo Duque', 'username' => 'felipe.restrepo', 'document' => '1010001027'],
            ['first_name' => 'Catalina', 'last_name' => 'Mejía Cano', 'username' => 'catalina.mejia', 'document' => '1010001028'],
            ['first_name' => 'Lucas', 'last_name' => 'Botero Echavarría', 'username' => 'lucas.botero', 'document' => '1010001029'],
            ['first_name' => 'Julieta', 'last_name' => 'Villegas Arango', 'username' => 'julieta.villegas', 'document' => '1010001030'],
        ];

        foreach ($studentsData as $s) {
            $user = User::updateOrCreate(
                ['username' => $s['username']],
                [
                    'institution_id' => $institution->id,
                    'first_name' => $s['first_name'],
                    'last_name' => $s['last_name'],
                    'email' => $s['username'] . '@estudiante.co',
                    'password_hash' => Hash::make('estudiante123'),
                    'is_active' => true,
                ]
            );

            if ($studentRole) {
                $user->roles()->syncWithoutDetaching([$studentRole->id]);
            }

            Student::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'institution_id' => $institution->id,
                    'document' => $s['document'],
                    'birth_date' => '2012-05-15',
                    'phone' => '320' . rand(1000000, 9999999),
                    'address' => 'Calle ' . rand(1, 100) . ' # ' . rand(1, 50),
                    'is_active' => true,
                ]
            );
        }

        // NO se crean Enrollments: estudiantes sin matricular listos para pruebas en el front
    }
}
