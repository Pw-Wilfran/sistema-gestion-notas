<?php

namespace Database\Factories;

use App\Models\AcademicAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicAssignment>
 */
class AcademicAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => \App\Models\Teacher::factory(),
            'course_subject_id' => 1, // Asumiendo que el seeder lo crea
            'academic_year_id' => 1,
            'section_id' => 1,
            'is_active' => true,
        ];
    }
}
