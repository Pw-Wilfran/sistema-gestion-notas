<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateFinalResultRequest;
use App\Http\Resources\FinalResultResource;
use App\Models\FinalResult;
use App\Services\FinalResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FinalResultController extends Controller
{
    protected FinalResultService $finalService;

    public function __construct(FinalResultService $finalService)
    {
        $this->finalService = $finalService;
    }

    /**
     * GET /api/final-results
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $results = FinalResult::with(['enrollment.student.user', 'gradingScale'])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->section_id, function($q) use ($request) {
                $q->whereHas('enrollment', fn($sq) => $sq->where('section_id', $request->section_id));
            })
            ->when($request->academic_year_id, function($q) use ($request) {
                $q->whereHas('enrollment.section', fn($sq) => $sq->where('academic_year_id', $request->academic_year_id));
            })
            ->orderBy('ranking_position', 'asc')
            ->paginate($request->per_page ?? 20);

        return FinalResultResource::collection($results);
    }

    /**
     * GET /api/final-results/{final_result}
     */
    public function show(FinalResult $finalResult): FinalResultResource
    {
        return new FinalResultResource($finalResult->load(['enrollment.student.user', 'gradingScale']));
    }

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
