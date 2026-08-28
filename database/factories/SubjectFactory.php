<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => \App\Models\Institution::factory(),
            'area_id' => \App\Models\Area::factory(),
            'name' => fake()->word(),
            'code' => fake()->lexify('???'),
            'is_active' => true,
        ];
    }
}
