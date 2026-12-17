<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: you got more time.
 */
class AccessExtended extends Notification implements ShouldQueue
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
        $endsAt = $this->enrolment->access_until?->timezone('Asia/Kuala_Lumpur')->format('j F Y, g:i A');

        return (new MailMessage)
            ->subject("You have more time: {$course->title}")
            ->line("Your access to {$course->title} now ends on {$endsAt}.")
            ->line('Your progress is still there.')
            ->action('Continue the course', route('learn.index', $course));
    }
}
