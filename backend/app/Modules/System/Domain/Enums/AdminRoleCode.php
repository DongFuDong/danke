<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\Enums;

enum AdminRoleCode: string
{
    case ADMINISTRATOR = 'platform_admin';
    case OPERATOR = 'platform_operator';
    case CUSTOMER_SERVICE = 'platform_customer_service';
    case FINANCE = 'platform_finance';
    case DEVICE_OPERATOR = 'device_operator';
    case DATA_ANALYST = 'data_analyst';

    public function label(): string
    {
        return match ($this) {
            self::ADMINISTRATOR => '后台管理员',
            self::OPERATOR => '平台运营',
            self::CUSTOMER_SERVICE => '平台客服',
            self::FINANCE => '平台财务',
            self::DEVICE_OPERATOR => '设备运维',
            self::DATA_ANALYST => '数据分析',
        };
    }
}
