<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher() || $user->isStudent() || $user->isGuardian();
    }

    public function view(User $user, Course $course): Response
    {
        if ($user->institution_id !== null && $user->institution_id !== $course->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Course $course): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $course->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function delete(User $user, Course $course): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $course->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function toggle(User $user, Course $course): Response
    {
        return $this->update($user, $course);
    }
}
