<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ReceiptSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The student sends a bank transfer receipt, and Bendahari is told by email.
 */
class SubmitReceipt
{
    /**
     * Returns null when the enrolment is not waiting for a payment, for example
     * after a second click.
     */
    public function __invoke(Enrolment $enrolment, UploadedFile $receipt): ?Payment
    {
        $payment = DB::transaction(function () use ($enrolment, $receipt): ?Payment {
            $enrolment = Enrolment::query()->lockForUpdate()->findOrFail($enrolment->id);

            if ($enrolment->status !== EnrolmentStatus::PendingPayment) {
                return null;
            }

            $payment = new Payment([
                'enrolment_id' => $enrolment->id,
                'amount' => $enrolment->fee,
                'receipt_path' => $receipt->store('receipts/'.now()->format('Y/m'), 'local'), // private
                'receipt_hash' => hash_file('sha256', $receipt->getRealPath()),
            ]);
            $payment->status = PaymentStatus::Submitted;
            $payment->save();

            $enrolment->status = EnrolmentStatus::PaymentReview;
            $enrolment->save();

            return $payment;
        });

        if ($payment !== null) {
            Notification::send(
                User::query()->where('role', UserRole::Finance)->whereNotNull('email_verified_at')->get(),
                new ReceiptSubmitted($payment),
            );
        }

        return $payment;
    }
}
