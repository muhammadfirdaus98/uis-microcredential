<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: send another receipt.
 */
class PaymentRejected extends Notification implements ShouldQueue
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
        $course = $this->payment->enrolment->course;

        return (new MailMessage)
            ->subject("Please check your payment: {$course->title}")
            ->line("We could not approve your payment for {$course->title}.")
            ->line("Reason: {$this->payment->reject_reason}")
            ->action('Send a new receipt', route('courses.payment', $course));
    }
}
