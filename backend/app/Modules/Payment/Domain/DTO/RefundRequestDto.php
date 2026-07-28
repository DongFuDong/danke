<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class RefundRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public string $transactionNo,
        public string $outTradeNo,
        public string $amount,
        public ?string $reason = null,
        public ?string $callbackUrl = null,
        public ?string $channelTradeNo = null,
        public array $metadata = [],
    ) {
    }
}
