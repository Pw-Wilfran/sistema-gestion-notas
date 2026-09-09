<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\CourseResource;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    /**
     * GET /api/master/courses
     *
     * Filtros disponibles (query-params):
     *   ?search=6to          — busca por nombre de grado
     *   ?is_active=true      — filtra por estado activo
     *   ?per_page=all        — devuelve TODOS los grados sin paginar (default)
     *   ?per_page=15         — pagina con N resultados por página
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Course::class);

        $query = Course::query()
            ->withCount('courseSubjects')
            ->with('sections')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->filled('academic_stage'), fn ($q) =>
                $q->where('academic_stage', $request->academic_stage))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('level');

        // ── Paginación o colección completa ───────────────────────────────
        $perPage = $request->input('per_page', 'all');

        $courses = ($perPage === 'all')
            ? $query->get()
            : $query->paginate((int) $perPage);

        return CourseResource::collection($courses);
    }

    /**
     * POST /api/master/courses
     */
    public function store(StoreCourseRequest $request): CourseResource
    {
        $this->authorize('create', Course::class);

        $course = Course::create($request->validated());

        return new CourseResource($course);
    }

    /**
     * GET /api/master/courses/{course}
     */
    public function show(Course $course): CourseResource
    {
        $this->authorize('view', $course);

        $course->loadCount('courseSubjects');
        $course->load('sections');

        return new CourseResource($course);
    }

    /**
     * PUT /api/master/courses/{course}
     */
    public function update(UpdateCourseRequest $request, Course $course): CourseResource
    {
        $this->authorize('update', $course);

        $course->update($request->validated());

        return new CourseResource($course->fresh()->loadCount('courseSubjects'));
    }

    /**
     * DELETE /api/master/courses/{course}
     */
    public function destroy(Course $course): JsonResponse
    {
        $this->authorize('delete', $course);

        if ($course->sections()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un grado que tiene secciones activas.',
            ], 422);
        }

        if ($course->courseSubjects()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un grado que tiene materias asignadas.',
            ], 422);
        }

        $course->delete();

        return response()->json(['message' => 'Grado eliminado correctamente.'], 200);
    }

    /**
     * PATCH /api/master/courses/{course}/toggle
     */
    public function toggle(Course $course): CourseResource
    {
        $this->authorize('toggle', $course);

        $course->update(['is_active' => ! $course->is_active]);

        return new CourseResource($course->fresh());
    }
}
