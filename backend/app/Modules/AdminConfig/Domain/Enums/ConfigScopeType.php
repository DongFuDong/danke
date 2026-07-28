<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\Enums;

enum ConfigScopeType: string
{
    case PLATFORM = 'platform';
    case FRANCHISEE = 'franchisee';
    case STORE = 'store';
    case CATEGORY = 'category';

    public function rank(): int
    {
        return match ($this) {
            self::CATEGORY => 4,
            self::STORE => 3,
            self::FRANCHISEE => 2,
            self::PLATFORM => 1,
        };
    }
}
