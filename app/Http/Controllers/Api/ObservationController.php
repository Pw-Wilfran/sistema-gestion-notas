<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ObservationBulkRequest;
use App\Models\AcademicAssignment;
use App\Models\ReportObservation;
use App\Services\ObservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ObservationController extends Controller
{
    protected ObservationService $observationService;

    public function __construct(ObservationService $observationService)
    {
        $this->observationService = $observationService;
    }

    /**
     * POST /api/assignments/{assignment}/observations/bulk
     * Registra o actualiza masivamente las observaciones.
     */
    public function bulkStore(ObservationBulkRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $institutionId = $user->institution_id;

        $count = $this->observationService->bulkStore(
            $assignment,
            $request->validated('period_id'),
            $request->validated('observations'),
            $user->id,
            $institutionId
        );

        return response()->json([
            'message' => "Se registraron {$count} observaciones correctamente."
        ]);
    }
}
