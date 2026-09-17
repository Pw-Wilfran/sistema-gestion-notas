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
     * GET /api/assignments/{assignment}/observations/form
     * Genera el formulario con estudiantes, pre-cargando observaciones si existen.
     */
    public function form(AcademicAssignment $assignment, \Illuminate\Http\Request $request)
    {
        $this->authorize('view', $assignment);

        // Similar to AttendanceController::form, but for observations
        $periodId = $request->query('period_id');

        if (!$periodId) {
            return response()->json(['message' => 'El parámetro period_id es obligatorio.'], 422);
        }

        $period = \App\Models\Period::findOrFail($periodId);

        // Cargamos los estudiantes activos de esta asignación
        $enrollments = $assignment->getEnrollments((int) $periodId);
        
        // Cargamos las observaciones para este periodo, docente y materia
        $observations = ReportObservation::where('period_id', $periodId)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->where('teacher_id', $assignment->teacher_id)
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->keyBy('enrollment_id');

        // Asignamos la observación a cada matrícula en memoria
        $enrollments->each(function ($enrollment) use ($observations) {
            $enrollment->setRelation('observation', $observations->get($enrollment->id));
        });

        // Podemos reusar un resource genérico o crear uno. Por ahora array manual o un Resource específico.
        // Transformamos similar a AttendanceDayResource
        return response()->json([
            'assignment' => $assignment->loadMissing(['teacher.user', 'courseSubject.subject']),
            'period'     => $period,
            'students'   => $enrollments->map(function ($enrollment) {
                return [
                    'enrollment_id' => $enrollment->id,
                    'student'       => $enrollment->student->user->full_name ?? 'Desconocido',
                    'list_number'   => $enrollment->list_number,
                    'observation'   => $enrollment->observation ? [
                        'id'          => $enrollment->observation->id,
                        'type'        => $enrollment->observation->type,
                        'observation' => $enrollment->observation->observation,
                    ] : null
                ];
            })
        ]);
    }

    /**
     * POST /api/assignments/{assignment}/observations/bulk
     * Registra o actualiza masivamente las observaciones.
     */
    public function bulkStore(ObservationBulkRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('view', $assignment);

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
