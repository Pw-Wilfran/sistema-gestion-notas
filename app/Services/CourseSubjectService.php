<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Subject;
use App\Models\CourseSubject;
use Illuminate\Validation\ValidationException;

class CourseSubjectService
{
    public function create(array $data): CourseSubject
    {
        $this->validateCourseExists($data['course_id']);
        $this->validateSubjectExists($data['subject_id']);
        $this->validateUniqueCourseSubject(
            $data['course_id'],
            $data['subject_id']
        );

        return CourseSubject::create([
            'course_id'      => $data['course_id'],
            'subject_id'     => $data['subject_id'],
            'weekly_hours'   => $data['weekly_hours'],
            'annual_hours'   => $data['annual_hours'],
            'passing_score'  => $data['passing_score'],
            'is_required'    => $data['is_required'],
            'is_active'      => true,
        ]);
    }

    public function update(CourseSubject $courseSubject, array $data): CourseSubject
    {
        $this->validateCourseExists($data['course_id']);
        $this->validateSubjectExists($data['subject_id']);

        $this->validateUniqueCourseSubject(
            $data['course_id'],
            $data['subject_id'],
            $courseSubject->id
        );

        $courseSubject->update([
            'course_id'      => $data['course_id'],
            'subject_id'     => $data['subject_id'],
            'weekly_hours'   => $data['weekly_hours'],
            'annual_hours'   => $data['annual_hours'],
            'passing_score'  => $data['passing_score'],
            'is_required'    => $data['is_required'],
            'is_active'      => $data['is_active'] ?? $courseSubject->is_active,
        ]);

        return $courseSubject->fresh();
    }

    public function delete(CourseSubject $courseSubject): bool
    {
        return $courseSubject->delete();
    }

    private function validateCourseExists(int $courseId): void
    {
        if (! Course::where('id', $courseId)->exists()) {
            throw ValidationException::withMessages([
                'course_id' => 'The selected course does not exist.'
            ]);
        }
    }

    private function validateSubjectExists(int $subjectId): void
    {
        if (! Subject::where('id', $subjectId)->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => 'The selected subject does not exist.'
            ]);
        }
    }

    private function validateUniqueCourseSubject(
        int $courseId,
        int $subjectId,
        ?int $ignoreId = null
    ): void {
        $query = CourseSubject::where('course_id', $courseId)
            ->where('subject_id', $subjectId);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => 'This subject is already assigned to this course.'
            ]);
        }
    }
}