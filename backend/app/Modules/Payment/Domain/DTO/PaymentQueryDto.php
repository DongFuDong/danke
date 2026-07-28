<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class PaymentQueryDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?string $paymentOrderNo = null,
        public ?string $transactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $channelTradeNo = null,
        public array $metadata = [],
    ) {
    }
}
