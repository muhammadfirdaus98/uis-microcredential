<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: you passed, here is the certificate.
 */
class CertificateReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Certificate $certificate) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your certificate: {$this->certificate->course_title}")
            ->line("Congratulations! You completed {$this->certificate->course_title}.")
            ->action('Get your certificate', route('certificates.index'))
            ->line('You can download it at any time, also after your course access ends.');
    }
}
