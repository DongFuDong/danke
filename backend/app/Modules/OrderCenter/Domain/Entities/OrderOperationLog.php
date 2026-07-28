<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderOperationLog
{
    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $operationNo,
        public string $orderNo,
        public string $operationType,
        public string $operatorType,
        public ?int $operatorId,
        public DateTimeImmutable $occurredAt,
        public ?array $payload = null,
        public ?array $meta = null,
    ) {
    }
}
