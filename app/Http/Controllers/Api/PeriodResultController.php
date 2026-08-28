<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicAssignment;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Section;
use App\Services\PeriodResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodResultController extends Controller
{
    protected PeriodResultService $resultService;

    public function __construct(PeriodResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    // Métodos GET removidos a favor del nuevo ResultController

    /**
     * POST /api/periods/{period}/calculate-results
     * Calcula resultados para todo un periodo académico.
     */
    public function calculate(Period $period): JsonResponse
    {
        $this->authorize('calculate', [\App\Models\PeriodResult::class, $period]);

        try {
            $this->resultService->calculateForPeriod($period->id);

            return response()->json([
                'message' => 'Resultados del periodo calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/assignments/{assignment}/calculate-results
     * Calcula resultados para una asignación específica.
     */
    public function calculateAssignment(AcademicAssignment $assignment, Request $request): JsonResponse
    {
        $this->authorize('calculateAssignment', [\App\Models\PeriodResult::class, $assignment]);

        $request->validate([
            'period_id' => ['required', 'exists:periods,id']
        ]);

        try {
            $this->resultService->calculateForAssignment($assignment->id, $request->period_id);

            return response()->json([
                'message' => 'Resultados de la asignación calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/sections/{section}/calculate-results
     * Calcula resultados para todas las materias de una sección.
     */
    public function calculateSection(Section $section, Request $request): JsonResponse
    {
        $this->authorize('calculateSection', [\App\Models\PeriodResult::class, $section]);

        $request->validate([
            'period_id' => ['required', 'exists:periods,id']
        ]);

        try {
            $this->resultService->calculateForSection($section->id, $request->period_id);

            return response()->json([
                'message' => 'Resultados de la sección calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
