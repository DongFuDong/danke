<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\DTO\WriteOffLineDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Gateways\WriteOffChannelGatewayInterface;

class BenefitCouponGateway extends AbstractPlaceholderGateway implements WriteOffChannelGatewayInterface
{
    public function channelCode(): PaymentChannel
    {
        return PaymentChannel::BENEFIT_COUPON;
    }

    public function writeOffLine(WriteOffLineDto $dto): PaymentResultDto
    {
        return $this->placeholderWriteOffResult(
            $dto,
            'BenefitCouponGateway skeleton write-off only.',
        );
    }
}
