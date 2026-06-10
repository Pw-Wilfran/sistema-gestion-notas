<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeriodRequest;
use App\Http\Requests\UpdatePeriodRequest;
use App\Http\Resources\PeriodResource;
use App\Models\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $periods = Period::with('academicYear')
            ->orderBy('number')
            ->paginate(20);

        return PeriodResource::collection($periods);
    }

    public function store(StorePeriodRequest $request): PeriodResource
    {
        $period = Period::create($request->validated());

        return new PeriodResource($period->load('academicYear'));
    }

    public function show(Period $period): PeriodResource
    {
        return new PeriodResource($period->load('academicYear'));
    }

    public function update(UpdatePeriodRequest $request, Period $period): PeriodResource
    {
        $period->update($request->validated());

        return new PeriodResource($period->load('academicYear'));
    }

    public function destroy(Period $period): JsonResponse
    {
        $period->delete();

        return response()->json(['message' => 'Period deleted successfully.'], 200);
    }
}