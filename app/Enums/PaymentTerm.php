<?php

namespace App\Enums;

enum PaymentTerm: string
{
    case CASH_ON_DELIVERY = 'cash_on_delivery';
    case RECURRING_MONTHLY = 'recurring_monthly';
    case DEFERRED_DATES = 'deferred_dates';
    case MILESTONES = 'milestones';
}
