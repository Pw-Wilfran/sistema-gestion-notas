<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeriodResultResource;
use App\Models\AcademicAssignment;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Section;
use App\Services\PeriodResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodResultController extends Controller
{
    protected PeriodResultService $resultService;

    public function __construct(PeriodResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * GET /api/period-results
     * Lista de resultados del periodo con filtros.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $results = PeriodResult::with([
            'enrollment.student.user',
            'period',
            'courseSubject.subject',
            'gradingScale'
        ])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->period_id, fn($q) => $q->where('period_id', $request->period_id))
            ->when($request->course_subject_id, fn($q) => $q->where('course_subject_id', $request->course_subject_id))
            ->when($request->approval_status, fn($q) => $q->where('approval_status', $request->approval_status))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return PeriodResultResource::collection($results);
    }

    /**
     * GET /api/period-results/{period_result}
     * Detalle de un resultado del periodo.
     */
    public function show(PeriodResult $periodResult): PeriodResultResource
    {
        return new PeriodResultResource(
            $periodResult->load([
                'enrollment.student.user',
                'period',
                'courseSubject.subject',
                'gradingScale'
            ])
        );
    }

    /**
     * POST /api/periods/{period}/calculate-results
     * Calcula resultados para todo un periodo académico.
     */
    public function calculate(Period $period): JsonResponse
    {
        try {
            $this->resultService->calculateForPeriod($period->id);

            return response()->json([
                'message' => 'Resultados del periodo calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/assignments/{assignment}/calculate-results
     * Calcula resultados para una asignación específica.
     */
    public function calculateAssignment(AcademicAssignment $assignment, Request $request): JsonResponse
    {
        $request->validate([
            'period_id' => ['required', 'exists:periods,id']
        ]);

        try {
            $this->resultService->calculateForAssignment($assignment->id, $request->period_id);

            return response()->json([
                'message' => 'Resultados de la asignación calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/sections/{section}/calculate-results
     * Calcula resultados para todas las materias de una sección.
     */
    public function calculateSection(Section $section, Request $request): JsonResponse
    {
        $request->validate([
            'period_id' => ['required', 'exists:periods,id']
        ]);

        try {
            $this->resultService->calculateForSection($section->id, $request->period_id);

            return response()->json([
                'message' => 'Resultados de la sección calculados y actualizados exitosamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
