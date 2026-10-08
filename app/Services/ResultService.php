<?php

namespace App\Services;

use App\Models\Period;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;

class ResultService
{
    /**
     * Obtiene los resultados de un período para una sección específica.
     *
     * @param Period $period
     * @param int $sectionId
     * @return array
     */
    public function getPeriodResults(Period $period, int $sectionId): array
    {
        $section = Section::with('course:id,name')->findOrFail($sectionId);

        $results = PeriodResult::query()
            ->with([
                'enrollment' => function ($query) use ($sectionId) {
                    $query->select('id', 'student_id', 'section_id')->where('section_id', $sectionId);
                },
                'enrollment.student:id,user_id',
                'enrollment.student.user:id,first_name,last_name',
                'courseSubject.subject:id,name',
                'gradingScale:id,name,abbreviation',
            ])
            ->where('period_id', $period->id)
            ->whereHas('enrollment', function ($query) use ($sectionId) {
                $query->where('section_id', $sectionId);
            })
            ->get();

        return [
            'period' => $period,
            'section' => $section,
            'results' => $results,
        ];
    }

    /**
     * Obtiene los resultados de un período para una asignación específica.
     *
     * @param AcademicAssignment $assignment
     * @param Period $period
     * @return array
     */
    public function getAssignmentPeriodResults(AcademicAssignment $assignment, Period $period): array
    {
        $assignment->load([
            'courseSubject.subject:id,name',
            'courseSubject.course:id,name',
            'section:id,name',
            'teacher:id,user_id',
            'teacher.user:id,first_name,last_name'
        ]);

        $enrollmentIds = $assignment->getEnrollments($period->id)->pluck('id');

        $results = PeriodResult::query()
            ->with([
                'enrollment:id,student_id',
                'enrollment.student:id,user_id',
                'enrollment.student.user:id,first_name,last_name',
                'gradingScale:id,name,abbreviation',
            ])
            ->where('period_id', $period->id)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get();

        return [
            'assignment' => $assignment,
            'period' => $period,
            'results' => $results,
        ];
    }

    /**
     * Obtiene los resultados finales para una sección específica.
     *
     * @param int $sectionId
     * @return array
     */
    public function getFinalResults(int $sectionId): array
    {
        $section = Section::with('academicYear:id,year')->findOrFail($sectionId);

        $results = FinalResult::query()
            ->with([
                'enrollment:id,student_id',
                'enrollment.student:id,user_id',
                'enrollment.student.user:id,first_name,last_name',
                'gradingScale:id,name,abbreviation',
            ])
            ->whereHas('enrollment', function ($query) use ($sectionId, $section) {
                $query->where('section_id', $sectionId)
                    ->where('academic_year_id', $section->academic_year_id);
            })
            ->orderBy('ranking_position', 'asc')
            ->get();

        return [
            'academic_year' => $section->academicYear,
            'section' => $section,
            'results' => $results,
        ];
    }

    /**
     * Obtiene el detalle de los resultados finales para un estudiante específico.
     *
     * @param Enrollment $enrollment
     * @return array
     */
    public function getStudentFinalResult(Enrollment $enrollment): array
    {
        $enrollment->load([
            'student:id,user_id',
            'student.user:id,first_name,last_name',
            'section:id,name'
        ]);

        $finalResult = FinalResult::query()
            ->where('enrollment_id', $enrollment->id)
            ->first();

        $subjectResults = FinalSubjectResult::query()
            ->with([
                'courseSubject.subject:id,name'
            ])
            ->where('enrollment_id', $enrollment->id)
            ->get();

        return [
            'enrollment' => $enrollment,
            'final' => $finalResult,
            'subjects' => $subjectResults,
        ];
    }
}
