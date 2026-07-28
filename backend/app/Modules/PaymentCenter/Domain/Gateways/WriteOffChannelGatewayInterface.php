<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\DTO\WriteOffLineDto;

interface WriteOffChannelGatewayInterface extends ChannelGatewayInterface
{
    public function writeOffLine(WriteOffLineDto $dto): PaymentResultDto;
}
