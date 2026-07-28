<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Enums;

enum RefundChannelType: string
{
    case ORIGINAL_PAYMENT = 'original_payment';
    case BALANCE = 'balance';
    case MIXED = 'mixed';
    case OFFLINE_MANUAL = 'offline_manual';
    case WRITEOFF_REVERSE = 'writeoff_reverse';
}
