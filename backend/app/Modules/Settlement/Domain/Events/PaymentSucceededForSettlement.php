<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Events;

use DateTimeImmutable;

final readonly class PaymentSucceededForSettlement
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $paymentNo,
        public ?string $orderNo = null,
        public ?int $paymentId = null,
        public ?int $franchiseeId = null,
        public ?int $storeId = null,
        public string $paidAmount = '0.00',
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
