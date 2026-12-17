<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Only for the admin panel. Users manage their own profile in the settings pages.
 * Admins are made by the developer, see the user:admin command.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * An admin cannot change another admin, or themselves.
     */
    public function update(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin) && ! $model->hasRole(UserRole::Admin);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
