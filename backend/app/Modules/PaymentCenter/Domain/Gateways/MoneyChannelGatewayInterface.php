<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;

interface MoneyChannelGatewayInterface extends ChannelGatewayInterface
{
    public function createPaymentOrder(CreatePaymentOrderDto $dto): PaymentResultDto;

    public function queryPayment(PaymentCompositeQueryDto $dto): PaymentResultDto;

    public function createRefund(PaymentRefund $refund): PaymentResultDto;
}
