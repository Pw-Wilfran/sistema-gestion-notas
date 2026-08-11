<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\Section;
use App\Services\ResultService;
use App\Http\Resources\PeriodResultsResponseResource;
use App\Http\Resources\SubjectResultsResponseResource;
use App\Http\Resources\FinalResultsResponseResource;
use App\Http\Resources\StudentFinalResponseResource;
use App\Policies\ResultPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ResultController extends Controller
{
    protected ResultService $resultService;

    public function __construct(ResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * GET /api/results/periods/{period}
     */
    public function period(Period $period, Request $request)
    {
        $request->validate(['section_id' => 'required|exists:sections,id']);
        $section = Section::findOrFail($request->input('section_id'));

        if (!app(ResultPolicy::class)->viewSectionResults($request->user(), $section)) {
            abort(403, 'No tienes permiso para ver los resultados de esta sección.');
        }

        $data = $this->resultService->getPeriodResults($period, $section->id);
        
        return new PeriodResultsResponseResource($data);
    }

    /**
     * GET /api/results/assignments/{assignment}/period/{period}
     */
    public function subject(AcademicAssignment $assignment, Period $period)
    {
        // Usa la AcademicAssignmentPolicy de forma automática
        Gate::authorize('view', $assignment);

        $data = $this->resultService->getAssignmentPeriodResults($assignment, $period);
        
        return new SubjectResultsResponseResource($data);
    }

    /**
     * GET /api/results/final
     */
    public function final(Request $request)
    {
        $request->validate(['section_id' => 'required|exists:sections,id']);
        $section = Section::findOrFail($request->input('section_id'));

        if (!app(ResultPolicy::class)->viewSectionResults($request->user(), $section)) {
            abort(403, 'No tienes permiso para ver los resultados de esta sección.');
        }

        $data = $this->resultService->getFinalResults($section->id);

        return new FinalResultsResponseResource($data);
    }

    /**
     * GET /api/results/final/{enrollment}
     */
    public function studentFinal(Enrollment $enrollment, Request $request)
    {
        if (!app(ResultPolicy::class)->viewEnrollmentResults($request->user(), $enrollment)) {
            abort(403, 'No tienes permiso para ver los resultados de este estudiante.');
        }

        $data = $this->resultService->getStudentFinalResult($enrollment);
        
        return new StudentFinalResponseResource($data);
    }
}
