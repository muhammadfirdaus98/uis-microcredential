<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: finish before your access ends. Sent 7 days and 1 day before.
 */
class AccessEndsSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enrolment $enrolment, public int $progress) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Not when the email waited too long, or the student finished in the meantime.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->enrolment->daysLeft() !== null;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->enrolment->course;
        $endsAt = $this->enrolment->access_until?->timezone('Asia/Kuala_Lumpur')->format('j F Y, g:i A');
        $restart = $course->isFree() ? 'start from the beginning' : 'pay the full fee again and start from the beginning';

        return (new MailMessage)
            ->subject("Your access ends soon: {$course->title}")
            ->line("Your access to {$course->title} ends on {$endsAt}.")
            ->line("You have finished {$this->progress}% of the course. Pass the final exam before then to get your certificate.")
            ->line("If you don't finish in time, you can enrol again, but you will {$restart}.")
            ->action('Continue the course', route('learn.index', $course));
    }
}
