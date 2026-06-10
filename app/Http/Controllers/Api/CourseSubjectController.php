<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseSubjectRequest;
use App\Http\Requests\UpdateCourseSubjectRequest;
use App\Http\Resources\CourseSubjectResource;
use App\Models\CourseSubject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\CourseSubjectService;

class CourseSubjectController extends Controller
{
    public function __construct(
        private CourseSubjectService $service
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $courseSubjects = CourseSubject::with(['course', 'subject'])
            ->latest()
            ->paginate(20);

        return CourseSubjectResource::collection($courseSubjects);
    }

    public function store(StoreCourseSubjectRequest $request)
    {
        $courseSubject = $this->service->create(
            $request->validated()
        );

        return new CourseSubjectResource(
            $courseSubject->load(['course', 'subject'])
        );
    }

    public function show(CourseSubject $courseSubject): CourseSubjectResource
    {
        return new CourseSubjectResource($courseSubject->load(['course', 'subject']));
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
            $courseSubject->load(['course', 'subject'])
        );
    }

    public function destroy(CourseSubject $courseSubject)
    {
        $this->service->delete($courseSubject);

        return response()->json([
            'message' => 'Course subject deleted successfully.'
        ]);
    }
}