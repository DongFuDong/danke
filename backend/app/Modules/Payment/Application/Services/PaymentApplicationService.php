<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;

class PaymentApplicationService
{
    public function __construct(
        private readonly MoneyChannelGateway $defaultMoneyChannelGateway,
    ) {
    }

    public function overview(): array
    {
        return [
            'module' => 'Payment',
            'status' => 'placeholder',
            'default_money_gateway' => $this->defaultMoneyChannelGateway->channelCode(),
            'message' => 'Payment module skeleton is ready.',
        ];
    }
}
