<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Section;
use App\Models\User;

/**
 * Follows the course: whoever may change the course may change its sections.
 */
class SectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function view(User $user, Section $section): bool
    {
        return $user->can('view', $section->course);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Lecturer);
    }

    public function update(User $user, Section $section): bool
    {
        return $user->can('update', $section->course);
    }

    public function delete(User $user, Section $section): bool
    {
        return $this->update($user, $section) && ! $section->hasStudentRecords();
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
