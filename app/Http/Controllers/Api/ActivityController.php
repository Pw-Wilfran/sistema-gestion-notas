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
        $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
        ]);

        if ($request->filled('period_id')) {
            $activities = $this->service->listForAssignmentAndPeriod(
                $assignment->id,
                $request->integer('period_id')
            );
        } else {
            $activities = Activity::with('period:id,name,number')
                ->forAssignment($assignment->id)
                ->active()
                ->orderBy('period_id')
                ->orderBy('due_date')
                ->get();
        }

        return response()->json($activities);
    }

    /**
     * GET /assignments/{assignment}/activities/summary
     * Resumen de porcentajes utilizados por período.
     */
    public function summary(AcademicAssignment $assignment): JsonResponse
    {
        return response()->json(
            $this->service->summaryForAssignment($assignment->id)
        );
    }

    /**
     * POST /assignments/{assignment}/activities
     */
    public function store(StoreActivityRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        $data = $request->validated();

        // Regla 9: Bloquear si el periodo está cerrado
        $period = \App\Models\Period::findOrFail($data['period_id']);
        if ($period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se puede crear una actividad porque el periodo está cerrado.'
            ]);
        }

        $activity = $this->service->create($assignment, $data);

        return response()->json($activity->load('period:id,name,number'), 201);
    }

    /**
     * GET /assignments/{assignment}/activities/{activity}
     */
    public function show(AcademicAssignment $assignment, Activity $activity): JsonResponse
    {
        $this->ensureActivityBelongsToAssignment($activity, $assignment);

        return response()->json($activity->load([
            'period:id,name,number',
            'grades',
        ]));
    }

    /**
     * PUT /assignments/{assignment}/activities/{activity}
     */
    public function update(
        UpdateActivityRequest $request,
        AcademicAssignment $assignment,
        Activity $activity
    ): JsonResponse {
        $this->ensureActivityBelongsToAssignment($activity, $assignment);

        // Regla 9: Bloquear si el periodo está cerrado
        if ($activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'activity_id' => 'No se puede actualizar esta actividad porque el periodo está cerrado.'
            ]);
        }

        $updated = $this->service->update($activity, $request->validated());

        return response()->json($updated->load('period:id,name,number'));
    }

    /**
     * DELETE /assignments/{assignment}/activities/{activity}
     */
    public function destroy(AcademicAssignment $assignment, Activity $activity): JsonResponse
    {
        $this->ensureActivityBelongsToAssignment($activity, $assignment);

        // Regla 9: Bloquear si el periodo está cerrado
        if ($activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'activity_id' => 'No se puede eliminar esta actividad porque el periodo está cerrado.'
            ]);
        }

        $this->service->deactivate($activity);

        return response()->json(['message' => 'Actividad desactivada correctamente.']);
    }

    // ─────────────────────────────────────────
    //  PRIVATE
    // ─────────────────────────────────────────

    private function ensureActivityBelongsToAssignment(Activity $activity, AcademicAssignment $assignment): void
    {
        abort_if(
            $activity->assignment_id !== $assignment->id,
            404,
            'La actividad no pertenece a esta asignación.'
        );
    }
}
