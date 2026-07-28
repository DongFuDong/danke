<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\Enums;

enum AdminDataScopeLevel: string
{
    case PLATFORM = 'platform';
    case FRANCHISEE = 'franchisee';
    case STORE = 'store';

    public function label(): string
    {
        return match ($this) {
            self::PLATFORM => '全平台',
            self::FRANCHISEE => '加盟商',
            self::STORE => '门店',
        };
    }
}
