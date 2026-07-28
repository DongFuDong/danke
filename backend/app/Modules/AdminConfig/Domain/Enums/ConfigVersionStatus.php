<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\Enums;

enum ConfigVersionStatus: string
{
    case DRAFT = 'draft';
    case SCHEDULED = 'scheduled';
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case SUPERSEDED = 'superseded';
}
