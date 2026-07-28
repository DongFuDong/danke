<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderEvent
{
    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $orderNo,
        public string $eventName,
        public DateTimeImmutable $occurredAt,
        public ?array $payload = null,
        public ?array $meta = null,
        public ?string $eventNo = null,
    ) {
    }
}
