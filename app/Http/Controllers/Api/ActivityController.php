<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Services\ActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $service
    ) {}

    /**
     * GET /assignments/{assignment}/activities?period_id=X
     * Lista actividades de una asignación, opcionalmente filtrado por período.
     */
    public function index(Request $request, AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('viewAny', [Activity::class, $assignment]);

        $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
        ]);

        $query = Activity::with('period:id,name,number')
            ->withCount('grades')
            ->forAssignment($assignment->id)
            ->active();

        if ($request->filled('period_id')) {
            $query->forPeriod($request->integer('period_id'));
        }

        $activities = $query->orderBy('period_id')
            ->orderBy('due_date')
            ->get();

        return response()->json(\App\Http\Resources\ActivityResource::collection($activities));
    }

    /**
     * GET /assignments/{assignment}/activities/summary
     * Resumen de porcentajes utilizados por período.
     */
    public function summary(AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('viewAny', [Activity::class, $assignment]);

        return response()->json(
            $this->service->summaryForAssignment($assignment->id)
        );
    }

    /**
     * POST /assignments/{assignment}/activities
     */
    public function store(StoreActivityRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('create', [Activity::class, $assignment]);

        $data = $request->validated();

        // Regla 9: Bloquear si el periodo está cerrado
        $period = \App\Models\Period::findOrFail($data['period_id']);
        if ($period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se puede crear una actividad porque el periodo está cerrado.'
            ]);
        }

        $activity = $this->service->create($assignment, $data);

        return response()->json(new \App\Http\Resources\ActivityResource($activity->load('period:id,name,number')->loadCount('grades')), 201);
    }

    /**
     * GET /activities/{activity}
     */
    public function show(Activity $activity): JsonResponse
    {
        $this->authorize('view', $activity);

        return response()->json(new \App\Http\Resources\ActivityResource($activity->load([
            'period:id,name,number',
            'assignment'
        ])->loadCount('grades')));
    }

    /**
     * PUT /activities/{activity}
     */
    public function update(UpdateActivityRequest $request, Activity $activity): JsonResponse 
    {
        $this->authorize('update', $activity);

        // Regla 9: Bloquear si el periodo está cerrado
        if ($activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'activity_id' => 'No se puede actualizar esta actividad porque el periodo está cerrado.'
            ]);
        }

        $updated = $this->service->update($activity, $request->validated());

        return response()->json(new \App\Http\Resources\ActivityResource($updated->load('period:id,name,number')->loadCount('grades')));
    }

    /**
     * DELETE /activities/{activity}
     */
    public function destroy(Activity $activity): JsonResponse
    {
        $this->authorize('delete', $activity);

        // Regla 9: Bloquear si el periodo está cerrado
        if ($activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'activity_id' => 'No se puede eliminar esta actividad porque el periodo está cerrado.'
            ]);
        }

        $this->service->deactivate($activity);

        return response()->json(['message' => 'Actividad desactivada correctamente.']);
    }
}
