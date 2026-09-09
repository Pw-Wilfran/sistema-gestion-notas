<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkGradeRequest;
use App\Models\Activity;
use App\Services\ActivityGradebookService;
use Illuminate\Http\JsonResponse;

class ActivityGradebookController extends Controller
{
    protected ActivityGradebookService $gradebookService;

    public function __construct(ActivityGradebookService $gradebookService)
    {
        $this->gradebookService = $gradebookService;
    }

    /**
     * GET /api/activities/{activity}/gradebook
     * Retorna el listado completo de estudiantes y sus notas para la actividad.
     */
    public function show(Activity $activity): JsonResponse
    {
        $this->authorize('view', $activity);

        try {
            $gradebook = $this->gradebookService->getGradebook($activity);
            return response()->json($gradebook);
        } catch (\Exception $e) {
            $status = $e->getCode() === 403 ? 403 : 422;
            return response()->json(['message' => $e->getMessage()], $status);
        }
    }

    /**
     * PUT /api/activities/{activity}/gradebook
     * Actualiza o crea masivamente las notas de la actividad usando upsert.
     */
    public function update(BulkGradeRequest $request, Activity $activity): JsonResponse
    {
        $this->authorize('update', $activity);

        try {
            $data = $request->validated();
            
            $this->gradebookService->saveGradebook(
                $activity,
                $data['grades'],
                $request->user()?->id ?? \Illuminate\Support\Facades\Auth::id()
            );

            return response()->json([
                'message' => 'Notas registradas correctamente en el gradebook.'
            ]);
        } catch (\Exception $e) {
            $status = $e->getCode() === 403 ? 403 : 422;
            return response()->json(['message' => $e->getMessage()], $status);
        }
    }
}
