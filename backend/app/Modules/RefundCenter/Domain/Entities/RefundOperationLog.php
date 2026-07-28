<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Entities;

use App\Modules\RefundCenter\Domain\Enums\RefundOperationType;
use DateTimeImmutable;

final readonly class RefundOperationLog
{
    /**
     * @param array<string, mixed>|null $payload
     */
    public function __construct(
        public ?int $id,
        public string $refundNo,
        public RefundOperationType $operationType,
        public string $operatorType,
        public ?int $operatorId = null,
        public ?string $remark = null,
        public ?array $payload = null,
        public ?DateTimeImmutable $createdAt = null,
    ) {
    }
}
