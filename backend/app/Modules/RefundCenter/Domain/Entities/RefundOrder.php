<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Entities;

use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use DateTimeImmutable;

final readonly class RefundOrder
{
    /**
     * @param list<RefundItem> $items
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $refundNo,
        public string $businessOrderNo,
        public string $businessType,
        public RefundStatus $status,
        public RefundChannelType $channelType,
        public string $requestedAmount,
        public string $approvedAmount = '0.00',
        public string $succeededAmount = '0.00',
        public string $currency = 'CNY',
        public array $items = [],
        public ?string $reason = null,
        public ?string $rejectionReason = null,
        public bool $needsManualCompensation = false,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $reviewedAt = null,
        public ?DateTimeImmutable $executedAt = null,
        public ?DateTimeImmutable $closedAt = null,
        public ?array $metadata = null,
    ) {
    }
}
