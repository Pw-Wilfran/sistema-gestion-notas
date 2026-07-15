<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document'   => fake()->unique()->numerify('##########'),
            'birth_date' => fake()->date('Y-m-d', '-10 years'),
            'phone'      => fake()->optional()->phoneNumber(),
            'address'    => fake()->optional()->address(),
            'is_active'  => true,
        ];
    }
}
