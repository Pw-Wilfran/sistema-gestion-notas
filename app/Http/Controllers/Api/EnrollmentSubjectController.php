<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Http\Resources\EnrollmentSubjectResource;
use App\Services\EnrollmentSubjectService;

class EnrollmentSubjectController extends Controller
{
    public function __construct(
        private EnrollmentSubjectService $service
    ) {}

    public function index(Enrollment $enrollment)
    {
        $subjects = $enrollment
            ->enrollmentSubjects()
            ->with([
                'courseSubject.subject',
                'courseSubject.course',
                'rotationGroup',
            ])
            ->get();

        return response()->json([
            'data' => EnrollmentSubjectResource::collection($subjects),
        ]);
    }

    public function activate(
        EnrollmentSubject $enrollmentSubject
    ) {
        $this->authorize('update', $enrollmentSubject);
        $subject = $this->service
            ->activate($enrollmentSubject);

        return new EnrollmentSubjectResource(
            $subject->load([
                'courseSubject.subject',
                'rotationGroup'
            ])
        );
    }

    public function deactivate(
        EnrollmentSubject $enrollmentSubject
    ) {
        $this->authorize('update', $enrollmentSubject);
        $subject = $this->service
            ->deactivate($enrollmentSubject);

        return new EnrollmentSubjectResource(
            $subject->load([
                'courseSubject.subject',
                'rotationGroup'
            ])
        );
    }

    public function show(EnrollmentSubject $enrollmentSubject)
    {
        $this->authorize('view', $enrollmentSubject);
        return new EnrollmentSubjectResource(
            $enrollmentSubject->load([
                'enrollment',
                'courseSubject.subject',
                'rotationGroup'
            ])
        );
    }
}