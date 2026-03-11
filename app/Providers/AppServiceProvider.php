<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use App\Events\ProjectStatusChanged;
use App\Listeners\SendProjectStatusNotification;
use App\Events\AdjustmentCreated;
use App\Listeners\SendNewAdjustmentNotification;
use App\Events\AdjustmentResolved;
use App\Listeners\SendAdjustmentResolvedNotification;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(\App\Models\User::class, \App\Policies\UserPolicy::class);

        Event::listen(ProjectStatusChanged::class, SendProjectStatusNotification::class);
        Event::listen(AdjustmentCreated::class, SendNewAdjustmentNotification::class);
        Event::listen(AdjustmentResolved::class, SendAdjustmentResolvedNotification::class);
    }
}
