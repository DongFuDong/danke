<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Events;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class RefundSucceeded
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentChannel $channel,
        public Money $refundAmount,
        public ?string $paymentGroupNo = null,
        public ?string $outTradeNo = null,
        public ?string $outRefundNo = null,
        public ?string $channelRefundNo = null,
        public ?DateTimeImmutable $occurredAt = null,
        public array $metadata = [],
    ) {
    }
}
