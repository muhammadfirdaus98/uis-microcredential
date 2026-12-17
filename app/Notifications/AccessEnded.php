<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: the time is up, and the course was not completed.
 */
class AccessEnded extends Notification implements ShouldQueue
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
        $restart = $course->isFree() ? 'start from the beginning' : 'pay the full fee again and start from the beginning';

        $mail = (new MailMessage)
            ->subject("Your access has ended: {$course->title}")
            ->line("Your access to {$course->title} has ended before you completed the course.");

        return $course->canBeJoined()
            ? $mail->line("You can enrol again. You will {$restart}.")->action('See the course', route('courses.show', $course))
            : $mail->line('This course is not open for enrolment right now.');
    }
}
