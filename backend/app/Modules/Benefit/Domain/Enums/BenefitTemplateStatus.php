<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Enums;

enum BenefitTemplateStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
}
