<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateFinalResultRequest;
use App\Models\FinalResult;
use App\Services\FinalResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinalResultController extends Controller
{
    protected FinalResultService $finalService;

    public function __construct(FinalResultService $finalService)
    {
        $this->finalService = $finalService;
    }

    // Métodos GET removidos a favor del nuevo ResultController

    /**
     * POST /api/final-results/calculate
     */
    public function calculate(CalculateFinalResultRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $response = ['message' => '', 'results' => null, 'errors' => null];

            if ($request->filled('academic_year_id')) {
                $result = $this->finalService->calculateForAcademicYear($data['academic_year_id']);
                $response['message'] = 'Resultados finales calculados para el año académico.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } elseif ($request->filled('section_id')) {
                $result = $this->finalService->calculateForSection($data['section_id']);
                $response['message'] = 'Resultados finales y ranking calculados para la sección.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } elseif ($request->filled('enrollment_id')) {
                $result = $this->finalService->calculateForStudent($data['enrollment_id']);
                $response['message'] = 'Resultado final calculado para el estudiante.';
                $response['results'] = $result;
            } else {
                return response()->json(['message' => 'Debe proporcionar academic_year_id, section_id o enrollment_id.'], 422);
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
