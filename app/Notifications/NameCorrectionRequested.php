<?php

namespace App\Notifications;

use App\Filament\Resources\NameRequests\NameRequestResource;
use App\Models\NameRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the admins: a student wants another name on the certificate.
 */
class NameCorrectionRequested extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject('Name correction to check')
            ->line("{$this->request->user->email} asks to correct the name on the certificate.")
            ->line("Now: {$this->request->old_name}")
            ->line("New: {$this->request->new_name}")
            ->action('Check the name', NameRequestResource::getUrl(panel: 'admin'));
    }
}
