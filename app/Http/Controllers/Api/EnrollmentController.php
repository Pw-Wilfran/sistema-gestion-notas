<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\EnrollmentService;

class EnrollmentController extends Controller
{

    public function __construct(
        private EnrollmentService $service
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $enrollments = Enrollment::with(['student.user', 'section.course', 'academicYear', 'enrollmentSubjects.courseSubject.subject', 'enrollmentSubjects.rotationGroup',])
            ->latest()
            ->paginate(20);

        return EnrollmentResource::collection($enrollments);
    }

    public function store(
        StoreEnrollmentRequest $request
    ) {
        $enrollment = $this->service->create(
            $request->validated()
        );

        return new EnrollmentResource(
            $enrollment
        );
    }

    public function show(Enrollment $enrollment): EnrollmentResource
    {
        return new EnrollmentResource($enrollment->load(['student.user', 'section.course', 'academicYear', 'enrollmentSubjects.courseSubject.subject', 'enrollmentSubjects.rotationGroup']));
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): EnrollmentResource
    {
        $enrollment->update($request->validated());

        return new EnrollmentResource($enrollment->load(['student', 'section', 'academicYear']));
    }

    public function destroy(Enrollment $enrollment): JsonResponse
    {
        $enrollment->delete();

        return response()->json(['message' => 'Enrollment deleted successfully.'], 200);
    }
}