<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\DTO;

use App\Modules\Points\Domain\Enums\PointsTransactionDirection;
use App\Modules\Points\Domain\Enums\PointsTransactionType;
use DateTimeImmutable;

final readonly class PointsTransactionDto
{
    public function __construct(
        public ?int $id,
        public string $transactionNo,
        public int $pointsAccountId,
        public int $userId,
        public string $scopeType,
        public int $scopeId,
        public PointsTransactionDirection $direction,
        public PointsTransactionType $transactionType,
        public int $points,
        public int $beforePoints,
        public int $afterPoints,
        public int $frozenPointsDelta = 0,
        public string $sourceModule = 'system',
        public string $sourceType = 'manual',
        public string $sourceId = '',
        public ?string $sourceNo = null,
        public string $idempotencyKey = '',
        public ?DateTimeImmutable $expireAt = null,
        public ?int $relatedTransactionId = null,
        public string $operatorType = 'system',
        public ?int $operatorId = null,
        public string $remark = '',
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
