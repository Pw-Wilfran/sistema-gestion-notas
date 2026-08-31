<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\FinalResult;
use App\Models\GradingScale;

class StudentSummaryService
{
    /**
     * Calcula el resumen de desempeño de un estudiante para un periodo o final.
     */
    public function make(Enrollment $enrollment, ?Period $period = null): object
    {
        if ($period) {
            return $this->calculatePeriodSummary($enrollment, $period);
        }

        return $this->calculateFinalSummary($enrollment);
    }

    protected function calculatePeriodSummary(Enrollment $enrollment, Period $period): object
    {
        $results = PeriodResult::where('enrollment_id', $enrollment->id)
            ->where('period_id', $period->id)
            ->get();

        $average = $results->avg('subject_average') ?? 0;
        
        $scale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
            ->where('min_score', '<=', $average)
            ->where('max_score', '>=', $average)
            ->first();

        // Calcular promedios del grupo
        $groupAverage = PeriodResult::where('period_id', $period->id)
            ->whereHas('enrollment', fn($q) => $q->where('section_id', $enrollment->section_id)->where('status', 'ACTIVE'))
            ->avg('subject_average') ?? 0;
            
        $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
            ->where('min_score', '<=', $groupAverage)
            ->where('max_score', '>=', $groupAverage)
            ->first();

        $totalStudents = Enrollment::where('section_id', $enrollment->section_id)->where('status', 'ACTIVE')->count();

        return (object) [
            'average' => round($average, 2),
            'performance' => $scale?->name ?? 'N/A',
            'total_subjects' => $results->count(),
            'ranking_position' => null, // Opcional para periodo
            'status' => null,
            'is_promoted' => null,
            'group_average' => round($groupAverage, 2),
            'group_performance' => $groupScale?->name ?? 'N/A',
            'total_students' => $totalStudents
        ];
    }

    protected function calculateFinalSummary(Enrollment $enrollment): object
    {
        $finalResult = FinalResult::where('enrollment_id', $enrollment->id)->first();

        // Calcular promedios del grupo
        $groupAverage = FinalResult::whereHas('enrollment', fn($q) => $q->where('section_id', $enrollment->section_id)->where('status', 'ACTIVE'))
            ->avg('final_average') ?? 0;
            
        $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
            ->where('min_score', '<=', $groupAverage)
            ->where('max_score', '>=', $groupAverage)
            ->first();

        $totalStudents = Enrollment::where('section_id', $enrollment->section_id)->where('status', 'ACTIVE')->count();

        // Calcular el próximo grado si es promovido
        $nextGradeName = 'No aplica';
        if ($finalResult?->is_promoted) {
            $currentLevel = $enrollment->section->course->level;
            if (is_numeric($currentLevel)) {
                $nextCourse = \App\Models\Course::where('level', $currentLevel + 1)->first();
                $nextGradeName = $nextCourse ? strtoupper($nextCourse->name) : 'EGRESADO / GRADUADO';
            } else {
                $nextGradeName = 'PROMOVIDO AL SIGUIENTE GRADO';
            }
        }

        return (object) [
            'average' => round($finalResult?->final_average ?? 0, 2),
            'performance' => $finalResult?->gradingScale?->name ?? 'N/A',
            'total_subjects' => $enrollment->finalSubjectResults()->count(),
            'ranking_position' => $finalResult?->ranking_position,
            'status' => $finalResult?->final_status,
            'is_promoted' => $finalResult?->is_promoted ?? false,
            'group_average' => round($groupAverage, 2),
            'group_performance' => $groupScale?->name ?? 'N/A',
            'total_students' => $totalStudents,
            'next_grade_name' => $nextGradeName
        ];
    }
}
