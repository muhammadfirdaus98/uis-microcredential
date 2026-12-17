<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentRejected;
use Illuminate\Support\Facades\DB;

/**
 * Something is wrong with the receipt. The student gets the reason and can
 * send another one.
 */
class RejectPayment
{
    /**
     * Returns false when someone already approved or rejected it.
     */
    public function __invoke(Payment $payment, User $reviewer, string $reason): bool
    {
        $isRejected = DB::transaction(function () use ($payment, $reviewer, $reason): bool {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $payment->isWaiting()) {
                return false;
            }

            $payment->status = PaymentStatus::Rejected;
            $payment->reviewed_by = $reviewer->id;
            $payment->reviewed_at = now();
            $payment->reject_reason = $reason;
            $payment->save();

            $payment->enrolment->status = EnrolmentStatus::PendingPayment;
            $payment->enrolment->save();

            return true;
        });

        if ($isRejected) {
            $payment->refresh()->enrolment->user->notify(new PaymentRejected($payment));
        }

        return $isRejected;
    }
}
