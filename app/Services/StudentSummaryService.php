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
     * Soporta contexto precalculado opcional para operaciones masivas.
     */
    public function make(Enrollment $enrollment, ?Period $period = null, array $context = []): object
    {
        if ($period) {
            return $this->calculatePeriodSummary($enrollment, $period, $context);
        }

        return $this->calculateFinalSummary($enrollment, $context);
    }

    protected function calculatePeriodSummary(Enrollment $enrollment, Period $period, array $context = []): object
    {
        $results = PeriodResult::where('enrollment_id', $enrollment->id)
            ->where('period_id', $period->id)
            ->get();

        $average = $results->avg('subject_average') ?? 0;
        
        $scale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
            ->where('min_score', '<=', $average)
            ->where('max_score', '>=', $average)
            ->first();

        // Calcular o reutilizar promedios del grupo
        if (isset($context['group_average'])) {
            $groupAverage = (float) $context['group_average'];
        } else {
            $groupAverage = PeriodResult::where('period_id', $period->id)
                ->whereHas('enrollment', fn($q) => $q->where('section_id', $enrollment->section_id)->where('status', 'ACTIVE'))
                ->avg('subject_average') ?? 0;
        }
            
        if (isset($context['group_performance'])) {
            $groupPerformance = $context['group_performance'];
        } else {
            $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();
            $groupPerformance = $groupScale?->name ?? 'N/A';
        }

        $totalStudents = isset($context['total_students'])
            ? (int) $context['total_students']
            : Enrollment::where('section_id', $enrollment->section_id)->where('status', 'ACTIVE')->count();

        return (object) [
            'average' => round($average, 2),
            'performance' => $scale?->name ?? 'N/A',
            'total_subjects' => $results->count(),
            'ranking_position' => null, // Opcional para periodo
            'status' => null,
            'is_promoted' => null,
            'group_average' => round($groupAverage, 2),
            'group_performance' => $groupPerformance,
            'total_students' => $totalStudents
        ];
    }

    protected function calculateFinalSummary(Enrollment $enrollment, array $context = []): object
    {
        $finalResult = FinalResult::where('enrollment_id', $enrollment->id)->first();

        // Calcular o reutilizar promedios del grupo
        if (isset($context['group_average'])) {
            $groupAverage = (float) $context['group_average'];
        } else {
            $groupAverage = FinalResult::whereHas('enrollment', fn($q) => $q->where('section_id', $enrollment->section_id)->where('status', 'ACTIVE'))
                ->avg('final_average') ?? 0;
        }
            
        if (isset($context['group_performance'])) {
            $groupPerformance = $context['group_performance'];
        } else {
            $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();
            $groupPerformance = $groupScale?->name ?? 'N/A';
        }

        $totalStudents = isset($context['total_students'])
            ? (int) $context['total_students']
            : Enrollment::where('section_id', $enrollment->section_id)->where('status', 'ACTIVE')->count();

        // Calcular el próximo grado si es promovido
        $nextGradeName = 'No aplica';
        if ($finalResult?->is_promoted) {
            if (isset($context['next_grade_name'])) {
                $nextGradeName = $context['next_grade_name'];
            } else {
                $currentLevel = $enrollment->section->course->level;
                if (is_numeric($currentLevel)) {
                    // B-004: La resolución del siguiente grado debe respetar estrictamente el tenant
                    $nextCourse = \App\Models\Course::where('institution_id', $enrollment->institution_id)
                        ->where('level', $currentLevel + 1)
                        ->first();
                    $nextGradeName = $nextCourse ? strtoupper($nextCourse->name) : 'EGRESADO / GRADUADO';
                } else {
                    $nextGradeName = 'PROMOVIDO AL SIGUIENTE GRADO';
                }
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
            'group_performance' => $groupPerformance,
            'total_students' => $totalStudents,
            'next_grade_name' => $nextGradeName
        ];
    }
}

