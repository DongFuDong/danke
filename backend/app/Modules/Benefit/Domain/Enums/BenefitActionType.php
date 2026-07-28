<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Enums;

enum BenefitActionType: string
{
    case GRANT = 'grant';
    case RESERVE = 'reserve';
    case USE = 'use';
    case RELEASE = 'release';
    case REVERSE = 'reverse';
}
