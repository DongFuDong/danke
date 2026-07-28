<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

class BalancePaymentCallbackParser extends AbstractMoneyPaymentCallbackParser
{
    public function channelCode(): PaymentChannel
    {
        return PaymentChannel::BALANCE;
    }
}
