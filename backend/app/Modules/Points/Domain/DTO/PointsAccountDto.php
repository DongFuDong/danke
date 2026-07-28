<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\DTO;

use App\Modules\Points\Domain\Enums\PointsAccountStatus;
use DateTimeImmutable;

final readonly class PointsAccountDto
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $scopeType = 'platform',
        public int $scopeId = 0,
        public int $availablePoints = 0,
        public int $frozenPoints = 0,
        public int $expiringPoints = 0,
        public int $totalEarnedPoints = 0,
        public int $totalSpentPoints = 0,
        public int $totalExpiredPoints = 0,
        public ?DateTimeImmutable $nextExpireAt = null,
        public int $version = 0,
        public PointsAccountStatus $status = PointsAccountStatus::ACTIVE,
        public ?int $legacyMemberId = null,
    ) {
    }
}
