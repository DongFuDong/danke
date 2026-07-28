<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderRenewal
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $orderNo,
        public string $renewalNo,
        public string $status,
        public ?DateTimeImmutable $startAt = null,
        public ?DateTimeImmutable $endAt = null,
        public ?OrderAmountSnapshot $amountSnapshot = null,
        public ?array $meta = null,
    ) {
    }
}
