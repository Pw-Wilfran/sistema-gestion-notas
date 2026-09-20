<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuardianSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', 'ACUDIENTE')->first();
        $institution = \App\Models\Institution::first();

        $guardiansData = [
            ['first_name' => 'Pedro', 'last_name' => 'Pérez', 'document' => '2001000001', 'relationship' => 'Padre'],
            ['first_name' => 'Gloria', 'last_name' => 'Gómez', 'document' => '2001000002', 'relationship' => 'Madre'],
            ['first_name' => 'Alberto', 'last_name' => 'López', 'document' => '2001000003', 'relationship' => 'Padre'],
            ['first_name' => 'Lucía', 'last_name' => 'Muñoz', 'document' => '2001000004', 'relationship' => 'Madre'],
            ['first_name' => 'Hernán', 'last_name' => 'Rodríguez', 'document' => '2001000005', 'relationship' => 'Padre'],
            ['first_name' => 'Esperanza', 'last_name' => 'Silva', 'document' => '2001000006', 'relationship' => 'Madre'],
            ['first_name' => 'Guillermo', 'last_name' => 'Hernández', 'document' => '2001000007', 'relationship' => 'Padre'],
            ['first_name' => 'Martha', 'last_name' => 'Castro', 'document' => '2001000008', 'relationship' => 'Madre'],
            ['first_name' => 'Gustavo', 'last_name' => 'García', 'document' => '2001000009', 'relationship' => 'Padre'],
            ['first_name' => 'Rosa', 'last_name' => 'Ruiz', 'document' => '2001000010', 'relationship' => 'Madre'],
            ['first_name' => 'Alonso', 'last_name' => 'Martínez', 'document' => '2001000011', 'relationship' => 'Padre'],
            ['first_name' => 'Carmen', 'last_name' => 'Morales', 'document' => '2001000012', 'relationship' => 'Madre'],
            ['first_name' => 'Enrique', 'last_name' => 'Torres', 'document' => '2001000013', 'relationship' => 'Padre'],
            ['first_name' => 'Teresa', 'last_name' => 'Vargas', 'document' => '2001000014', 'relationship' => 'Madre'],
            ['first_name' => 'Julio', 'last_name' => 'Ramírez', 'document' => '2001000015', 'relationship' => 'Padre'],
        ];

        foreach ($guardiansData as $g) {
            $username = 'acudiente_' . $g['document'];
            $user = User::updateOrCreate(
                ['username' => $username],
                [
                    'institution_id' => $institution->id,
                    'first_name' => $g['first_name'],
                    'last_name' => $g['last_name'],
                    'email' => $username . '@acudiente.co',
                    'password_hash' => Hash::make('acudiente123'),
                    'is_active' => true,
                ]
            );

            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }

            Guardian::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'institution_id' => $institution->id,
                    'document' => $g['document'],
                    'relationship' => $g['relationship'],
                    'phone' => '315' . rand(1000000, 9999999),
                    'address' => 'Carrera ' . rand(1, 50) . ' # ' . rand(1, 100),
                    'is_active' => true,
                ]
            );
        }
    }
}
