<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CourseOutcome;
use App\Models\User;

/**
 * Follows the course: whoever may change the course may change its outcomes.
 */
class CourseOutcomePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function view(User $user, CourseOutcome $outcome): bool
    {
        return $user->can('view', $outcome->course);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function update(User $user, CourseOutcome $outcome): bool
    {
        return $user->can('update', $outcome->course);
    }

    public function delete(User $user, CourseOutcome $outcome): bool
    {
        return $this->update($user, $outcome);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }
}
