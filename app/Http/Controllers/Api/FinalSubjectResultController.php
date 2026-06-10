<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateFinalSubjectResultRequest;
use App\Http\Resources\FinalSubjectResultResource;
use App\Models\FinalSubjectResult;
use App\Services\FinalSubjectResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FinalSubjectResultController extends Controller
{
    protected FinalSubjectResultService $finalService;

    public function __construct(FinalSubjectResultService $finalService)
    {
        $this->finalService = $finalService;
    }

    /**
     * GET /api/final-subject-results
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $results = FinalSubjectResult::with(['enrollment.student.user', 'courseSubject.subject', 'gradingScale'])
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->course_subject_id, fn($q) => $q->where('course_subject_id', $request->course_subject_id))
            ->when($request->section_id, function($q) use ($request) {
                $q->whereHas('enrollment', fn($sq) => $sq->where('section_id', $request->section_id));
            })
            ->latest()
            ->paginate($request->per_page ?? 20);

        return FinalSubjectResultResource::collection($results);
    }

    /**
     * GET /api/final-subject-results/{final_subject_result}
     */
    public function show(FinalSubjectResult $finalSubjectResult): FinalSubjectResultResource
    {
        return new FinalSubjectResultResource($finalSubjectResult->load(['enrollment.student.user', 'courseSubject.subject', 'gradingScale']));
    }

    /**
     * POST /api/final-subject-results/calculate
     */
    public function calculate(CalculateFinalSubjectResultRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->filled('enrollment_id')) {
                $this->finalService->calculateAllForStudent($data['enrollment_id']);
                $message = 'Resultados finales calculados para el estudiante.';
            } elseif ($request->filled('section_id')) {
                $this->finalService->calculateForSection($data['section_id']);
                $message = 'Resultados finales calculados para la sección.';
            } else {
                return response()->json(['message' => 'Debe proporcionar enrollment_id o section_id.'], 422);
            }

            return response()->json(['message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
