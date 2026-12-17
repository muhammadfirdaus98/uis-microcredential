<?php

namespace App\Policies;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;

/**
 * Admin (PP / ID) manages every course. A lecturer can only see their own
 * courses, and can only change them before they are published.
 */
class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function view(User $user, Course $course): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($user->hasRole(UserRole::Lecturer) && $course->isTaughtBy($user));
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Course $course): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($this->view($user, $course) && $course->status === CourseStatus::Draft);
    }

    /**
     * Fee, access time and the other settings a lecturer may not change.
     */
    public function manageSettings(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function publish(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->hasRole(UserRole::Admin)
            && $course->status === CourseStatus::Draft
            && ! $course->enrolments()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
