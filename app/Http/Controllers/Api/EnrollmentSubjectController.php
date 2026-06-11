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
        // Verificar que la matrícula existe
        if (!$enrollment->exists) {
            return response()->json(['error' => 'Enrollment not found'], 404);
        }

        // Consultar todas las enrollment subjects sin filtro para diagnosticar
        $allSubjects = \App\Models\EnrollmentSubject::all();
        
        // Consultar solo las que corresponden a esta matrícula
        $subjects = $enrollment
            ->enrollmentSubjects()
            ->with([
                'courseSubject.subject',
                'rotationGroup'
            ])
            ->get();

        return response()->json([
            'enrollment_id' => $enrollment->id,
            'enrollment_exists' => $enrollment->exists,
            'total_enrollment_subjects_in_db' => $allSubjects->count(),
            'total_for_this_enrollment' => $subjects->count(),
            'all_enrollment_subjects_ids' => $allSubjects->pluck('enrollment_id')->unique()->toArray(),
            'data' => EnrollmentSubjectResource::collection($subjects)
        ]);
    }

    public function activate(
        EnrollmentSubject $enrollmentSubject
    ) {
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
        return new EnrollmentSubjectResource(
            $enrollmentSubject->load([
                'enrollment',
                'courseSubject.subject',
                'rotationGroup'
            ])
        );
    }
}