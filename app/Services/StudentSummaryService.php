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

        return (object) [
            'average' => round($average, 2),
            'performance' => $scale?->name ?? 'N/A',
            'total_subjects' => $results->count(),
            'ranking_position' => null, // Opcional para periodo
            'status' => null,
            'is_promoted' => null
        ];
    }

    protected function calculateFinalSummary(Enrollment $enrollment): object
    {
        $finalResult = FinalResult::where('enrollment_id', $enrollment->id)->first();

        return (object) [
            'average' => round($finalResult?->final_average ?? 0, 2),
            'performance' => $finalResult?->gradingScale?->name ?? 'N/A',
            'total_subjects' => $enrollment->finalSubjectResults()->count(),
            'ranking_position' => $finalResult?->ranking_position,
            'status' => $finalResult?->final_status,
            'is_promoted' => $finalResult?->is_promoted ?? false
        ];
    }
}
