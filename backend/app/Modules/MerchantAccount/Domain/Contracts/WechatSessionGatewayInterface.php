<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Contracts;

interface WechatSessionGatewayInterface
{
    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $wechatCode): array;
}
