<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserRejectedNotification extends Notification
{
    use Queueable;

    protected string $reason;

    public function __construct(string $reason = '')
    {
        $this->reason = $reason;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $mail = (new MailMessage)
            ->subject('Your account request was declined')
            ->greeting('Hello ' . ($notifiable->name ?? ''))
            ->line('We’re sorry, but your account request has been declined by the administrator.');

        if (!empty($this->reason)) {
            $mail->line('Reason: ' . $this->reason);
        }

        return $mail->line('If you believe this was a mistake, please contact HR.');
    }
}


