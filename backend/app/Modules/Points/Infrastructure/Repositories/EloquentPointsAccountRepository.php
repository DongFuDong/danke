<?php

declare(strict_types=1);

namespace App\Modules\Points\Infrastructure\Repositories;

use App\Modules\Points\Domain\Contracts\PointsAccountRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsAccountDto;
use App\Modules\Points\Domain\Enums\PointsAccountStatus;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentPointsAccountRepository implements PointsAccountRepositoryInterface
{
    public function findByUserAndScope(int $userId, string $scopeType, int $scopeId): ?PointsAccountDto
    {
        $record = DB::table('points_accounts')
            ->where('user_id', $userId)
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(PointsAccountDto $account): PointsAccountDto
    {
        $id = (int) DB::table('points_accounts')->insertGetId([
            'user_id' => $account->userId,
            'scope_type' => $account->scopeType,
            'scope_id' => $account->scopeId,
            'available_points' => $account->availablePoints,
            'frozen_points' => $account->frozenPoints,
            'expiring_points' => $account->expiringPoints,
            'total_earned_points' => $account->totalEarnedPoints,
            'total_spent_points' => $account->totalSpentPoints,
            'total_expired_points' => $account->totalExpiredPoints,
            'next_expire_at' => $account->nextExpireAt?->format('Y-m-d H:i:s'),
            'version' => $account->version,
            'status' => $account->status->value,
            'legacy_member_id' => $account->legacyMemberId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new PointsAccountDto(
            id: $id,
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
    }

    public function updateSnapshot(PointsAccountDto $account): PointsAccountDto
    {
        DB::table('points_accounts')
            ->where('id', $account->id)
            ->update([
                'available_points' => $account->availablePoints,
                'frozen_points' => $account->frozenPoints,
                'expiring_points' => $account->expiringPoints,
                'total_earned_points' => $account->totalEarnedPoints,
                'total_spent_points' => $account->totalSpentPoints,
                'total_expired_points' => $account->totalExpiredPoints,
                'next_expire_at' => $account->nextExpireAt?->format('Y-m-d H:i:s'),
                'version' => $account->version,
                'status' => $account->status->value,
                'legacy_member_id' => $account->legacyMemberId,
                'updated_at' => now(),
            ]);

        return $account;
    }

    private function mapRecord(object $record): PointsAccountDto
    {
        return new PointsAccountDto(
            id: (int) $record->id,
            userId: (int) $record->user_id,
            scopeType: (string) $record->scope_type,
            scopeId: (int) $record->scope_id,
            availablePoints: (int) $record->available_points,
            frozenPoints: (int) $record->frozen_points,
            expiringPoints: (int) $record->expiring_points,
            totalEarnedPoints: (int) $record->total_earned_points,
            totalSpentPoints: (int) $record->total_spent_points,
            totalExpiredPoints: (int) $record->total_expired_points,
            nextExpireAt: $record->next_expire_at !== null ? new DateTimeImmutable((string) $record->next_expire_at) : null,
            version: (int) $record->version,
            status: PointsAccountStatus::from((string) $record->status),
            legacyMemberId: $record->legacy_member_id !== null ? (int) $record->legacy_member_id : null,
        );
    }
}
