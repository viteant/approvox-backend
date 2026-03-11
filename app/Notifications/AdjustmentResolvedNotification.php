<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Adjustment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdjustmentResolvedNotification extends Notification implements ShouldQueue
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
            ->subject("Feedback Resolved: {$this->adjustment->title}")
            ->line("The adjustment '{$this->adjustment->title}' for your project '{$this->adjustment->project->title}' has been resolved.")
            ->action('View Project', url('/'))
            ->line('Thank you for your patience.');
    }
}
