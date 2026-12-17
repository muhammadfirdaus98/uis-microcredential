<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\NameRequest;
use App\Models\User;

/**
 * Students ask on the website, an admin decides. Nothing is edited or deleted here.
 */
class NameRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, NameRequest $nameRequest): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Nobody approves their own name.
     */
    public function review(User $user, NameRequest $nameRequest): bool
    {
        return $user->hasRole(UserRole::Admin)
            && $nameRequest->isPending()
            && $nameRequest->user_id !== $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NameRequest $nameRequest): bool
    {
        return false;
    }

    public function delete(User $user, NameRequest $nameRequest): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
