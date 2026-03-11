<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Adjustment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AdjustmentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Adjustment $adjustment)
    {
    }
}
