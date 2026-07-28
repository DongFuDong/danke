<?php

declare(strict_types=1);

namespace App\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\PointsAccountRepositoryInterface;
use App\Modules\Points\Domain\Contracts\PointsTransactionRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsAccountDto;
use App\Modules\Points\Domain\DTO\PointsTransactionDto;
use App\Modules\Points\Domain\DTO\PointsTransactionRequestDto;
use App\Modules\Points\Domain\Enums\PointsAccountStatus;
use App\Modules\Points\Domain\Enums\PointsTransactionDirection;
use App\Modules\Points\Domain\Enums\PointsTransactionType;
use InvalidArgumentException;

class PointsTransactionService
{
    public function __construct(
        private readonly PointsAccountRepositoryInterface $pointsAccountRepository,
        private readonly PointsTransactionRepositoryInterface $pointsTransactionRepository,
    ) {
    }

    public function record(PointsTransactionRequestDto $request): PointsTransactionDto
    {
        $existing = $this->pointsTransactionRepository->findByIdempotencyKey(
            $request->idempotencyKey,
        );

        if ($existing !== null) {
            return $existing;
        }

        $account = $this->pointsAccountRepository->findByUserAndScope(
            $request->userId,
            $request->scopeType,
            $request->scopeId,
        ) ?? $this->pointsAccountRepository->create(
            new PointsAccountDto(
                id: null,
                userId: $request->userId,
                scopeType: $request->scopeType,
                scopeId: $request->scopeId,
                status: PointsAccountStatus::ACTIVE,
            )
        );

        $beforePoints = $account->availablePoints;
        $afterPoints = $this->applyPoints(
            currentPoints: $beforePoints,
            direction: $request->direction,
            points: $request->points,
        );

        $transaction = $this->pointsTransactionRepository->create(
            new PointsTransactionDto(
                id: null,
                transactionNo: $request->transactionNo,
                pointsAccountId: $account->id ?? 0,
                userId: $account->userId,
                scopeType: $account->scopeType,
                scopeId: $account->scopeId,
                direction: $request->direction,
                transactionType: $request->transactionType,
                points: $request->points,
                beforePoints: $beforePoints,
                afterPoints: $afterPoints,
                frozenPointsDelta: $request->frozenPointsDelta,
                sourceModule: $request->sourceModule,
                sourceType: $request->sourceType,
                sourceId: $request->sourceId,
                sourceNo: $request->sourceNo,
                idempotencyKey: $request->idempotencyKey,
                expireAt: $request->expireAt,
                relatedTransactionId: $request->relatedTransactionId,
                operatorType: $request->operatorType,
                operatorId: $request->operatorId,
                remark: $request->remark,
                occurredAt: $request->occurredAt,
            )
        );

        $this->pointsAccountRepository->updateSnapshot(
            $this->buildUpdatedAccount(
                account: $account,
                transactionType: $request->transactionType,
                direction: $request->direction,
                points: $request->points,
                afterPoints: $afterPoints,
            )
        );

        return $transaction;
    }

    private function buildUpdatedAccount(
        PointsAccountDto $account,
        PointsTransactionType $transactionType,
        PointsTransactionDirection $direction,
        int $points,
        int $afterPoints,
    ): PointsAccountDto {
        $earned = $account->totalEarnedPoints;
        $spent = $account->totalSpentPoints;
        $expired = $account->totalExpiredPoints;

        if ($direction === PointsTransactionDirection::CREDIT) {
            $earned += $points;
        } elseif ($transactionType === PointsTransactionType::EXPIRE) {
            $expired += $points;
        } else {
            $spent += $points;
        }

        return new PointsAccountDto(
            id: $account->id,
            userId: $account->userId,
            scopeType: $account->scopeType,
            scopeId: $account->scopeId,
            availablePoints: $afterPoints,
            frozenPoints: $account->frozenPoints,
            expiringPoints: $account->expiringPoints,
            totalEarnedPoints: $earned,
            totalSpentPoints: $spent,
            totalExpiredPoints: $expired,
            nextExpireAt: $account->nextExpireAt,
            version: $account->version + 1,
            status: $account->status,
            legacyMemberId: $account->legacyMemberId,
        );
    }

    private function applyPoints(
        int $currentPoints,
        PointsTransactionDirection $direction,
        int $points,
    ): int {
        if ($direction === PointsTransactionDirection::CREDIT) {
            return $currentPoints + $points;
        }

        if ($points > $currentPoints) {
            throw new InvalidArgumentException('Insufficient available points for points debit.');
        }

        return $currentPoints - $points;
    }
}
