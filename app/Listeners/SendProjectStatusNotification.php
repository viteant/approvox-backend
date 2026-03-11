<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProjectStatusChanged;
use App\Notifications\ProjectStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendProjectStatusNotification implements ShouldQueue
{
    public function handle(ProjectStatusChanged $event): void
    {
        $client = $event->project->client;
        if ($client) {
            $client->notify(new ProjectStatusNotification($event->project));
        }
    }
}
