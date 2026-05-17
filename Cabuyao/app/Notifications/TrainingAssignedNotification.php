<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Training;

class TrainingAssignedNotification extends Notification
{
    use Queueable;

    protected $training;

    public function __construct(Training $training)
    {
        $this->training = $training;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'training_id' => $this->training->id,
            'training_title' => $this->training->title,
            'message' => "You have been assigned to a new training: {$this->training->title}",
            'type' => 'training_assigned',
            'action_url' => route('trainings.show', $this->training),
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('New Training Assignment')
            ->greeting('Hello!')
            ->line("You have been assigned to a new training: {$this->training->title}")
            ->line("Department: {$this->training->department->name}")
            ->line("Description: {$this->training->description}")
            ->action('View Training', route('trainings.show', $this->training))
            ->line('Please complete this training as soon as possible.')
            ->salutation('Best regards, Training Management System');
    }

    public function toArray($notifiable)
    {
        return [
            'training_id' => $this->training->id,
            'training_title' => $this->training->title,
            'message' => "You have been assigned to a new training: {$this->training->title}",
        ];
    }
}
