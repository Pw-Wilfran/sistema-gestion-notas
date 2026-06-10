<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Section;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use App\Services\EnrollmentSubjectService;
use Exception;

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

            if ($academicYear->status !== 'ACTIVE') {
                throw new Exception(
                    'The academic year is not active.'
                );
            }

            $section = Section::findOrFail(
                $data['section_id']
            );

            if (
                $section->academic_year_id !==
                $academicYear->id
            ) {
                throw new Exception(
                    'The section does not belong to the selected academic year.'
                );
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
                throw new Exception(
                    'Student is already enrolled in this academic year.'
                );
            }

            $currentStudents = Enrollment::where(
                'section_id',
                $section->id
            )
                ->where('status', 'ACTIVE')
                ->count();

            if (
                $currentStudents >= $section->capacity
            ) {
                throw new Exception(
                    'Section capacity reached.'
                );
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