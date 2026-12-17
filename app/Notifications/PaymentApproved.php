<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: the course is open.
 */
class PaymentApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enrolment $enrolment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->enrolment->course;
        $endsOn = $this->enrolment->access_until?->timezone('Asia/Kuala_Lumpur')->format('j F Y');

        return (new MailMessage)
            ->subject("You can start now: {$course->title}")
            ->line("Your payment for {$course->title} is approved.")
            ->when($endsOn, fn (MailMessage $mail) => $mail->line("Your access ends on {$endsOn}. Please finish the course before then."))
            ->action('Start the course', route('learn.index', $course));
    }
}
