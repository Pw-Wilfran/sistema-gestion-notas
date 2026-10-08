<?php

namespace App\Policies;

use App\Models\Section;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher() || $user->isStudent() || $user->isGuardian();
    }

    public function view(User $user, Section $section): Response
    {
        if ($user->institution_id !== null && $user->institution_id !== $section->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Section $section): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $section->institution_id) {
            return Response::denyAsNotFound();
        }

        if ($section->academicYear?->status === 'CLOSED') {
            return Response::deny('No se puede modificar una sección perteneciente a un año lectivo cerrado.');
        }

        return Response::allow();
    }

    public function delete(User $user, Section $section): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $section->institution_id) {
            return Response::denyAsNotFound();
        }

        if ($section->academicYear?->status === 'CLOSED') {
            return Response::deny('No se puede eliminar una sección perteneciente a un año lectivo cerrado.');
        }

        return Response::allow();
    }

    public function toggle(User $user, Section $section): Response
    {
        return $this->update($user, $section);
    }
}
