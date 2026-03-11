<?php

declare(strict_types=1);

namespace App\Enums;

enum MilestoneStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED_BY_CLIENT = 'APPROVED_BY_CLIENT';
    case PAID = 'PAID';
}
