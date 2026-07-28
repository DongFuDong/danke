<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Enums;

enum PointsTransactionDirection: string
{
    case CREDIT = 'credit';
    case DEBIT = 'debit';
}
