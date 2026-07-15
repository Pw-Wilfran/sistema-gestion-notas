<?php

namespace Database\Factories;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        $relationships = ['Padre', 'Madre', 'Tío', 'Tía', 'Abuelo', 'Abuela', 'Hermano', 'Hermana', 'Otro'];
        return [
            'document'    => fake()->unique()->numerify('##########'),
            'relationship' => $relationships[array_rand($relationships)],
            'phone'       => fake()->optional()->phoneNumber(),
            'address'     => fake()->optional()->address(),
            'is_active'   => true,
        ];
    }
}
