<?php

namespace App\Policies;

use App\Models\RotationGroup;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RotationGroupPolicy
{
    /**
     * Módulo administrativo de rotaciones: solo el ADMINISTRADOR de la institución.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, RotationGroup $rotationGroup): Response
    {
        if ($user->institution_id !== null && $user->institution_id !== $rotationGroup->institution_id) {
            return Response::denyAsNotFound();
        }

        if ($user->isAdmin()) {
            return Response::allow();
        }

        if ($user->isTeacher()) {
            $hasAssignment = \App\Models\AcademicAssignment::where('teacher_id', $user->teacher?->id)
                ->where(function ($q) use ($rotationGroup) {
                    $q->where('rotation_group_id', $rotationGroup->id)
                      ->orWhere('section_id', $rotationGroup->section_id);
                })
                ->where('is_active', true)
                ->exists();

            if ($hasAssignment) {
                return Response::allow();
            }
        }

        return Response::deny();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, RotationGroup $rotationGroup): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $rotationGroup->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function delete(User $user, RotationGroup $rotationGroup): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $rotationGroup->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function toggle(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->update($user, $rotationGroup);
    }

    public function syncStudents(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->update($user, $rotationGroup);
    }

    public function rotate(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->update($user, $rotationGroup);
    }

    public function manageSubjects(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->update($user, $rotationGroup);
    }

    public function viewSubjects(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->view($user, $rotationGroup);
    }

    public function viewStudents(User $user, RotationGroup $rotationGroup): Response
    {
        return $this->view($user, $rotationGroup);
    }
}
