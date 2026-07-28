<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Shared\ValueObjects\Money;

final readonly class PaymentResultDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public bool $successful,
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentStatus $status,
        public PaymentChannel $channel,
        public Money $requestedAmount,
        public Money $paidAmount,
        public ?string $transactionNo = null,
        public ?string $channelTradeNo = null,
        public ?string $message = null,
        public array $metadata = [],
    ) {
    }
}
