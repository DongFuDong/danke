<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\DTO;

use App\Modules\Points\Domain\Enums\PointsTransactionDirection;
use App\Modules\Points\Domain\Enums\PointsTransactionType;
use DateTimeImmutable;

final readonly class PointsTransactionRequestDto
{
    public function __construct(
        public string $transactionNo,
        public int $userId,
        public PointsTransactionDirection $direction,
        public PointsTransactionType $transactionType,
        public int $points,
        public string $scopeType = 'platform',
        public int $scopeId = 0,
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
