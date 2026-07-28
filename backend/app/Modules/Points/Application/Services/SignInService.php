<?php

declare(strict_types=1);

namespace App\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\SignInRecordRepositoryInterface;
use App\Modules\Points\Domain\DTO\SignInRecordDto;
use App\Modules\Points\Domain\DTO\PointsTransactionRequestDto;
use App\Modules\Points\Domain\Enums\PointsTransactionDirection;
use App\Modules\Points\Domain\Enums\PointsTransactionType;
use DateTimeImmutable;

class SignInService
{
    public function __construct(
        private readonly SignInRecordRepositoryInterface $signInRecordRepository,
        private readonly PointsTransactionService $pointsTransactionService,
    ) {
    }

    public function signIn(
        int $userId,
        int $rewardPoints,
        ?DateTimeImmutable $signAt = null,
    ): SignInRecordDto {
        $signedAt = $signAt ?? new DateTimeImmutable();
        $signDate = $signedAt->format('Y-m-d');
        $existing = $this->signInRecordRepository->findByUserAndSignDate(
            $userId,
            $signDate,
        );

        if ($existing !== null) {
            return $existing;
        }

        $transaction = $this->pointsTransactionService->record(
            new PointsTransactionRequestDto(
                transactionNo: sprintf('PTS-SIGN-%d-%s', $userId, str_replace('-', '', $signDate)),
                userId: $userId,
                direction: PointsTransactionDirection::CREDIT,
                transactionType: PointsTransactionType::SIGN_IN,
                points: $rewardPoints,
                sourceModule: 'member',
                sourceType: 'sign_in',
                sourceId: $signDate,
                idempotencyKey: sprintf('sign-in:%d:%s', $userId, $signDate),
                remark: 'Daily sign-in reward.',
                occurredAt: $signedAt,
            )
        );

        $previous = $this->signInRecordRepository->latestByUserId($userId);
        $expectedPreviousDate = $signedAt->modify('-1 day')->format('Y-m-d');
        $streakDays = 1;

        if ($previous !== null && $previous->signDate === $expectedPreviousDate) {
            $streakDays = $previous->streakDays + 1;
        }

        return $this->signInRecordRepository->create(
            new SignInRecordDto(
                id: null,
                userId: $userId,
                signDate: $signDate,
                signAt: $signedAt,
                signChannel: 'user_app',
                rewardPoints: $rewardPoints,
                streakDays: $streakDays,
                bonusType: 'normal',
                bonusPoints: 0,
                ruleSnapshot: [
                    'reward_points' => $rewardPoints,
                    'growth_is_separate' => true,
                ],
                pointsTransactionId: $transaction->id,
                idempotencyKey: sprintf('sign-in:%d:%s', $userId, $signDate),
            )
        );
    }
}
