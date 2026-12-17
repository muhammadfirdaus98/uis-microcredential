<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;

/**
 * Follows the course. Activities that students have used cannot be deleted.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->can('view', $activity->section->course);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->can('update', $activity->section->course);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity) && ! $activity->hasStudentRecords();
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
