<?php

declare(strict_types=1);

namespace App\Modules\Points\Infrastructure\Repositories;

use App\Modules\Points\Domain\Contracts\SignInRecordRepositoryInterface;
use App\Modules\Points\Domain\DTO\SignInRecordDto;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentSignInRecordRepository implements SignInRecordRepositoryInterface
{
    public function findByUserAndSignDate(int $userId, string $signDate): ?SignInRecordDto
    {
        $record = DB::table('sign_in_records')
            ->where('user_id', $userId)
            ->where('sign_date', $signDate)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function latestByUserId(int $userId): ?SignInRecordDto
    {
        $record = DB::table('sign_in_records')
            ->where('user_id', $userId)
            ->orderByDesc('sign_date')
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(SignInRecordDto $record): SignInRecordDto
    {
        $id = (int) DB::table('sign_in_records')->insertGetId([
            'user_id' => $record->userId,
            'sign_date' => $record->signDate,
            'sign_at' => $record->signAt->format('Y-m-d H:i:s'),
            'sign_channel' => $record->signChannel,
            'reward_points' => $record->rewardPoints,
            'streak_days' => $record->streakDays,
            'bonus_type' => $record->bonusType,
            'bonus_points' => $record->bonusPoints,
            'rule_snapshot' => $record->ruleSnapshot !== null ? json_encode($record->ruleSnapshot, JSON_THROW_ON_ERROR) : null,
            'points_transaction_id' => $record->pointsTransactionId,
            'idempotency_key' => $record->idempotencyKey,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new SignInRecordDto(
            id: $id,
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
    }

    private function mapRecord(object $record): SignInRecordDto
    {
        return new SignInRecordDto(
            id: (int) $record->id,
            userId: (int) $record->user_id,
            signDate: (string) $record->sign_date,
            signAt: new DateTimeImmutable((string) $record->sign_at),
            signChannel: (string) $record->sign_channel,
            rewardPoints: (int) $record->reward_points,
            streakDays: (int) $record->streak_days,
            bonusType: (string) $record->bonus_type,
            bonusPoints: (int) $record->bonus_points,
            ruleSnapshot: $record->rule_snapshot !== null ? json_decode((string) $record->rule_snapshot, true, 512, JSON_THROW_ON_ERROR) : null,
            pointsTransactionId: $record->points_transaction_id !== null ? (int) $record->points_transaction_id : null,
            idempotencyKey: $record->idempotency_key !== null ? (string) $record->idempotency_key : null,
        );
    }
}
