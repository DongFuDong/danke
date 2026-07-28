<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Points\Application\Services;

use App\Modules\Points\Application\Services\PointsTransactionService;
use App\Modules\Points\Application\Services\SignInService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SignInServiceTest extends TestCase
{
    public function test_sign_in_grants_points_and_creates_single_record_for_the_day(): void
    {
        $accountRepository = new InMemoryPointsAccountRepository();
        $transactionRepository = new InMemoryPointsTransactionRepository();
        $recordRepository = new InMemorySignInRecordRepository();

        $pointsTransactionService = new PointsTransactionService(
            $accountRepository,
            $transactionRepository,
        );

        $service = new SignInService(
            $recordRepository,
            $pointsTransactionService,
        );

        $first = $service->signIn(
            userId: 501,
            rewardPoints: 8,
            signAt: new DateTimeImmutable('2026-06-03 09:00:00'),
        );

        $second = $service->signIn(
            userId: 501,
            rewardPoints: 8,
            signAt: new DateTimeImmutable('2026-06-03 18:00:00'),
        );

        $account = $accountRepository->findByUserAndScope(501, 'platform', 0);

        $this->assertSame($first->id, $second->id);
        $this->assertNotNull($account);
        $this->assertSame(8, $account?->availablePoints);
        $this->assertSame(8, $account?->totalEarnedPoints);
        $this->assertCount(1, $transactionRepository->all());
        $this->assertSame('2026-06-03', $first->signDate);
        $this->assertSame(1, $first->streakDays);
    }

    public function test_second_day_sign_in_increments_streak_and_appends_points_transaction(): void
    {
        $accountRepository = new InMemoryPointsAccountRepository();
        $transactionRepository = new InMemoryPointsTransactionRepository();
        $recordRepository = new InMemorySignInRecordRepository();

        $pointsTransactionService = new PointsTransactionService(
            $accountRepository,
            $transactionRepository,
        );

        $service = new SignInService(
            $recordRepository,
            $pointsTransactionService,
        );

        $service->signIn(
            userId: 502,
            rewardPoints: 5,
            signAt: new DateTimeImmutable('2026-06-03 09:00:00'),
        );

        $secondDay = $service->signIn(
            userId: 502,
            rewardPoints: 5,
            signAt: new DateTimeImmutable('2026-06-04 09:00:00'),
        );

        $account = $accountRepository->findByUserAndScope(502, 'platform', 0);

        $this->assertNotNull($account);
        $this->assertSame(10, $account?->availablePoints);
        $this->assertSame(2, $secondDay->streakDays);
        $this->assertCount(2, $transactionRepository->all());
    }
}
