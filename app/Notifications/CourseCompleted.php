<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To a student who passed but did not confirm the name yet. Sent after an hour.
 */
class CourseCompleted extends Notification implements ShouldQueue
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

    /**
     * Most students confirm right after the exam and do not need this.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->enrolment->needsCertificate();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->enrolment->course->title;

        return (new MailMessage)
            ->subject("You passed! Get your certificate: {$title}")
            ->line("Congratulations! You completed {$title}.")
            ->line('One last step: check that your name is correct. Then your certificate is ready at once.')
            ->action('Check my name', route('certificates.index'));
    }
}
