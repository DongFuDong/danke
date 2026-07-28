<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\DTO;

use DateTimeImmutable;

final readonly class SignInRecordDto
{
    /**
     * @param array<string, mixed>|null $ruleSnapshot
     */
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $signDate,
        public DateTimeImmutable $signAt,
        public string $signChannel = 'user_app',
        public int $rewardPoints = 0,
        public int $streakDays = 1,
        public string $bonusType = 'normal',
        public int $bonusPoints = 0,
        public ?array $ruleSnapshot = null,
        public ?int $pointsTransactionId = null,
        public ?string $idempotencyKey = null,
    ) {
    }
}
