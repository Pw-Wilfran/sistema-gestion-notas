<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuardianSeeder extends Seeder
{
    public function run(): void
    {
        $role = \App\Models\Role::where('name', 'ACUDIENTE')->first();

        // Create 50 guardians (one per student approximately)
        for ($i = 0; $i < 50; $i++) {
            $user = User::create([
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => fake()->unique()->safeEmail(),
                'username' => 'acudiente' . ($i + 1) . '_' . time(),
                'password_hash' => \Illuminate\Support\Facades\Hash::make('password'),
                'is_active' => true,
            ]);

            if ($role) {
                $user->roles()->attach($role->id);
            }

            Guardian::create([
                'user_id' => $user->id,
                'document' => fake()->unique()->numerify('##########'),
                'relationship' => fake()->randomElement(['Padre', 'Madre', 'Abuelo(a)', 'Tío(a)']),
                'phone' => fake()->numerify('3#########'),
                'address' => fake()->address(),
                'is_active' => true,
            ]);
        }
    }
}
