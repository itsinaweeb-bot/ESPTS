<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserApprovedNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Your account has been approved')
            ->greeting('Hello ' . ($notifiable->name ?? ''))
            ->line('Good news! Your account has been approved by the administrator.')
            ->line('You can now log in and start using the system.')
            ->action('Go to Login', url(route('login')))
            ->line('If you did not request this account, no further action is required.');
    }
}


