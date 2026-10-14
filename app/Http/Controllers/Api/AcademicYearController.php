<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use App\Services\AcademicYearService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AcademicYearController extends Controller
{
    public function __construct(private readonly AcademicYearService $service) {}

    public function index(): AnonymousResourceCollection
    {
        $years = AcademicYear::with('gradingSystem')
            ->orderByDesc('year')
            ->paginate(20);

        return AcademicYearResource::collection($years);
    }

    public function store(StoreAcademicYearRequest $request): AcademicYearResource
    {
        $year = $this->service->store($request->validated());

        return new AcademicYearResource($year->load('gradingSystem'));
    }

    public function show(AcademicYear $academicYear): AcademicYearResource
    {
        return new AcademicYearResource($academicYear->load(['gradingSystem', 'periods']));
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): AcademicYearResource
    {
        $year = $this->service->update($academicYear, $request->validated());

        return new AcademicYearResource($year->load('gradingSystem'));
    }

    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $this->service->delete($academicYear);

        return response()->json(['message' => 'Academic year deleted successfully.'], 200);
    }

    /**
     * PATCH /academic-years/{academic_year}/activate
     * Activa este año académico. Requiere que no exista otro año activo en la institución.
     */
    public function activate(AcademicYear $academicYear): AcademicYearResource
    {
        $year = $this->service->activate($academicYear);

        return new AcademicYearResource($year->load('gradingSystem'));
    }

    /**
     * PATCH /academic-years/{academic_year}/close
     * Cierra el año académico (estado histórico permanente).
     */
    public function close(AcademicYear $academicYear): AcademicYearResource
    {
        $year = $this->service->close($academicYear);

        return new AcademicYearResource($year->load('gradingSystem'));
    }
}