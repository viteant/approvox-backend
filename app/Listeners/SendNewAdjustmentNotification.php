<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AdjustmentCreated;
use App\Models\User;
use App\Enums\UserRole;
use App\Notifications\NewAdjustmentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendNewAdjustmentNotification implements ShouldQueue
{
    public function handle(AdjustmentCreated $event): void
    {
        // Notify all admins
        $admins = User::where('role', UserRole::ADMIN)->get();
        
        /** @var User $admin */
        foreach ($admins as $admin) {
            $admin->notify(new NewAdjustmentNotification($event->adjustment));
        }
    }
}
