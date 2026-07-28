<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Infrastructure\Repositories;

use App\Modules\Franchisee\Domain\Contracts\FranchiseeRepositoryInterface;
use App\Modules\Franchisee\Domain\Entities\Franchisee;
use App\Modules\Franchisee\Domain\Entities\FranchiseeStatusLog;
use App\Modules\Franchisee\Domain\Enums\FranchiseeStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EloquentFranchiseeRepository implements FranchiseeRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function paginate(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));

        $query = $this->baseListQuery();

        $name = trim((string) ($filters['name'] ?? ''));
        if ($name !== '') {
            $query->where('franchisees.name', 'like', '%' . $name . '%');
        }

        $contactName = trim((string) ($filters['contact_name'] ?? ''));
        if ($contactName !== '') {
            $query->where('franchisees.contact_name', 'like', '%' . $contactName . '%');
        }

        $contactMobile = trim((string) ($filters['contact_mobile'] ?? ''));
        if ($contactMobile !== '') {
            $query->where('franchisees.contact_mobile', 'like', '%' . $contactMobile . '%');
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('franchisees.status', $status);
        }

        $total = (clone $query)->count();

        $items = $query
            ->orderByDesc('franchisees.updated_at')
            ->orderByDesc('franchisees.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn ($record): array => $this->mapListRow((array) $record))
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => (int) ceil($total / $pageSize),
            ],
        ];
    }

    public function findById(int $franchiseeId): ?Franchisee
    {
        $record = DB::table('franchisees')
            ->where('id', $franchiseeId)
            ->whereNull('deleted_at')
            ->first();

        return $record ? $this->mapEntity((array) $record) : null;
    }

    public function save(Franchisee $franchisee): Franchisee
    {
        $payload = [
            'legacy_com_id' => $franchisee->legacyComId,
            'name' => $franchisee->name,
            'status' => $franchisee->status->value,
            'parent_franchisee_id' => $franchisee->parentFranchiseeId,
            'contact_name' => $franchisee->contactName,
            'contact_mobile' => $franchisee->contactMobile,
            'settlement_subject_name' => $franchisee->settlementSubjectName,
            'remarks' => $franchisee->remarks,
            'updated_at' => now(),
        ];

        if ($franchisee->id === null) {
            $id = (int) DB::table('franchisees')->insertGetId($payload + [
                'created_at' => now(),
            ]);

            return new Franchisee(
                id: $id,
                name: $franchisee->name,
                status: $franchisee->status,
                legacyComId: $franchisee->legacyComId,
                parentFranchiseeId: $franchisee->parentFranchiseeId,
                contactName: $franchisee->contactName,
                contactMobile: $franchisee->contactMobile,
                settlementSubjectName: $franchisee->settlementSubjectName,
                remarks: $franchisee->remarks,
            );
        }

        DB::table('franchisees')
            ->where('id', $franchisee->id)
            ->whereNull('deleted_at')
            ->update($payload);

        return $franchisee;
    }

    public function findDetail(int $franchiseeId): ?array
    {
        $record = $this->baseListQuery()
            ->where('franchisees.id', $franchiseeId)
            ->first();

        if ($record === null) {
            return null;
        }

        $detail = (array) $record;
        $detail['latest_contract'] = $this->findLatestContract($franchiseeId);

        return $this->mapDetailRow($detail);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStatusLogs(int $franchiseeId, int $limit = 20): array
    {
        return DB::table('franchisee_status_logs')
            ->where('franchisee_id', $franchiseeId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'franchisee_id' => (int) $record->franchisee_id,
                'from_status' => (string) $record->from_status,
                'to_status' => (string) $record->to_status,
                'reason' => (string) $record->reason,
                'operator_id' => $record->operator_id !== null ? (int) $record->operator_id : null,
                'occurred_at' => $record->occurred_at,
                'created_at' => $record->created_at,
            ])
            ->all();
    }

    public function createStatusLog(FranchiseeStatusLog $log): FranchiseeStatusLog
    {
        $occurredAt = $log->occurredAt ?? now()->toDateTimeString();

        $id = (int) DB::table('franchisee_status_logs')->insertGetId([
            'franchisee_id' => $log->franchiseeId,
            'from_status' => $log->fromStatus->value,
            'to_status' => $log->toStatus->value,
            'reason' => $log->reason,
            'operator_id' => $log->operatorId,
            'occurred_at' => $occurredAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new FranchiseeStatusLog(
            id: $id,
            franchiseeId: $log->franchiseeId,
            fromStatus: $log->fromStatus,
            toStatus: $log->toStatus,
            reason: $log->reason,
            operatorId: $log->operatorId,
            occurredAt: $occurredAt,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStores(int $franchiseeId, int $limit = 200): array
    {
        return DB::table('stores')
            ->where('franchisee_id', $franchiseeId)
            ->whereNull('deleted_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get([
                'id',
                'franchisee_id',
                'code',
                'name',
                'status',
                'open_status',
                'primary_business_type',
                'contact_name',
                'contact_mobile',
                'published_at',
                'renewed_at',
                'expired_at',
                'created_at',
                'updated_at',
            ])
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'franchisee_id' => (int) $record->franchisee_id,
                'code' => $record->code !== null ? (string) $record->code : null,
                'name' => (string) $record->name,
                'status' => (string) $record->status,
                'open_status' => (string) $record->open_status,
                'primary_business_type' => (string) $record->primary_business_type,
                'contact_name' => $record->contact_name !== null ? (string) $record->contact_name : null,
                'contact_mobile' => $record->contact_mobile !== null ? (string) $record->contact_mobile : null,
                'published_at' => $record->published_at,
                'renewed_at' => $record->renewed_at,
                'expired_at' => $record->expired_at,
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function financeSummary(int $franchiseeId): array
    {
        $walletAggregate = DB::table('franchisee_wallets')
            ->where('franchisee_id', $franchiseeId)
            ->selectRaw('
                COUNT(*) as wallet_count,
                COALESCE(SUM(opening_balance), 0) as opening_balance,
                COALESCE(SUM(available_balance), 0) as available_balance,
                COALESCE(SUM(frozen_balance), 0) as frozen_balance,
                COALESCE(SUM(total_posted_amount), 0) as total_posted_amount,
                COALESCE(SUM(total_withdrawn_amount), 0) as total_withdrawn_amount
            ')
            ->first();

        $withdrawAggregate = DB::table('withdraw_requests')
            ->where('franchisee_id', $franchiseeId)
            ->selectRaw('
                COUNT(*) as withdraw_request_count,
                COALESCE(SUM(CASE WHEN status = "pending_review" THEN 1 ELSE 0 END), 0) as pending_review_count,
                COALESCE(SUM(CASE WHEN status = "pending_review" THEN amount ELSE 0 END), 0) as pending_review_amount,
                COALESCE(SUM(CASE WHEN status = "approved" THEN amount ELSE 0 END), 0) as approved_amount,
                COALESCE(SUM(CASE WHEN status = "paid" THEN net_amount ELSE 0 END), 0) as paid_amount
            ')
            ->first();

        return [
            'wallet_count' => (int) ($walletAggregate->wallet_count ?? 0),
            'opening_balance' => $this->decimal($walletAggregate->opening_balance ?? 0),
            'available_balance' => $this->decimal($walletAggregate->available_balance ?? 0),
            'frozen_balance' => $this->decimal($walletAggregate->frozen_balance ?? 0),
            'total_posted_amount' => $this->decimal($walletAggregate->total_posted_amount ?? 0),
            'total_withdrawn_amount' => $this->decimal($walletAggregate->total_withdrawn_amount ?? 0),
            'withdraw_request_count' => (int) ($withdrawAggregate->withdraw_request_count ?? 0),
            'pending_review_count' => (int) ($withdrawAggregate->pending_review_count ?? 0),
            'pending_review_amount' => $this->decimal($withdrawAggregate->pending_review_amount ?? 0),
            'approved_amount' => $this->decimal($withdrawAggregate->approved_amount ?? 0),
            'paid_amount' => $this->decimal($withdrawAggregate->paid_amount ?? 0),
        ];
    }

    public function existsByName(string $name, ?int $exceptId = null): bool
    {
        $query = DB::table('franchisees')
            ->where('name', $name)
            ->whereNull('deleted_at');

        if ($exceptId !== null) {
            $query->where('id', '<>', $exceptId);
        }

        return $query->exists();
    }

    private function baseListQuery(): Builder
    {
        $storeStats = DB::table('stores')
            ->selectRaw('franchisee_id, COUNT(*) as store_count')
            ->whereNull('deleted_at')
            ->groupBy('franchisee_id');

        $walletStats = DB::table('franchisee_wallets')
            ->selectRaw('franchisee_id, SUM(total_posted_amount) as cumulative_revenue, SUM(available_balance) as withdrawable_amount')
            ->groupBy('franchisee_id');

        return DB::table('franchisees')
            ->leftJoin('franchisees as parent', 'parent.id', '=', 'franchisees.parent_franchisee_id')
            ->leftJoinSub($storeStats, 'store_stats', function ($join): void {
                $join->on('store_stats.franchisee_id', '=', 'franchisees.id');
            })
            ->leftJoinSub($walletStats, 'wallet_stats', function ($join): void {
                $join->on('wallet_stats.franchisee_id', '=', 'franchisees.id');
            })
            ->whereNull('franchisees.deleted_at')
            ->select([
                'franchisees.id',
                'franchisees.legacy_com_id',
                'franchisees.name',
                'franchisees.status',
                'franchisees.parent_franchisee_id',
                'franchisees.contact_name',
                'franchisees.contact_mobile',
                'franchisees.settlement_subject_name',
                'franchisees.remarks',
                'franchisees.created_at',
                'franchisees.updated_at',
                'parent.name as parent_name',
                DB::raw('COALESCE(store_stats.store_count, 0) as store_count'),
                DB::raw('COALESCE(wallet_stats.cumulative_revenue, 0) as cumulative_revenue'),
                DB::raw('COALESCE(wallet_stats.withdrawable_amount, 0) as withdrawable_amount'),
            ]);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    private function mapListRow(array $record): array
    {
        return [
            'id' => (int) $record['id'],
            'legacy_com_id' => $record['legacy_com_id'] !== null ? (int) $record['legacy_com_id'] : null,
            'name' => (string) $record['name'],
            'status' => (string) $record['status'],
            'parent_franchisee_id' => $record['parent_franchisee_id'] !== null ? (int) $record['parent_franchisee_id'] : null,
            'parent_name' => $record['parent_name'],
            'contact_name' => $record['contact_name'],
            'contact_mobile' => $record['contact_mobile'],
            'settlement_subject_name' => $record['settlement_subject_name'],
            'store_count' => (int) $record['store_count'],
            'cumulative_revenue' => $this->decimal($record['cumulative_revenue']),
            'withdrawable_amount' => $this->decimal($record['withdrawable_amount']),
            'created_at' => $record['created_at'],
            'updated_at' => $record['updated_at'],
        ];
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    private function mapDetailRow(array $record): array
    {
        $detail = $this->mapListRow($record);
        $detail['remarks'] = $record['remarks'] ?? null;
        $detail['latest_contract'] = $record['latest_contract'] ?? null;

        return $detail;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function mapEntity(array $record): Franchisee
    {
        return new Franchisee(
            id: (int) $record['id'],
            name: (string) $record['name'],
            status: FranchiseeStatus::from((string) $record['status']),
            legacyComId: $record['legacy_com_id'] !== null ? (int) $record['legacy_com_id'] : null,
            parentFranchiseeId: $record['parent_franchisee_id'] !== null ? (int) $record['parent_franchisee_id'] : null,
            contactName: $record['contact_name'] ?? null,
            contactMobile: $record['contact_mobile'] ?? null,
            settlementSubjectName: $record['settlement_subject_name'] ?? null,
            remarks: $record['remarks'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLatestContract(int $franchiseeId): ?array
    {
        $record = DB::table('franchisee_contracts')
            ->where('franchisee_id', $franchiseeId)
            ->whereNull('deleted_at')
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->first();

        if ($record === null) {
            return null;
        }

        return [
            'id' => (int) $record->id,
            'contract_no' => (string) $record->contract_no,
            'status' => (string) $record->status,
            'signed_at' => $record->signed_at,
            'effective_at' => $record->effective_at,
            'expired_at' => $record->expired_at,
        ];
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
