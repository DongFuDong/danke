<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Enums;

enum PointsAccountStatus: string
{
    case ACTIVE = 'active';
    case FROZEN = 'frozen';
    case CLOSED = 'closed';
}
