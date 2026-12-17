<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Quiz;
use App\Models\User;

/**
 * Follows the course. A quiz is locked once a student has attempted it.
 */
class QuizPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function view(User $user, Quiz $quiz): bool
    {
        return $user->can('view', $quiz->activity->section->course);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $user->can('update', $quiz->activity->section->course) && ! $quiz->isLocked();
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return false;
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
