<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\Teacher;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $teacherRole = Role::where('name', 'DOCENTE')->first();
        $academicYear = \App\Models\AcademicYear::first();
        $courseSubjects = CourseSubject::with(['course', 'subject'])->get();

        // Crear 10 docentes
        $teachers = [];
        for ($i = 1; $i <= 10; $i++) {
            $user = User::factory()->create();
            $user->roles()->attach($teacherRole->id);
            $teacher = Teacher::factory()->create(['user_id' => $user->id]);
            $teachers[] = $teacher;
        }

        // Asignar materias a los docentes
        $teacherIndex = 0;
        foreach ($courseSubjects as $courseSubject) {
            $sections = $courseSubject->course->sections;
            foreach ($sections as $section) {
                AcademicAssignment::create([
                    'teacher_id' => $teachers[$teacherIndex % 10]->id,
                    'course_subject_id' => $courseSubject->id,
                    'academic_year_id' => $academicYear->id,
                    'section_id' => $section->id,
                    'is_active' => true,
                ]);
                $teacherIndex++;
            }
        }
    }
}
