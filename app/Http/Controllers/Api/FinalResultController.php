<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateFinalResultRequest;
use App\Models\FinalResult;
use App\Services\FinalResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinalResultController extends Controller
{
    protected FinalResultService $finalService;

    public function __construct(FinalResultService $finalService)
    {
        $this->finalService = $finalService;
    }

    // Métodos GET removidos a favor del nuevo ResultController

    /**
     * POST /api/final-results/calculate
     */
    public function calculate(CalculateFinalResultRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $response = ['message' => '', 'results' => null, 'errors' => null];

            if ($request->route('section')) {
                $sectionId = $request->route('section') instanceof \App\Models\Section
                    ? $request->route('section')->id
                    : $request->route('section');
                $section = \App\Models\Section::with('course')->findOrFail($sectionId);
                if (!app(\App\Policies\ResultPolicy::class)->calculateSection($request->user(), $section)) {
                    abort(403, 'No tienes permiso para calcular resultados de esta sección.');
                }
                $result = $this->finalService->calculateForSection($section->id);
                $response['message'] = 'Resultados finales y ranking calculados para la sección.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } elseif ($request->route('academic_year')) {
                if (!$request->user()->isAdmin()) {
                    abort(403, 'Solo los administradores pueden calcular el año académico completo.');
                }
                $academicYearId = $request->route('academic_year') instanceof \App\Models\AcademicYear
                    ? $request->route('academic_year')->id
                    : $request->route('academic_year');
                $academicYear = \App\Models\AcademicYear::findOrFail($academicYearId);
                if ($request->user()->institution_id !== null && $academicYear->institution_id !== $request->user()->institution_id) {
                    abort(403, 'No autorizado para este año académico.');
                }
                $result = $this->finalService->calculateForAcademicYear($academicYear->id);
                $response['message'] = 'Resultados finales calculados para el año académico.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } elseif ($request->filled('enrollment_id')) {
                $enrollment = \App\Models\Enrollment::with('section')->findOrFail($data['enrollment_id']);
                if ($request->user()->institution_id !== null && $enrollment->institution_id !== $request->user()->institution_id) {
                    abort(403, 'No autorizado para esta matrícula.');
                }
                if ($request->user()->isTeacher()) {
                    $hasAssignment = \App\Models\AcademicAssignment::where('section_id', $enrollment->section_id)
                        ->where('teacher_id', $request->user()->teacher?->id)
                        ->exists();
                    if (!$hasAssignment) {
                        abort(403, 'No tienes asignación en la sección de este estudiante.');
                    }
                }
                $result = $this->finalService->calculateForStudent($enrollment->id);
                $response['message'] = 'Resultado final calculado para el estudiante.';
                $response['results'] = $result;
            } elseif ($request->filled('section_id')) {
                $section = \App\Models\Section::with('course')->findOrFail($data['section_id']);
                if (!app(\App\Policies\ResultPolicy::class)->calculateSection($request->user(), $section)) {
                    abort(403, 'No tienes permiso para calcular resultados de esta sección.');
                }
                $result = $this->finalService->calculateForSection($section->id);
                $response['message'] = 'Resultados finales y ranking calculados para la sección.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } elseif ($request->filled('academic_year_id')) {
                if (!$request->user()->isAdmin()) {
                    abort(403, 'Solo los administradores pueden calcular el año académico completo.');
                }
                $academicYear = \App\Models\AcademicYear::findOrFail($data['academic_year_id']);
                if ($request->user()->institution_id !== null && $academicYear->institution_id !== $request->user()->institution_id) {
                    abort(403, 'No autorizado para este año académico.');
                }
                $result = $this->finalService->calculateForAcademicYear($academicYear->id);
                $response['message'] = 'Resultados finales calculados para el año académico.';
                $response['results'] = $result['results'];
                $response['errors'] = $result['errors'];
            } else {
                return response()->json(['message' => 'Debe proporcionar academic_year_id, section_id o enrollment_id.'], 422);
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
