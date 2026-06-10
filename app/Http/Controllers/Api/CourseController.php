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
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $courses = Course::query()
            ->withCount('courseSubjects')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('level')
            ->paginate($request->integer('per_page', 15));

        return CourseResource::collection($courses);
    }

    /**
     * POST /api/master/courses
     */
    public function store(StoreCourseRequest $request): CourseResource
    {
        $course = Course::create($request->validated());

        return new CourseResource($course);
    }

    /**
     * GET /api/master/courses/{course}
     */
    public function show(Course $course): CourseResource
    {
        $course->loadCount('courseSubjects');

        return new CourseResource($course);
    }

    /**
     * PUT /api/master/courses/{course}
     */
    public function update(UpdateCourseRequest $request, Course $course): CourseResource
    {
        $course->update($request->validated());

        return new CourseResource($course->fresh()->loadCount('courseSubjects'));
    }

    /**
     * DELETE /api/master/courses/{course}
     */
    public function destroy(Course $course): JsonResponse
    {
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
        $course->update(['is_active' => ! $course->is_active]);

        return new CourseResource($course->fresh());
    }
}
