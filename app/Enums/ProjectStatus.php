<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case PENDING = 'pending';
    case QUOTING = 'quoting';
    case PREPARING = 'preparing';
    case DEVELOPING = 'developing';
    case REVIEWING = 'reviewing';
    case FIXING = 'fixing';
    case APPROVING = 'approving';
    case COMPLETED = 'completed';
    case ON_HOLD = 'on_hold';
    case CANCELLED = 'cancelled';

    public function allowsClientFeedback(): bool
    {
        return match ($this) {
            self::PREPARING, self::REVIEWING, self::APPROVING => true,
            default => false,
        };
    }
}
