<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\PointsAccountRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsAccountDto;

class InMemoryPointsAccountRepository implements PointsAccountRepositoryInterface
{
    /**
     * @var array<string, PointsAccountDto>
     */
    private array $accounts = [];

    private int $nextId = 1;

    public function findByUserAndScope(int $userId, string $scopeType, int $scopeId): ?PointsAccountDto
    {
        return $this->accounts[$this->key($userId, $scopeType, $scopeId)] ?? null;
    }

    public function create(PointsAccountDto $account): PointsAccountDto
    {
        $persisted = new PointsAccountDto(
            id: $this->nextId++,
            userId: $account->userId,
            scopeType: $account->scopeType,
            scopeId: $account->scopeId,
            availablePoints: $account->availablePoints,
            frozenPoints: $account->frozenPoints,
            expiringPoints: $account->expiringPoints,
            totalEarnedPoints: $account->totalEarnedPoints,
            totalSpentPoints: $account->totalSpentPoints,
            totalExpiredPoints: $account->totalExpiredPoints,
            nextExpireAt: $account->nextExpireAt,
            version: $account->version,
            status: $account->status,
            legacyMemberId: $account->legacyMemberId,
        );

        $this->accounts[$this->key($persisted->userId, $persisted->scopeType, $persisted->scopeId)] = $persisted;

        return $persisted;
    }

    public function updateSnapshot(PointsAccountDto $account): PointsAccountDto
    {
        $this->accounts[$this->key($account->userId, $account->scopeType, $account->scopeId)] = $account;

        return $account;
    }

    private function key(int $userId, string $scopeType, int $scopeId): string
    {
        return sprintf('%d:%s:%d', $userId, $scopeType, $scopeId);
    }
}
