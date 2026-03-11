<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AdjustmentResolved;
use App\Notifications\AdjustmentResolvedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendAdjustmentResolvedNotification implements ShouldQueue
{
    public function handle(AdjustmentResolved $event): void
    {
        $client = $event->adjustment->reportedByClient;
        if ($client) {
            $client->notify(new AdjustmentResolvedNotification($event->adjustment));
        }
    }
}
