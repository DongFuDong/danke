<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\SignInRecordRepositoryInterface;
use App\Modules\Points\Domain\DTO\SignInRecordDto;

class InMemorySignInRecordRepository implements SignInRecordRepositoryInterface
{
    /**
     * @var array<string, SignInRecordDto>
     */
    private array $recordsByUserAndDate = [];

    /**
     * @var array<int, list<SignInRecordDto>>
     */
    private array $recordsByUser = [];

    private int $nextId = 1;

    public function findByUserAndSignDate(int $userId, string $signDate): ?SignInRecordDto
    {
        return $this->recordsByUserAndDate[$this->key($userId, $signDate)] ?? null;
    }

    public function latestByUserId(int $userId): ?SignInRecordDto
    {
        $records = $this->recordsByUser[$userId] ?? [];

        if ($records === []) {
            return null;
        }

        usort(
            $records,
            static fn (SignInRecordDto $left, SignInRecordDto $right): int => strcmp($right->signDate, $left->signDate)
        );

        return $records[0];
    }

    public function create(SignInRecordDto $record): SignInRecordDto
    {
        $persisted = new SignInRecordDto(
            id: $this->nextId++,
            userId: $record->userId,
            signDate: $record->signDate,
            signAt: $record->signAt,
            signChannel: $record->signChannel,
            rewardPoints: $record->rewardPoints,
            streakDays: $record->streakDays,
            bonusType: $record->bonusType,
            bonusPoints: $record->bonusPoints,
            ruleSnapshot: $record->ruleSnapshot,
            pointsTransactionId: $record->pointsTransactionId,
            idempotencyKey: $record->idempotencyKey,
        );

        $this->recordsByUserAndDate[$this->key($persisted->userId, $persisted->signDate)] = $persisted;
        $this->recordsByUser[$persisted->userId] ??= [];
        $this->recordsByUser[$persisted->userId][] = $persisted;

        return $persisted;
    }

    private function key(int $userId, string $signDate): string
    {
        return sprintf('%d:%s', $userId, $signDate);
    }
}
