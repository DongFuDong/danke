<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

interface ChannelGatewayInterface
{
    public function channelCode(): PaymentChannel;

    public function verifySignature(PaymentCallbackDto $callback): bool;
}
