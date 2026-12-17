<?php

namespace App\Notifications;

use App\Enums\NameRequestStatus;
use App\Models\NameRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the student: the new name is approved or not.
 */
class NameCorrectionReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public NameRequest $request) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->request->status === NameRequestStatus::Approved) {
            return (new MailMessage)
                ->subject('Your name is corrected')
                ->line("The name on your certificates is now: {$this->request->new_name}.")
                ->action('My certificates', route('certificates.index'));
        }

        return (new MailMessage)
            ->subject('Your name was not changed')
            ->line("We could not change your name to {$this->request->new_name}.")
            ->line("Reason: {$this->request->reject_reason}")
            ->action('My certificates', route('certificates.index'));
    }
}
