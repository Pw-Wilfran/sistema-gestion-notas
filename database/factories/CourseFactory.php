<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Grade ' . fake()->unique()->numberBetween(1, 100000),
            'level' => 'MIDDLE',
            'academic_stage' => 'BASIC_SECONDARY',
        ];
    }
}
