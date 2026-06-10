<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AcademicYearController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $years = AcademicYear::with('gradingSystem')
            ->orderByDesc('year')
            ->paginate(20);

        return AcademicYearResource::collection($years);
    }

    public function store(StoreAcademicYearRequest $request): AcademicYearResource
    {
        $year = AcademicYear::create($request->validated());

        return new AcademicYearResource($year->load('gradingSystem'));
    }

    public function show(AcademicYear $academicYear): AcademicYearResource
    {
        return new AcademicYearResource($academicYear->load(['gradingSystem', 'periods']));
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): AcademicYearResource
    {
        $academicYear->update($request->validated());

        return new AcademicYearResource($academicYear->load('gradingSystem'));
    }

    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $academicYear->delete();

        return response()->json(['message' => 'Academic year deleted successfully.'], 200);
    }
}