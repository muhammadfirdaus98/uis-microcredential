<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

/**
 * Bendahari decides. PP / ID can look, so they can answer students, but they
 * cannot approve.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Finance, UserRole::Admin);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->viewAny($user);
    }

    public function viewReceipt(User $user, Payment $payment): bool
    {
        return $this->viewAny($user) || $payment->enrolment->user_id === $user->id;
    }

    /**
     * Nobody approves their own payment.
     */
    public function review(User $user, Payment $payment): bool
    {
        return $user->hasRole(UserRole::Finance)
            && $payment->isWaiting()
            && $payment->enrolment->user_id !== $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
