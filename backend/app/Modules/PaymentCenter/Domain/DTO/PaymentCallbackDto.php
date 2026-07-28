<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use DateTimeImmutable;

final readonly class PaymentCallbackDto
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $callbackNo,
        public PaymentChannel $channel,
        public array $payload,
        public DateTimeImmutable $receivedAt,
        public ?string $signature = null,
        public ?string $paymentOrderNo = null,
        public ?string $businessNo = null,
        public ?PaymentScene $scene = null,
        public ?string $paymentGroupNo = null,
        public array $metadata = [],
    ) {
    }
}
