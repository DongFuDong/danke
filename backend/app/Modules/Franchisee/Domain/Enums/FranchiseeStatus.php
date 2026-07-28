<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Enums;

enum FranchiseeStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case FROZEN = 'frozen';
    case EXPIRED = 'expired';
    case TERMINATED = 'terminated';
}
