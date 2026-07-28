<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Gateways\MoneyChannelGatewayInterface;
use App\Shared\ValueObjects\Money;

class BalanceGateway extends AbstractPlaceholderGateway implements MoneyChannelGatewayInterface
{
    public function channelCode(): PaymentChannel
    {
        return PaymentChannel::BALANCE;
    }

    public function createPaymentOrder(CreatePaymentOrderDto $dto): PaymentResultDto
    {
        return $this->placeholderPaymentResult(
            $this->channelCode(),
            $dto->paymentOrderNo,
            $dto->businessNo,
            $dto->scene,
            $dto->amount,
            message: 'BalanceGateway skeleton created no real balance payment order.',
        );
    }

    public function queryPayment(PaymentCompositeQueryDto $dto): PaymentResultDto
    {
        return $this->placeholderPaymentResult(
            $this->channelCode(),
            $dto->paymentOrderNo ?? 'PAYMENT-QUERY-PLACEHOLDER',
            $dto->businessNo ?? 'BUSINESS-QUERY-PLACEHOLDER',
            $dto->scene ?? PaymentScene::ORDER_CREATE,
            Money::zero(),
            message: 'BalanceGateway skeleton query only.',
        );
    }

    public function createRefund(PaymentRefund $refund): PaymentResultDto
    {
        return $this->placeholderPaymentResult(
            $this->channelCode(),
            $refund->paymentOrderNo,
            $refund->businessNo,
            $refund->scene,
            $refund->amount,
            message: 'BalanceGateway skeleton refund only.',
        );
    }
}
