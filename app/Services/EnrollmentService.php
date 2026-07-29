<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{

    public function __construct(
        private EnrollmentSubjectService $enrollmentSubjectService
    ) {}

    public function create(array $data): Enrollment
    {
        return DB::transaction(function () use ($data) {

            $academicYear = AcademicYear::findOrFail(
                $data['academic_year_id']
            );

            if ($academicYear->status === AcademicYearStatus::CLOSED->value) {
                throw ValidationException::withMessages([
                    'academic_year_id' => 'No se pueden crear matrículas en un año académico cerrado.',
                ]);
            }

            if ($academicYear->status !== AcademicYearStatus::ACTIVE->value) {
                throw ValidationException::withMessages([
                    'academic_year_id' => 'Solo se pueden crear matrículas en el año académico activo.',
                ]);
            }

            $section = Section::findOrFail(
                $data['section_id']
            );

            if ($section->academic_year_id !== $academicYear->id) {
                throw ValidationException::withMessages([
                    'section_id' => 'La sección no pertenece al año académico seleccionado.',
                ]);
            }

            $exists = Enrollment::where(
                'student_id',
                $data['student_id']
            )
                ->where(
                    'academic_year_id',
                    $data['academic_year_id']
                )
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'student_id' => 'El estudiante ya tiene una matrícula en este año académico.',
                ]);
            }

            $currentStudents = Enrollment::where(
                'section_id',
                $section->id
            )
                ->where('status', 'ACTIVE')
                ->count();

            if ($currentStudents >= $section->capacity) {
                throw ValidationException::withMessages([
                    'section_id' => 'La sección ha alcanzado su capacidad máxima de estudiantes.',
                ]);
            }

            $listNumber = Enrollment::where(
                'section_id',
                $section->id
            )->max('list_number') + 1;

            $enrollment = Enrollment::create([
                'student_id' => $data['student_id'],
                'section_id' => $data['section_id'],
                'academic_year_id' => $data['academic_year_id'],
                'enrollment_date' => $data['enrollment_date'],
                'list_number' => $listNumber,
                'status' => 'ACTIVE',
                'is_active' => true,
            ]);

            $this->enrollmentSubjectService
                ->generateForEnrollment(
                    $enrollment->load('section')
                );

            return $enrollment;
        });
    }
}