<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClosePeriodRequest;
use App\Http\Resources\PeriodClosingResource;
use App\Models\Period;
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
     * Display the period closing for a specific period.
     */
    public function getByPeriod(Period $period): PeriodClosingResource|JsonResponse
    {
        $closing = $period->periodClosing()->with(['period', 'closedBy'])->first();
        
        if (!$closing) {
            return response()->json([
                'message' => 'No se encontró información de cierre para este período.'
            ], 404);
        }

        return new PeriodClosingResource($closing);
    }

    /**
     * POST /periods/{period}/close
     *
     * Cierra el período indicado en la ruta.
     * El body solo acepta "observations" (opcional).
     * Devuelve un resumen del proceso de cierre.
     */
    public function close(ClosePeriodRequest $request, Period $period): JsonResponse
    {
        try {
            $userId = Auth::id() ?? 1;

            $result = $this->periodClosingService->close(
                $period->id,
                $userId,
                $request->validated()['observations'] ?? null
            );

            return response()->json([
                'message' => 'Período cerrado correctamente.',
                'summary' => [
                    'students'   => $result['total_students'],
                    'grades'     => $result['period_results_generated'],
                    'activities' => \App\Models\Activity::where('period_id', $period->id)->count(),
                ],
                'data' => [
                    'period_closing'          => new PeriodClosingResource($result['period_closing']->load(['period', 'closedBy'])),
                    'failed_students'         => $result['failed_students'],
                    'failed_students_list'    => $result['failed_students_list'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /periods/{period}/reopen
     *
     * Reabre un período cerrado.
     */
    public function reopen(Period $period): JsonResponse
    {
        try {
            $this->periodClosingService->reopen($period);

            return response()->json([
                'message' => 'Período reabierto correctamente.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
