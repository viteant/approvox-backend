<?php

declare(strict_types=1);

namespace App\Enums;

enum QuotationStatus: string
{
    case DRAFTED = 'DRAFTED';
    case PENDING_CLIENT = 'PENDING_CLIENT';
    case NEGOTIATING = 'NEGOTIATING';
    case ACCEPTED = 'ACCEPTED';
    case REJECTED = 'REJECTED';
}
