<?php

namespace Database\Seeders;

use App\Models\Section;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\CourseSubject;
use Illuminate\Database\Seeder;

class RotationSeeder extends Seeder
{
    public function run(): void
    {
        // Autenticar al admin si se ejecuta individualmente
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin && !\Illuminate\Support\Facades\Auth::check()) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $institution = \App\Models\Institution::first();

        // Obtener secciones de 6° y 7° grado
        $sections = Section::whereHas('course', function ($query) {
            $query->whereIn('level', [6, 7]);
        })->with(['course', 'enrollments'])->get();

        foreach ($sections as $section) {
            // Encontrar los CourseSubjects de INF y ART para este curso
            $infCourseSubject = CourseSubject::where('course_id', $section->course_id)
                ->whereHas('subject', function ($q) {
                    $q->where('code', 'INF');
                })->first();

            $artCourseSubject = CourseSubject::where('course_id', $section->course_id)
                ->whereHas('subject', function ($q) {
                    $q->where('code', 'ART');
                })->first();

            if (!$infCourseSubject || !$artCourseSubject) {
                continue;
            }

            // Crear Grupo A
            $groupA = RotationGroup::firstOrCreate(
                ['section_id' => $section->id, 'name' => 'Grupo A'],
                ['institution_id' => $institution->id, 'description' => 'Primer grupo de rotación', 'is_active' => true]
            );

            // Crear Grupo B
            $groupB = RotationGroup::firstOrCreate(
                ['section_id' => $section->id, 'name' => 'Grupo B'],
                ['institution_id' => $institution->id, 'description' => 'Segundo grupo de rotación', 'is_active' => true]
            );

            // Asignar materias a los grupos con diferente orden
            RotationGroupSubject::updateOrCreate(
                ['rotation_group_id' => $groupA->id, 'course_subject_id' => $infCourseSubject->id],
                ['rotation_order' => 1]
            );
            RotationGroupSubject::updateOrCreate(
                ['rotation_group_id' => $groupA->id, 'course_subject_id' => $artCourseSubject->id],
                ['rotation_order' => 2]
            );

            RotationGroupSubject::updateOrCreate(
                ['rotation_group_id' => $groupB->id, 'course_subject_id' => $artCourseSubject->id],
                ['rotation_order' => 1]
            );
            RotationGroupSubject::updateOrCreate(
                ['rotation_group_id' => $groupB->id, 'course_subject_id' => $infCourseSubject->id],
                ['rotation_order' => 2]
            );

            // Dividir estudiantes e inscribirlos en los grupos
            $enrollments = $section->enrollments;
            $half = ceil($enrollments->count() / 2);

            foreach ($enrollments as $index => $enrollment) {
                $groupId = ($index < $half) ? $groupA->id : $groupB->id;
                
                EnrollmentRotationGroup::updateOrCreate(
                    ['enrollment_id' => $enrollment->id],
                    ['rotation_group_id' => $groupId, 'is_active' => true]
                );
            }
        }
    }
}
