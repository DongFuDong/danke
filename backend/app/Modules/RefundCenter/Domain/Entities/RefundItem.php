<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Entities;

final readonly class RefundItem
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $refundNo,
        public string $itemNo,
        public string $itemType,
        public string $requestedAmount,
        public string $approvedAmount = '0.00',
        public string $succeededAmount = '0.00',
        public int $quantity = 1,
        public ?array $metadata = null,
    ) {
    }
}
