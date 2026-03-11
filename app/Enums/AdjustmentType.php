<?php

declare(strict_types=1);

namespace App\Enums;

enum AdjustmentType: string
{
    case CORRECTION = 'CORRECTION';
    case SUGGESTION = 'SUGGESTION';
}
