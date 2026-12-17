<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CertificateTemplate;
use App\Models\User;

/**
 * The template holds the signature of the Naib Canselor, so only an admin
 * (PP / ID) can manage it.
 */
class CertificateTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, CertificateTemplate $template): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, CertificateTemplate $template): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, CertificateTemplate $template): bool
    {
        return $user->hasRole(UserRole::Admin) && ! $template->is_current && ! $template->isUsed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
