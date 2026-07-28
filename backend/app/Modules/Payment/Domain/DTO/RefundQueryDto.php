<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class RefundQueryDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public ?string $transactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $channelRefundNo = null,
        public array $metadata = [],
    ) {
    }
}
