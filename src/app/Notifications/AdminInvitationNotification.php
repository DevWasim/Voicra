<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Voicra admin invitation')
            ->greeting('Welcome to Voicra Admin')
            ->line('You have been invited to help operate the Voicra control center.')
            ->line('This invitation expires in 48 hours and requires two-factor authentication before access is granted.')
            ->action('Accept invitation', $this->url);
    }
}
