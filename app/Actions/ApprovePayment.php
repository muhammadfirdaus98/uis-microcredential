<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentApproved;
use Illuminate\Support\Facades\DB;

/**
 * Bendahari saw the money in the bank account. The course opens, and the
 * access time starts now, not when the student paid.
 */
class ApprovePayment
{
    /**
     * Returns false when someone already approved or rejected it.
     */
    public function __invoke(Payment $payment, User $reviewer): bool
    {
        $isApproved = DB::transaction(function () use ($payment, $reviewer): bool {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $payment->isWaiting()) {
                return false;
            }

            $payment->status = PaymentStatus::Verified;
            $payment->reviewed_by = $reviewer->id;
            $payment->reviewed_at = now();
            $payment->save();

            $payment->enrolment->activate();

            return true;
        });

        if ($isApproved) {
            $payment->refresh()->enrolment->user->notify(new PaymentApproved($payment->enrolment));
        }

        return $isApproved;
    }
}
