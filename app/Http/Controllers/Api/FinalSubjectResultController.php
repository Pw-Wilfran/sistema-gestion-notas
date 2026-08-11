<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateFinalSubjectResultRequest;
use App\Models\FinalSubjectResult;
use App\Services\FinalSubjectResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinalSubjectResultController extends Controller
{
    protected FinalSubjectResultService $finalService;

    public function __construct(FinalSubjectResultService $finalService)
    {
        $this->finalService = $finalService;
    }

    // Métodos GET removidos a favor del nuevo ResultController

    /**
     * POST /api/final-subject-results/calculate
     */
    public function calculate(CalculateFinalSubjectResultRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $response = ['message' => '', 'results' => null, 'errors' => null];

            if ($request->filled('academic_year_id')) {
                $this->finalService->calculateForAcademicYear($data['academic_year_id']);
                $response['message'] = 'Resultados finales calculados para el año académico.';
            } elseif ($request->filled('section_id')) {
                $this->finalService->calculateForSection($data['section_id']);
                $response['message'] = 'Resultados finales calculados para la sección.';
            } elseif ($request->filled('enrollment_id')) {
                $result = $this->finalService->calculateAllForStudent($data['enrollment_id']);
                $response['message'] = 'Resultados finales calculados para el estudiante.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } else {
                return response()->json(['message' => 'Debe proporcionar academic_year_id, section_id o enrollment_id.'], 422);
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
