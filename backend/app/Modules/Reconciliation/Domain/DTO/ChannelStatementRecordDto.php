<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Domain\DTO;

final readonly class ChannelStatementRecordDto
{
    /**
     * @param array<string, mixed> $rawPayload
     * @param array<string, mixed> $normalizedPayload
     */
    public function __construct(
        public string $recordNo,
        public string $batchNo,
        public string $channelType,
        public string $statementType,
        public string $businessType,
        public ?string $channelTradeNo,
        public ?string $paymentOrderNo,
        public ?string $refundTransactionNo,
        public string $amount,
        public string $status,
        public array $rawPayload = [],
        public array $normalizedPayload = [],
    ) {
    }
}
