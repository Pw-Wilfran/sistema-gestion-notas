<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicAssignment;
use App\Services\AcademicResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    protected AcademicResultService $resultService;

    public function __construct(AcademicResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * POST /api/assignments/{assignment}/calculate-results
     */
    public function calculate(Request $request, AcademicAssignment $assignment): JsonResponse
    {
        $request->validate([
            'period_id' => ['required', 'exists:periods,id']
        ]);

        $this->resultService->calculatePeriodResults($assignment, $request->period_id);

        return response()->json([
            'message' => 'Resultados del periodo calculados y actualizados correctamente.'
        ]);
    }
}
