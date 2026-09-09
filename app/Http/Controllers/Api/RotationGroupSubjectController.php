<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RotationGroupSubjectController extends Controller
{
    /**
     * Display a listing of the subjects for a rotation group.
     */
    public function index(RotationGroup $rotationGroup)
    {
        $this->authorize('viewSubjects', $rotationGroup);

        $subjects = $rotationGroup->rotationGroupSubjects()
            ->with(['courseSubject.subject'])
            ->orderBy('rotation_order')
            ->get();

        return response()->json([
            'data' => $subjects
        ]);
    }

    /**
     * Store or update a newly created subject in the rotation group.
     */
    public function store(Request $request, RotationGroup $rotationGroup)
    {
        $this->authorize('manageSubjects', $rotationGroup);

        $institutionId = $request->user()?->institution_id;
        $subjectRule = Rule::exists('course_subjects', 'id');
        if ($institutionId !== null) {
            $subjectRule = $subjectRule->where('institution_id', $institutionId);
        }

        $validated = $request->validate([
            'course_subject_id' => [
                'required',
                'integer',
                $subjectRule,
            ],
            'rotation_order' => [
                'required',
                'integer',
                'min:1'
            ],
            'is_active' => 'sometimes|boolean'
        ]);

        // Verificar si la materia seleccionada pertenece al grado de la sección del grupo y a la misma institución
        $courseSubject = \App\Models\CourseSubject::find($validated['course_subject_id']);
        $section = $rotationGroup->section;
        
        if (!$courseSubject || !$section || $courseSubject->course_id !== $section->course_id || $courseSubject->institution_id !== $rotationGroup->institution_id) {
            return response()->json([
                'message' => 'The selected subject does not belong to the section\'s course.'
            ], 422);
        }

        // Verificar si el orden ya está ocupado por OTRA materia
        $existingOrder = RotationGroupSubject::where('rotation_group_id', $rotationGroup->id)
            ->where('rotation_order', $validated['rotation_order'])
            ->where('course_subject_id', '!=', $validated['course_subject_id'])
            ->exists();

        if ($existingOrder) {
            return response()->json([
                'message' => 'El orden de rotación seleccionado ya está ocupado por otra materia en este grupo.'
            ], 422);
        }

        // Crear o actualizar
        $rotationGroupSubject = RotationGroupSubject::updateOrCreate(
            [
                'rotation_group_id' => $rotationGroup->id,
                'course_subject_id' => $validated['course_subject_id']
            ],
            [
                'rotation_order' => $validated['rotation_order'],
                'is_active' => $validated['is_active'] ?? true,
            ]
        );

        return response()->json([
            'message' => 'Rotation subject assigned successfully.',
            'data' => $rotationGroupSubject->load('courseSubject.subject')
        ], 200);
    }

    /**
     * Remove the specified subject from the rotation group.
     */
    public function destroy(RotationGroup $rotationGroup, int $courseSubjectId)
    {
        $this->authorize('manageSubjects', $rotationGroup);

        $deleted = RotationGroupSubject::where('rotation_group_id', $rotationGroup->id)
            ->where('course_subject_id', $courseSubjectId)
            ->delete();

        if ($deleted) {
            return response()->json([
                'message' => 'Rotation subject removed successfully.'
            ]);
        }

        return response()->json([
            'message' => 'Rotation subject not found in this group.'
        ], 404);
    }

    /**
     * Toggle the active state of a subject in the rotation group.
     */
    public function toggle(RotationGroup $rotationGroup, int $courseSubjectId)
    {
        $this->authorize('manageSubjects', $rotationGroup);

        $subject = RotationGroupSubject::where('rotation_group_id', $rotationGroup->id)
            ->where('course_subject_id', $courseSubjectId)
            ->first();

        if (!$subject) {
            return response()->json([
                'message' => 'Rotation subject not found in this group.'
            ], 404);
        }

        $subject->is_active = !$subject->is_active;
        $subject->save();

        return response()->json([
            'message' => 'Rotation subject status updated successfully.',
            'is_active' => $subject->is_active
        ]);
    }
}
