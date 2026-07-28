<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

final readonly class PaymentReplayRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public PaymentCallbackType $callbackType,
        public PaymentChannel $channel,
        public ?string $paymentOrderNo = null,
        public ?string $businessNo = null,
        public ?string $outTradeNo = null,
        public ?string $outRefundNo = null,
        public ?string $channelTradeNo = null,
        public ?string $channelRefundNo = null,
        public array $metadata = [],
    ) {
    }
}
