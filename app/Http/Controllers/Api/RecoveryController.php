<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecoveryRequest;
use App\Http\Requests\UpdateRecoveryRequest;
use App\Http\Resources\RecoveryResource;
use App\Models\Recovery;
use App\Models\AcademicAssignment;
use App\Models\PeriodResult;
use App\Models\PeriodClosing;
use App\Services\RecoveryService;
use App\Enums\RecoveryStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RecoveryController extends Controller
{
    public function __construct(
        protected RecoveryService $recoveryService
    ) {}

    /**
     * GET /api/recoveries
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Recovery::class);

        $query = Recovery::with(['enrollment.student.user', 'assignment.courseSubject.subject', 'period', 'teacher.user', 'creator'])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->period_id, fn($q) => $q->where('period_id', $request->period_id))
            ->when($request->assignment_id, fn($q) => $q->where('assignment_id', $request->assignment_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!$user->hasRole('ADMINISTRADOR')) {
            $query->whereHas('assignment', function ($q) use ($user) {
                $q->where('teacher_id', $user->teacher?->id);
            });
        }

        $recoveries = $query->latest()
            ->paginate($request->per_page ?? 20);

        return RecoveryResource::collection($recoveries);
    }

    /**
     * GET /api/assignments/{assignment}/recoveries/form
     * Retorna únicamente estudiantes reprobados elegibles para recuperación.
     */
    public function form(Request $request, AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('create', [Recovery::class, $assignment]);

        $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $periodId = $request->period_id;
        $period = \App\Models\Period::findOrFail($periodId);

        $assignment->load(['courseSubject.subject', 'section', 'academicYear.gradingSystem']);

        // Validar que el periodo está cerrado y las recuperaciones habilitadas
        $periodClosing = PeriodClosing::where('period_id', $periodId)->first();
        if (!$periodClosing || !$periodClosing->grades_closed || !$periodClosing->recoveries_enabled) {
            return response()->json([
                'message' => 'El registro de recuperaciones no está habilitado para este periodo.',
                'data' => []
            ], 403);
        }

        $gradingSystem = $assignment->academicYear?->gradingSystem ?? $assignment->section?->academicYear?->gradingSystem;
        $passingScore = $gradingSystem ? (float) $gradingSystem->passing_score : 3.0;

        $failedResults = PeriodResult::with('enrollment.student.user')
            ->where('period_id', $periodId)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->where('subject_average', '<', $passingScore)
            ->get();

        $totalFailed = $failedResults->count();
        $recoveriesCreated = 0;

        $eligibleStudents = $failedResults->map(function ($result) use ($assignment, $periodId, $passingScore, &$recoveriesCreated) {
            $hasRecovery = Recovery::where('enrollment_id', $result->enrollment_id)
                ->where('assignment_id', $assignment->id)
                ->where('period_id', $periodId)
                ->where('status', '!=', RecoveryStatus::CANCELLED)
                ->exists();

            if ($hasRecovery) {
                $recoveriesCreated++;
                return null;
            }

            return [
                'enrollment_id'  => $result->enrollment_id,
                'student_name'   => $result->enrollment->student->user->full_name ?? 'N/A',
                'current_grade' => (float) $result->subject_average,
                'passing_score'  => $passingScore,
                'already_has_recovery' => false
            ];
        })->filter()->values();

        return response()->json([
            'assignment' => [
                'id' => $assignment->id,
                'subject' => $assignment->courseSubject?->subject?->name ?? 'N/A',
                'section' => $assignment->section?->name ?? 'N/A'
            ],
            'period' => [
                'id' => $period->id,
                'name' => $period->name
            ],
            'grading_system' => [
                'min_score'      => $gradingSystem ? (float) $gradingSystem->min_value : 0.0,
                'max_score'      => $gradingSystem ? (float) $gradingSystem->max_value : 5.0,
                'passing_score'  => $passingScore,
                'decimal_places' => $gradingSystem ? (int) $gradingSystem->decimal_places : 2,
            ],
            'summary' => [
                'failed_students' => $totalFailed,
                'recoveries_created' => $recoveriesCreated,
                'remaining' => $totalFailed - $recoveriesCreated
            ],
            'students' => $eligibleStudents
        ]);
    }

    /**
     * POST /api/recoveries
     */
    public function store(StoreRecoveryRequest $request): JsonResponse
    {
        // En StoreRecoveryRequest podemos obtener el assignment, o hacerlo aquí.
        // Pero validaremos el contexto usando la asignación enviada.
        $assignment = AcademicAssignment::findOrFail($request->validated()['assignment_id']);
        $this->authorize('create', [Recovery::class, $assignment]);

        try {
            $recovery = $this->recoveryService->saveRecovery($request->validated());

            return response()->json([
                'message' => 'Recuperación registrada exitosamente.',
                'data'    => new RecoveryResource($recovery->load(['enrollment.student.user', 'assignment.courseSubject.subject', 'period', 'teacher.user']))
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
        $this->authorize('view', $recovery);
        return new RecoveryResource($recovery->load(['enrollment.student.user', 'assignment.courseSubject.subject', 'period', 'teacher.user', 'creator']));
    }

    /**
     * PUT/PATCH /api/recoveries/{recovery}
     */
    public function update(UpdateRecoveryRequest $request, Recovery $recovery): JsonResponse
    {
        $this->authorize('update', $recovery);

        try {
            $updated = $this->recoveryService->updateRecovery($recovery, $request->validated());

            return response()->json([
                'message' => 'Recuperación actualizada exitosamente.',
                'data'    => new RecoveryResource($updated->load(['enrollment.student.user', 'assignment.courseSubject.subject', 'period', 'teacher.user']))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /api/recoveries/{recovery}/cancel
     */
    public function cancel(Recovery $recovery): JsonResponse
    {
        $this->authorize('cancel', $recovery);

        try {
            $cancelled = $this->recoveryService->cancelRecovery($recovery);

            return response()->json([
                'message' => 'Recuperación cancelada exitosamente. El resultado del periodo ha sido restaurado.',
                'data'    => new RecoveryResource($cancelled->load(['enrollment.student.user', 'assignment.courseSubject.subject', 'period', 'teacher.user']))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/recoveries/{recovery}
     */
    public function destroy(Recovery $recovery): JsonResponse
    {
        return response()->json(['message' => 'La eliminación de recuperaciones no está permitida por integridad académica. En su lugar, use la edición o cancelación.'], 403);
    }

    public function statistics(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recovery::class);

        $query = Recovery::query();

        /** @var \App\Models\User $user */
        $user = $request->user();
        if (!$user->hasRole('ADMINISTRADOR')) {
            $query->whereHas('assignment', function ($q) use ($user) {
                $q->where('teacher_id', $user->teacher?->id);
            });
        }

        if ($request->period_id) {
            $query->where('period_id', $request->period_id);
        }
        if ($request->assignment_id) {
            $query->where('assignment_id', $request->assignment_id);
        }

        $total = (clone $query)->count();
        $completed = (clone $query)->where('status', RecoveryStatus::COMPLETED)->count();
        $pending = (clone $query)->where('status', RecoveryStatus::PENDING)->count();
        $cancelled = (clone $query)->where('status', RecoveryStatus::CANCELLED)->count();

        // Asumiendo que tenemos una manera de saber si aprobaron.
        // Como guardamos la nota final, podemos comparar, pero requeriría el grading system.
        // Simplificado:

        return response()->json([
            'data' => [
                'total' => $total,
                'completed' => $completed,
                'pending' => $pending,
                'cancelled' => $cancelled,
            ]
        ]);
    }
}
