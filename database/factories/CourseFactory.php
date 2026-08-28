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
            'name' => 'Grade ' . fake()->numberBetween(1, 11),
            'level' => 'MIDDLE',
            'academic_stage' => 'BASIC_SECONDARY',
        ];
    }
}
