<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculatePeriodResultRequest;
use App\Http\Resources\PeriodResultResource;
use App\Models\PeriodResult;
use App\Services\PeriodResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodResultController extends Controller
{
    protected PeriodResultService $resultService;

    public function __construct(PeriodResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * GET /api/period-results
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $results = PeriodResult::with(['enrollment.student.user', 'period', 'courseSubject.subject', 'gradingScale'])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->period_id, fn($q) => $q->where('period_id', $request->period_id))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return PeriodResultResource::collection($results);
    }

    /**
     * GET /api/period-results/{period_result}
     */
    public function show(PeriodResult $periodResult): PeriodResultResource
    {
        return new PeriodResultResource($periodResult->load(['enrollment.student.user', 'period', 'courseSubject.subject', 'gradingScale']));
    }

    /**
     * POST /api/period-results/calculate
     */
    public function calculate(CalculatePeriodResultRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->filled('assignment_id')) {
                $this->resultService->calculateForAssignment(
                    $data['assignment_id'],
                    $data['period_id']
                );
            } elseif ($request->filled('section_id')) {
                $this->resultService->calculateForSection(
                    $data['section_id'],
                    $data['period_id']
                );
            }

            return response()->json([
                'message' => 'Resultados calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
