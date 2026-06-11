<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClosePeriodRequest;
use App\Http\Resources\PeriodClosingResource;
use App\Models\PeriodClosing;
use App\Services\PeriodClosingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PeriodClosingController extends Controller
{
    protected PeriodClosingService $periodClosingService;

    public function __construct(PeriodClosingService $periodClosingService)
    {
        $this->periodClosingService = $periodClosingService;
    }

    /**
     * Display the specified period closing.
     */
    public function show(PeriodClosing $periodClosing): PeriodClosingResource
    {
        return new PeriodClosingResource($periodClosing->load(['period', 'closedBy']));
    }

    /**
     * Close the specified period.
     */
    public function close(ClosePeriodRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $userId = Auth::id() ?? 1;

            $result = $this->periodClosingService->close(
                $data['period_id'],
                $userId,
                $data['observations'] ?? null
            );

            return response()->json([
                'message' => 'Periodo cerrado exitosamente.',
                'data' => [
                    'period_closing' => new PeriodClosingResource($result['period_closing']->load(['period', 'closedBy'])),
                    'total_students' => $result['total_students'],
                    'period_results_generated' => $result['period_results_generated'],
                    'failed_students' => $result['failed_students'],
                    'failed_students_list' => $result['failed_students_list'],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Reopen a closed period.
     */
    public function reopen(\App\Models\Period $period): JsonResponse
    {
        try {
            $this->periodClosingService->reopen($period);

            return response()->json([
                'message' => 'Periodo reabierto exitosamente.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
