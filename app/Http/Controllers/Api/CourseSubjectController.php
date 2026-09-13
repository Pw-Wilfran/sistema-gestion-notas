<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseSubjectRequest;
use App\Http\Requests\UpdateCourseSubjectRequest;
use App\Http\Resources\CourseSubjectResource;
use App\Models\CourseSubject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\CourseSubjectService;

class CourseSubjectController extends Controller
{
    public function __construct(
        private CourseSubjectService $service
    ) {}

    /**
     * GET /api/master/course-subjects
     *
     * Filtros disponibles (query-params):
     *   ?course_id=1          — filtra por grado
     *   ?subject_id=3         — filtra por materia
     *   ?is_active=true|false — filtra por estado
     *   ?is_required=true     — solo obligatorias
     *   ?search=matematica    — busca en nombre de materia o grado
     *   ?per_page=all         — devuelve TODOS los registros sin paginar
     *   ?per_page=20          — resultados por página (default: all)
     *   ?sort=weekly_hours    — campo de orden
     *   ?direction=desc       — dirección (asc|desc)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CourseSubject::with(['course', 'subject.area'])
            // ── Filtro por grado ──────────────────────────────────────────
            ->when($request->filled('course_id'), fn ($q) =>
                $q->where('course_id', $request->integer('course_id')))
            // ── Filtro por materia ───────────────────────────────────────
            ->when($request->filled('subject_id'), fn ($q) =>
                $q->where('subject_id', $request->integer('subject_id')))
            // ── Filtro por estado activo ─────────────────────────────────
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            // ── Filtro por obligatoriedad ───────────────────────────────
            ->when($request->filled('is_required'), fn ($q) =>
                $q->where('is_required', filter_var($request->is_required, FILTER_VALIDATE_BOOLEAN)))
            // ── Búsqueda por nombre de grado o materia ─────────────────────
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sub) =>
                    $sub->whereHas('course', fn ($c) => $c->where('name', 'like', $term))
                        ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', $term))
                );
            })
            // ── Ordenamiento dinámico ─────────────────────────────────────
            ->when(
                $request->filled('sort') &&
                in_array($request->sort, ['weekly_hours', 'annual_hours', 'passing_score', 'course_id', 'subject_id']),
                fn ($q) => $q->orderBy($request->sort, $request->input('direction', 'asc') === 'desc' ? 'desc' : 'asc'),
                fn ($q) => $q->orderBy('course_id')->orderBy('subject_id')
            );

        // ── Paginación o colección completa ───────────────────────────────
        $perPage = $request->input('per_page', 'all');

        $courseSubjects = ($perPage === 'all')
            ? $query->get()
            : $query->paginate((int) $perPage);

        return CourseSubjectResource::collection($courseSubjects);
    }

    public function store(StoreCourseSubjectRequest $request)
    {
        $courseSubject = $this->service->create(
            $request->validated()
        );

        return new CourseSubjectResource(
            $courseSubject->load(['course', 'subject.area'])
        );
    }

    public function show(CourseSubject $courseSubject): CourseSubjectResource
    {
        return new CourseSubjectResource($courseSubject->load(['course', 'subject.area']));
    }

    public function update(
        UpdateCourseSubjectRequest $request,
        CourseSubject $courseSubject
    ) {
        $courseSubject = $this->service->update(
            $courseSubject,
            $request->validated()
        );

        return new CourseSubjectResource(
            $courseSubject->load(['course', 'subject.area'])
        );
    }

    public function destroy(CourseSubject $courseSubject)
    {
        $this->service->delete($courseSubject);

        return response()->json([
            'message' => 'Course subject deleted successfully.'
        ]);
    }

    /**
     * PATCH /api/course-subjects/{course_subject}/toggle
     */
    public function toggle(CourseSubject $courseSubject): CourseSubjectResource
    {
        $courseSubject->update(['is_active' => ! $courseSubject->is_active]);

        return new CourseSubjectResource(
            $courseSubject->fresh()->load(['course', 'subject.area'])
        );
    }
}