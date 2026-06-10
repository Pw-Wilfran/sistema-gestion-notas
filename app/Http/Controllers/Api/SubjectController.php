<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\SubjectResource;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubjectController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $subjects = Subject::query()
            ->with('area')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('code', 'like', "%{$request->search}%"))
            ->when($request->filled('area_id'), fn ($q) =>
                $q->where('area_id', $request->area_id))
            ->when($request->filled('course_type'), fn ($q) =>
                $q->where('course_type', $request->course_type))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return SubjectResource::collection($subjects);
    }

    /**
     * POST /api/master/subjects
     */
    public function store(StoreSubjectRequest $request): SubjectResource
    {
        $subject = Subject::create($request->validated());

        return new SubjectResource($subject->load('area'));
    }

    /**
     * GET /api/master/subjects/{subject}
     */
    public function show(Subject $subject): SubjectResource
    {
        return new SubjectResource($subject->load('area'));
    }

    /**
     * PUT /api/master/subjects/{subject}
     */
    public function update(UpdateSubjectRequest $request, Subject $subject): SubjectResource
    {
        $subject->update($request->validated());

        return new SubjectResource($subject->fresh()->load('area'));
    }

    /**
     * DELETE /api/master/subjects/{subject}
     */
    public function destroy(Subject $subject): JsonResponse
    {
        if ($subject->courseSubjects()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una materia que está asignada a grados.',
            ], 422);
        }

        $subject->delete();

        return response()->json(['message' => 'Materia eliminada correctamente.'], 200);
    }

    /**
     * PATCH /api/master/subjects/{subject}/toggle
     */
    public function toggle(Subject $subject): SubjectResource
    {
        $subject->update(['is_active' => ! $subject->is_active]);

        return new SubjectResource($subject->fresh()->load('area'));
    }
}
