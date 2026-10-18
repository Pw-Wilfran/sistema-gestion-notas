<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisciplineResultRequest;
use App\Http\Resources\DisciplinePeriodResultResource;
use App\Http\Resources\DisciplineResultResource;
use App\Models\DisciplinePeriodResult;
use App\Models\DisciplineResult;
use App\Models\Enrollment;
use App\Models\Period;
use App\Services\DisciplineService;
use Illuminate\Http\JsonResponse;

class DisciplineController extends Controller
{
    protected DisciplineService $service;

    public function __construct(DisciplineService $service)
    {
        $this->service = $service;
    }

    /**
     * GET /api/enrollments/{enrollment}/discipline
     *
     * Consulta la calificación histórica anual de disciplina de una matrícula.
     */
    public function show(Enrollment $enrollment): JsonResponse
    {
        $this->authorize('view', [DisciplineResult::class, $enrollment]);

        $discipline = $this->service->getForEnrollment($enrollment);

        if (!$discipline) {
            return response()->json([
                'data' => null,
            ]);
        }

        return response()->json([
            'data' => new DisciplineResultResource($discipline),
        ]);
    }

    /**
     * PUT|POST /api/enrollments/{enrollment}/discipline
     *
     * Registra o actualiza la calificación histórica anual de disciplina de forma idempotente.
     */
    public function storeOrUpdate(StoreDisciplineResultRequest $request, Enrollment $enrollment): JsonResponse
    {
        $this->authorize('update', [DisciplineResult::class, $enrollment]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $teacher = $user->teacher;

        $discipline = $this->service->saveForEnrollment(
            $enrollment,
            $request->validated('score'),
            $teacher
        );

        return response()->json([
            'data'    => new DisciplineResultResource($discipline),
            'message' => 'Calificación anual de disciplina registrada correctamente.',
        ], 200);
    }

    /**
     * GET /api/enrollments/{enrollment}/discipline/periods/{period}
     *
     * Consulta la calificación de disciplina de una matrícula para un período específico.
     */
    public function showPeriod(Enrollment $enrollment, Period $period): JsonResponse
    {
        $this->authorize('view', [DisciplinePeriodResult::class, $enrollment]);

        $discipline = $this->service->getForEnrollmentPeriod($enrollment, $period);

        if (!$discipline) {
            return response()->json([
                'data' => null,
            ]);
        }

        return response()->json([
            'data' => new DisciplinePeriodResultResource($discipline),
        ]);
    }

    /**
     * PUT|POST /api/enrollments/{enrollment}/discipline/periods/{period}
     *
     * Registra o actualiza la calificación de disciplina para un período específico.
     */
    public function storeOrUpdatePeriod(
        StoreDisciplineResultRequest $request,
        Enrollment $enrollment,
        Period $period
    ): JsonResponse {
        $this->authorize('update', [DisciplinePeriodResult::class, $enrollment]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $teacher = $user->teacher;

        $discipline = $this->service->saveForEnrollmentPeriod(
            $enrollment,
            $period,
            $request->validated('score'),
            $teacher
        );

        return response()->json([
            'data'    => new DisciplinePeriodResultResource($discipline),
            'message' => 'Calificación de disciplina del período registrada correctamente.',
        ], 200);
    }

    /**
     * GET /api/enrollments/{enrollment}/discipline/summary
     *
     * Retorna el resumen consolidado de disciplina: notas por período y la definitiva automática.
     */
    public function showSummary(Enrollment $enrollment): JsonResponse
    {
        $this->authorize('view', [DisciplineResult::class, $enrollment]);

        $summary = $this->service->calculateFinalDiscipline($enrollment);

        return response()->json([
            'data' => $summary,
        ]);
    }
}
