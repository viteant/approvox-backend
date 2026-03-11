<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Adjustment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewAdjustmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Adjustment $adjustment)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Feedback for Project: {$this->adjustment->project->title}")
            ->line("Client feedback received: '{$this->adjustment->title}'")
            ->line("Type: {$this->adjustment->type->value}")
            ->action('View Adjustment', url('/'))
            ->line('Please review the request.');
    }
}
