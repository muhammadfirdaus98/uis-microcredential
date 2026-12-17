<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * To a new Bendahari or lecturer: choose your password.
 */
class StaffInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    private const int VALID_DAYS = 7;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $name = config()->string('app.name');

        return (new MailMessage)
            ->subject("Your {$name} account")
            ->greeting("Hello {$notifiable->name},")
            ->line("An account was made for you on {$name}, as {$notifiable->role->getLabel()}.")
            ->line('Choose a password to start using it.')
            ->action('Choose a password', URL::temporarySignedRoute('invitation', now()->addDays(self::VALID_DAYS), ['user' => $notifiable->id]))
            ->line('This link works for '.self::VALID_DAYS.' days. If you did not expect this email, you can ignore it.');
    }
}
