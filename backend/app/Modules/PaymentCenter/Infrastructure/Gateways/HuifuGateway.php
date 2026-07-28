<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Gateways\MoneyChannelGatewayInterface;

class HuifuGateway extends AbstractPlaceholderGateway implements MoneyChannelGatewayInterface
{
    public function channelCode(): PaymentChannel
    {
        return PaymentChannel::HUIFU;
    }

    public function createPaymentOrder(CreatePaymentOrderDto $dto): PaymentResultDto
    {
        return $this->placeholderPaymentResult(
            $this->channelCode(),
            $dto->paymentOrderNo,
            $dto->businessNo,
            $dto->scene,
            $dto->amount,
            message: 'HuifuGateway skeleton created no real payment order.',
        );
    }

    public function queryPayment(PaymentCompositeQueryDto $dto): PaymentResultDto
    {
        return $this->placeholderPaymentResult(
            $this->channelCode(),
            $dto->paymentOrderNo ?? 'PAYMENT-QUERY-PLACEHOLDER',
            $dto->businessNo ?? 'BUSINESS-QUERY-PLACEHOLDER',
            $dto->scene ?? \App\Modules\PaymentCenter\Domain\Enums\PaymentScene::ORDER_CREATE,
            \App\Shared\ValueObjects\Money::zero(),
            message: 'HuifuGateway skeleton query only.',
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
            message: 'HuifuGateway skeleton refund only.',
        );
    }
}
