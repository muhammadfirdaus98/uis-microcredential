<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\User;

/**
 * Certificates are made by the system, never by hand, and are never deleted.
 */
class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Opens the PDF. A student cannot download a cancelled one.
     */
    public function view(User $user, Certificate $certificate): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($certificate->enrolment->user_id === $user->id && $certificate->isValid());
    }

    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Correct the name, cancel, or make valid again.
     */
    public function update(User $user, Certificate $certificate): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, Certificate $certificate): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
