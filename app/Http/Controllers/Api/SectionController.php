<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Resources\SectionResource;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\StoreSectionRequest;
use App\Http\Requests\UpdateSectionRequest;

class SectionController extends Controller
{
    /**
     * GET /api/academic/sections
     * Filtros: course_id, academic_year_id, shift, is_active, search
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Section::class);

        $sections = Section::query()
            ->with(['course', 'academicYear', 'directorTeacher.user'])
            ->withCount('enrollments')
            ->when($request->filled('course_id'), fn($q) =>
            $q->where('course_id', $request->course_id))
            ->when($request->filled('academic_year_id'), fn($q) =>
            $q->where('academic_year_id', $request->academic_year_id))
            ->when($request->filled('shift'), fn($q) =>
            $q->where('shift', $request->shift))
            ->when($request->filled('is_active'), fn($q) =>
            $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->when($request->filled('search'), fn($q) =>
            $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('classroom', 'like', "%{$request->search}%"))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return SectionResource::collection($sections);
    }

    /**
     * POST /api/academic/sections
     */
    public function store(StoreSectionRequest $request): JsonResponse
    {
        $this->authorize('create', Section::class);

        $duplicate = Section::where('course_id',        $request->course_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('name',             $request->name)
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Ya existe una sección con ese nombre para este grado y año.',
                'errors'  => ['name' => ['El nombre de sección ya está en uso.']],
            ], 422);
        }

        $section = Section::create($request->validated());

        return response()->json(
            new SectionResource($section->load(['course', 'academicYear', 'directorTeacher.user'])),
            201
        );
    }

    /**
     * GET /api/academic/sections/{section}
     */
    public function show(Section $section): SectionResource
    {
        $this->authorize('view', $section);

        return new SectionResource(
            $section->load(['course', 'academicYear', 'directorTeacher.user'])
                ->loadCount('enrollments')
        );
    }

    /**
     * PUT /api/academic/sections/{section}
     */
    public function update(UpdateSectionRequest $request, Section $section): SectionResource
    {
        $this->authorize('update', $section);

        $data = $request->validated();
        unset($data['academic_year_id'], $data['institution_id']);

        $section->update($data);

        return new SectionResource(
            $section->fresh()->load(['course', 'academicYear', 'directorTeacher.user'])
        );
    }

    /**
     * DELETE /api/academic/sections/{section}
     */
    public function destroy(Section $section): JsonResponse
    {
        $this->authorize('delete', $section);

        if ($section->enrollments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una sección con estudiantes matriculados.',
            ], 422);
        }

        if ($section->academicAssignments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una sección con asignaciones académicas activas.',
            ], 422);
        }

        if ($section->rotationGroups()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una sección que tiene grupos de rotación configurados.',
            ], 422);
        }

        $section->delete();

        return response()->json(['message' => 'Sección eliminada correctamente.']);
    }

    /**
     * PATCH /api/academic/sections/{section}/toggle
     */
    public function toggle(Section $section): SectionResource
    {
        $this->authorize('toggle', $section);

        $section->update(['is_active' => ! $section->is_active]);

        return new SectionResource($section->fresh()->load(['course', 'academicYear']));
    }
}
