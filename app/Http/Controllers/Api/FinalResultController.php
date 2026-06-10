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

            if ($request->filled('enrollment_id')) {
                $this->finalService->calculateForStudent($data['enrollment_id']);
                $message = 'Resultado final calculado para el estudiante.';
            } elseif ($request->filled('section_id')) {
                $this->finalService->calculateForSection($data['section_id']);
                $message = 'Resultados finales y ranking calculados para la sección.';
            } else {
                return response()->json(['message' => 'Debe proporcionar enrollment_id o section_id.'], 422);
            }

            return response()->json(['message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
