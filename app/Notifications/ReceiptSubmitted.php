<?php

namespace App\Notifications;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To Bendahari: a receipt is waiting.
 */
class ReceiptSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $enrolment = $this->payment->enrolment;

        return (new MailMessage)
            ->subject("Payment to check: {$enrolment->course->title}")
            ->line("{$enrolment->user->certificateName()} sent a payment receipt.")
            ->line("Course: {$enrolment->course->title} ({$enrolment->course->code})")
            ->line("Amount: RM {$this->payment->amount}")
            ->line("Transfer reference: {$enrolment->paymentReference()}")
            ->action('Check the payment', PaymentResource::getUrl('view', ['record' => $this->payment], panel: 'admin'))
            ->line('The student can start the course after you approve it.');
    }
}
