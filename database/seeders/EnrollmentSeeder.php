<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::all();
        $sections = Section::all();
        $academicYear = AcademicYear::first();

        foreach ($students as $index => $student) {
            Enrollment::create([
                'student_id' => $student->id,
                'section_id' => $sections[$index % $sections->count()]->id,
                'academic_year_id' => $academicYear->id,
                'enrollment_date' => $academicYear->start_date,
                'list_number' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
