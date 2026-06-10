<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecoveryRequest;
use App\Http\Resources\RecoveryResource;
use App\Models\Recovery;
use App\Services\RecoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use App\Http\Requests\UpdateRecoveryRequest;

class RecoveryController extends Controller
{
    protected RecoveryService $recoveryService;

    public function __construct(RecoveryService $recoveryService)
    {
        $this->recoveryService = $recoveryService;
    }

    /**
     * GET /api/recoveries
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $recoveries = Recovery::with(['enrollment.student.user', 'courseSubject.subject', 'period', 'teacher.user', 'creator'])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->period_id, fn($q) => $q->where('period_id', $request->period_id))
            ->when($request->section_id, function($q) use ($request) {
                $q->whereHas('enrollment', fn($sq) => $sq->where('section_id', $request->section_id));
            })
            ->latest()
            ->paginate($request->per_page ?? 20);

        return RecoveryResource::collection($recoveries);
    }

    /**
     * POST /api/recoveries
     */
    public function store(StoreRecoveryRequest $request): JsonResponse
    {
        try {
            $recovery = $this->recoveryService->saveRecovery($request->validated());
            
            return response()->json([
                'message' => 'Nivelación registrada exitosamente.',
                'data'    => new RecoveryResource($recovery->load(['enrollment.student.user', 'courseSubject.subject', 'period', 'teacher.user']))
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * GET /api/recoveries/{recovery}
     */
    public function show(Recovery $recovery): RecoveryResource
    {
        return new RecoveryResource($recovery->load(['enrollment.student.user', 'courseSubject.subject', 'period', 'teacher.user', 'creator']));
    }

    /**
     * PUT/PATCH /api/recoveries/{recovery}
     */
    public function update(UpdateRecoveryRequest $request, Recovery $recovery): JsonResponse
    {
        try {
            $updated = $this->recoveryService->updateRecovery($recovery, $request->validated());
            
            return response()->json([
                'message' => 'Nivelación actualizada exitosamente.',
                'data'    => new RecoveryResource($updated->load(['enrollment.student.user', 'courseSubject.subject', 'period', 'teacher.user']))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/recoveries/{recovery}
     * No se recomienda permitir eliminar una nivelación.
     */
    public function destroy(Recovery $recovery): JsonResponse
    {
        return response()->json(['message' => 'La eliminación de nivelaciones no está permitida por integridad académica.'], 403);
    }
}
