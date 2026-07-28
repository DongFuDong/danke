<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Enums;

enum MerchantIdentityType: string
{
    case ACCOUNT = 'account';
    case MOBILE = 'mobile';
    case OPENID = 'openid';
    case UNIONID = 'unionid';
}
