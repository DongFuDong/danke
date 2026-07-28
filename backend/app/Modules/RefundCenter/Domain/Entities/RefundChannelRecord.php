<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Entities;

use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use DateTimeImmutable;

final readonly class RefundChannelRecord
{
    /**
     * @param array<string, mixed>|null $requestPayload
     * @param array<string, mixed>|null $responsePayload
     */
    public function __construct(
        public ?int $id,
        public string $channelRecordNo,
        public string $refundNo,
        public RefundChannelType $channelType,
        public string $status,
        public string $requestedAmount,
        public string $confirmedAmount = '0.00',
        public ?string $channelRefundNo = null,
        public ?string $paymentRefundNo = null,
        public ?string $paymentOrderNo = null,
        public ?string $idempotencyKey = null,
        public ?array $requestPayload = null,
        public ?array $responsePayload = null,
        public ?DateTimeImmutable $executedAt = null,
        public ?DateTimeImmutable $confirmedAt = null,
    ) {
    }
}
