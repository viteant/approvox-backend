<?php

declare(strict_types=1);

namespace App\Enums;

enum AdjustmentStatus: string
{
    case PENDING = 'PENDING';
    case IN_PROGRESS = 'IN_PROGRESS';
    case POSTPONED = 'POSTPONED';
    case RESOLVED = 'RESOLVED';
}
