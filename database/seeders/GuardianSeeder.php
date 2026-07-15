<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuardianSeeder extends Seeder
{
    public function run(): void
    {
        // Create 50 guardians (one per student approximately)
        for ($i = 0; $i < 50; $i++) {
            $user = User::factory()->create();
            Guardian::factory()->create(['user_id' => $user->id]);
        }
    }
}
