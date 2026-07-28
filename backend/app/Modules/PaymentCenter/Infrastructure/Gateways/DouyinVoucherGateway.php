<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\DTO\WriteOffLineDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Gateways\WriteOffChannelGatewayInterface;

class DouyinVoucherGateway extends AbstractPlaceholderGateway implements WriteOffChannelGatewayInterface
{
    public function channelCode(): PaymentChannel
    {
        return PaymentChannel::DOUYIN_VOUCHER;
    }

    public function writeOffLine(WriteOffLineDto $dto): PaymentResultDto
    {
        return $this->placeholderWriteOffResult(
            $dto,
            'DouyinVoucherGateway skeleton write-off only.',
        );
    }
}
