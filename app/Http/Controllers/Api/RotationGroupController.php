<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRotationGroupRequest;
use App\Http\Requests\UpdateRotationGroupRequest;
use App\Http\Resources\RotationGroupResource;
use App\Models\RotationGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RotationGroupController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $groups = RotationGroup::with(['section', 'academicYear'])
            ->latest()
            ->paginate(20);

        return RotationGroupResource::collection($groups);
    }

    public function store(StoreRotationGroupRequest $request): RotationGroupResource
    {
        $group = RotationGroup::create($request->validated());

        return new RotationGroupResource($group->load(['section', 'academicYear']));
    }

    public function show(RotationGroup $rotationGroup): RotationGroupResource
    {
        return new RotationGroupResource($rotationGroup->load(['section', 'academicYear']));
    }

    public function update(UpdateRotationGroupRequest $request, RotationGroup $rotationGroup): RotationGroupResource
    {
        $rotationGroup->update($request->validated());

        return new RotationGroupResource($rotationGroup->load(['section', 'academicYear']));
    }

    public function destroy(RotationGroup $rotationGroup): JsonResponse
    {
        $rotationGroup->delete();

        return response()->json(['message' => 'Rotation group deleted successfully.'], 200);
    }

    public function executeRotation(
        \App\Http\Requests\RotateGroupRequest $request,
        RotationGroup $rotationGroup,
        \App\Services\Academic\RotationService $rotationService
    ): JsonResponse {
        $result = $rotationService->applyRotation(
            $rotationGroup->id,
            $request->validated('period_id'),
            $request->validated('course_subject_id')
        );

        return response()->json($result);
    }
}