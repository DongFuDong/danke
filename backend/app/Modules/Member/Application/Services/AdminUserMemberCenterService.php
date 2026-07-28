<?php

declare(strict_types=1);

namespace App\Modules\Member\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminUserMemberCenterService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listUsers(array $filters = []): array
    {
        if (! Schema::hasTable('users')) {
            return ['items' => [], 'meta' => $this->paginationMeta($filters, 0)];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('users')
            ->leftJoin('member_profiles', 'member_profiles.user_id', '=', 'users.id')
            ->leftJoin('member_levels', 'member_levels.id', '=', 'member_profiles.member_level_id')
            ->select([
                'users.id',
                'users.name',
                'users.mobile',
                'users.nickname',
                'users.real_name',
                'users.avatar_url',
                'users.status',
                'users.legacy_member_id',
                'member_profiles.paid_amount_total',
                'member_profiles.order_count_total',
                'member_profiles.available_points',
                'member_profiles.time_long_total',
                'member_profiles.status as member_status',
                'member_levels.name as member_level_name',
            ]);

        if ($this->filled($filters['keyword'] ?? null)) {
            $keyword = trim((string) $filters['keyword']);
            $query->where(function ($builder) use ($keyword): void {
                $builder
                    ->where('users.name', 'like', '%' . $keyword . '%')
                    ->orWhere('users.mobile', 'like', '%' . $keyword . '%')
                    ->orWhere('users.nickname', 'like', '%' . $keyword . '%')
                    ->orWhere('users.real_name', 'like', '%' . $keyword . '%');
            });
        }

        if ($this->filled($filters['status'] ?? null)) {
            $query->where('users.status', trim((string) $filters['status']));
        }

        if ($this->filled($filters['member_status'] ?? null)) {
            $query->where('member_profiles.status', trim((string) $filters['member_status']));
        }

        if ($this->filled($filters['store_id'] ?? null) && Schema::hasTable('member_store_profiles')) {
            $storeId = (int) $filters['store_id'];
            $query->whereExists(function ($subQuery) use ($storeId): void {
                $subQuery
                    ->selectRaw('1')
                    ->from('member_store_profiles')
                    ->whereColumn('member_store_profiles.user_id', 'users.id')
                    ->where('member_store_profiles.store_id', $storeId);
            });
        }

        $total = (clone $query)->count('users.id');

        return [
            'items' => $query
                ->orderByDesc('users.updated_at')
                ->orderByDesc('users.id')
                ->forPage($page, $pageSize)
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'mobile' => $this->stringOrNull($row->mobile ?? null),
                    'nickname' => $this->stringOrNull($row->nickname ?? null),
                    'real_name' => $this->stringOrNull($row->real_name ?? null),
                    'avatar_url' => $this->stringOrNull($row->avatar_url ?? null),
                    'status' => (string) $row->status,
                    'status_text' => $this->statusText((string) $row->status),
                    'legacy_member_id' => $row->legacy_member_id !== null ? (int) $row->legacy_member_id : null,
                    'member_level_name' => $this->stringOrNull($row->member_level_name ?? null),
                    'member_status' => $this->stringOrNull($row->member_status ?? null),
                    'paid_amount_total' => $this->decimal($row->paid_amount_total ?? '0.00'),
                    'order_count_total' => (int) ($row->order_count_total ?? 0),
                    'available_points' => (int) ($row->available_points ?? 0),
                    'time_long_total' => (int) ($row->time_long_total ?? 0),
                ])
                ->all(),
            'meta' => $this->paginationMeta($filters, $total),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function userDetail(int $userId): array
    {
        $user = DB::table('users')
            ->leftJoin('member_profiles', 'member_profiles.user_id', '=', 'users.id')
            ->leftJoin('member_levels', 'member_levels.id', '=', 'member_profiles.member_level_id')
            ->where('users.id', $userId)
            ->select([
                'users.*',
                'member_profiles.id as member_profile_id',
                'member_profiles.paid_amount_total',
                'member_profiles.order_count_total',
                'member_profiles.available_points',
                'member_profiles.time_long_total',
                'member_profiles.status as member_status',
                'member_profiles.meta as member_profile_meta',
                'member_levels.id as member_level_id',
                'member_levels.name as member_level_name',
            ])
            ->first();

        if ($user === null) {
            abort(404, 'User not found.');
        }

        return [
            'basic_info' => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'mobile' => $this->stringOrNull($user->mobile ?? null),
                'nickname' => $this->stringOrNull($user->nickname ?? null),
                'real_name' => $this->stringOrNull($user->real_name ?? null),
                'avatar_url' => $this->stringOrNull($user->avatar_url ?? null),
                'openid' => $this->stringOrNull($user->openid ?? null),
                'unionid' => $this->stringOrNull($user->unionid ?? null),
                'legacy_member_id' => $user->legacy_member_id !== null ? (int) $user->legacy_member_id : null,
                'legacy_store_id' => $user->legacy_store_id !== null ? (int) $user->legacy_store_id : null,
                'legacy_franchisee_id' => $user->legacy_franchisee_id !== null ? (int) $user->legacy_franchisee_id : null,
                'status' => (string) $user->status,
                'status_text' => $this->statusText((string) $user->status),
                'created_at' => $this->dateTime($user->created_at ?? null),
                'updated_at' => $this->dateTime($user->updated_at ?? null),
                'profile_meta' => $this->decodeJson($user->profile_meta ?? null),
            ],
            'member_profile' => [
                'member_profile_id' => $user->member_profile_id !== null ? (int) $user->member_profile_id : null,
                'member_level_id' => $user->member_level_id !== null ? (int) $user->member_level_id : null,
                'member_level_name' => $this->stringOrNull($user->member_level_name ?? null),
                'member_status' => $this->stringOrNull($user->member_status ?? null),
                'paid_amount_total' => $this->decimal($user->paid_amount_total ?? '0.00'),
                'order_count_total' => (int) ($user->order_count_total ?? 0),
                'available_points' => (int) ($user->available_points ?? 0),
                'time_long_total' => (int) ($user->time_long_total ?? 0),
                'meta' => $this->decodeJson($user->member_profile_meta ?? null),
            ],
            'wallet_summary' => $this->walletSummary($userId),
            'points_summary' => $this->pointsSummary($userId),
            'benefit_summary' => $this->benefitSummary($userId),
            'order_summary' => $this->orderSummary($userId),
            'recent_orders' => $this->recentOrders($userId),
            'wallet_transactions' => $this->walletTransactions($userId),
            'points_transactions' => $this->pointsTransactions($userId),
            'benefit_usage_logs' => $this->benefitUsageLogs($userId),
            'store_profiles' => $this->storeProfiles($userId),
            'access_restrictions' => $this->accessRestrictions($userId),
            'adjustment_entries' => $this->adjustmentEntries($userId),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateStoreProfile(int $userId, int $storeId, array $payload): array
    {
        $now = now();
        $record = DB::table('member_store_profiles')
            ->where('user_id', $userId)
            ->where('store_id', $storeId)
            ->first();

        $data = [
            'nick_name' => $this->nullableString($payload['nick_name'] ?? ($record->nick_name ?? null)),
            'admin_remark' => $this->nullableString($payload['admin_remark'] ?? ($record->admin_remark ?? null)),
            'last_service_note' => $this->nullableString($payload['last_service_note'] ?? ($record->last_service_note ?? null)),
            'meta' => $this->encodeJson($payload['meta'] ?? ($record->meta ?? null)),
            'updated_at' => $now,
        ];

        if ($record === null) {
            $data['user_id'] = $userId;
            $data['store_id'] = $storeId;
            $data['created_at'] = $now;
            DB::table('member_store_profiles')->insert($data);
        } else {
            DB::table('member_store_profiles')
                ->where('user_id', $userId)
                ->where('store_id', $storeId)
                ->update($data);
        }

        $profiles = $this->storeProfiles($userId);
        $matched = array_values(array_filter($profiles, fn (array $item): bool => (int) $item['store_id'] === $storeId));

        return $matched[0] ?? [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertAccessRestriction(int $userId, array $payload): array
    {
        $id = isset($payload['id']) ? (int) $payload['id'] : null;
        $data = [
            'user_id' => $userId,
            'store_id' => $this->nullablePositiveInt($payload['store_id'] ?? null),
            'restriction_type' => $this->nullableString($payload['restriction_type'] ?? null) ?? 'forbid_open_table',
            'status' => $this->nullableString($payload['status'] ?? null) ?? 'active',
            'reason' => $this->nullableString($payload['reason'] ?? null),
            'operator_id' => $this->nullablePositiveInt($payload['operator_id'] ?? null),
            'starts_at' => $this->nullableString($payload['starts_at'] ?? null),
            'ends_at' => $this->nullableString($payload['ends_at'] ?? null),
            'meta' => $this->encodeJson($payload['meta'] ?? null),
            'updated_at' => now(),
        ];

        if ($id !== null) {
            DB::table('member_access_restrictions')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = now();
            $id = (int) DB::table('member_access_restrictions')->insertGetId($data);
        }

        $records = $this->accessRestrictions($userId);
        return array_values(array_filter($records, fn (array $item): bool => (int) $item['id'] === $id))[0] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function walletSummary(int $userId): array
    {
        if (! Schema::hasTable('wallet_accounts')) {
            return [
                'account_count' => 0,
                'principal_balance' => '0.00',
                'gift_balance' => '0.00',
                'total_balance' => '0.00',
                'total_recharged_amount' => '0.00',
                'total_consumed_amount' => '0.00',
            ];
        }

        $row = DB::table('wallet_accounts')
            ->where('user_id', $userId)
            ->selectRaw('
                COUNT(*) as account_count,
                COALESCE(SUM(principal_balance), 0) as principal_balance,
                COALESCE(SUM(gift_balance), 0) as gift_balance,
                COALESCE(SUM(total_balance), 0) as total_balance,
                COALESCE(SUM(total_recharged_amount), 0) as total_recharged_amount,
                COALESCE(SUM(total_consumed_amount), 0) as total_consumed_amount
            ')
            ->first();

        return [
            'account_count' => (int) ($row->account_count ?? 0),
            'principal_balance' => $this->decimal($row->principal_balance ?? '0.00'),
            'gift_balance' => $this->decimal($row->gift_balance ?? '0.00'),
            'total_balance' => $this->decimal($row->total_balance ?? '0.00'),
            'total_recharged_amount' => $this->decimal($row->total_recharged_amount ?? '0.00'),
            'total_consumed_amount' => $this->decimal($row->total_consumed_amount ?? '0.00'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pointsSummary(int $userId): array
    {
        if (! Schema::hasTable('points_accounts')) {
            return [
                'account_count' => 0,
                'available_points' => 0,
                'frozen_points' => 0,
                'total_earned_points' => 0,
                'total_spent_points' => 0,
            ];
        }

        $row = DB::table('points_accounts')
            ->where('user_id', $userId)
            ->selectRaw('
                COUNT(*) as account_count,
                COALESCE(SUM(available_points), 0) as available_points,
                COALESCE(SUM(frozen_points), 0) as frozen_points,
                COALESCE(SUM(total_earned_points), 0) as total_earned_points,
                COALESCE(SUM(total_spent_points), 0) as total_spent_points
            ')
            ->first();

        return [
            'account_count' => (int) ($row->account_count ?? 0),
            'available_points' => (int) ($row->available_points ?? 0),
            'frozen_points' => (int) ($row->frozen_points ?? 0),
            'total_earned_points' => (int) ($row->total_earned_points ?? 0),
            'total_spent_points' => (int) ($row->total_spent_points ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function benefitSummary(int $userId): array
    {
        if (! Schema::hasTable('member_benefits')) {
            return [
                'benefit_count' => 0,
                'active_count' => 0,
                'coupon_count' => 0,
                'member_card_count' => 0,
            ];
        }

        $row = DB::table('member_benefits')
            ->where('user_id', $userId)
            ->selectRaw('
                COUNT(*) as benefit_count,
                SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN benefit_type = "coupon" THEN 1 ELSE 0 END) as coupon_count,
                SUM(CASE WHEN benefit_type = "member_card" THEN 1 ELSE 0 END) as member_card_count
            ')
            ->first();

        return [
            'benefit_count' => (int) ($row->benefit_count ?? 0),
            'active_count' => (int) ($row->active_count ?? 0),
            'coupon_count' => (int) ($row->coupon_count ?? 0),
            'member_card_count' => (int) ($row->member_card_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function orderSummary(int $userId): array
    {
        if (! Schema::hasTable('orders')) {
            return [
                'order_count' => 0,
                'completed_count' => 0,
                'cancelled_count' => 0,
                'paid_amount_total' => '0.00',
            ];
        }

        $query = DB::table('orders')
            ->leftJoin('order_amount_snapshots', function ($join): void {
                $join
                    ->on('order_amount_snapshots.order_no', '=', 'orders.order_no')
                    ->where('order_amount_snapshots.snapshot_type', '=', 'main_order');
            })
            ->where('orders.member_id', $userId);

        $row = $query
            ->selectRaw('
                COUNT(DISTINCT orders.id) as order_count,
                SUM(CASE WHEN orders.status = "completed" THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN orders.status = "cancelled" THEN 1 ELSE 0 END) as cancelled_count,
                COALESCE(SUM(order_amount_snapshots.paid_amount), 0) as paid_amount_total
            ')
            ->first();

        return [
            'order_count' => (int) ($row->order_count ?? 0),
            'completed_count' => (int) ($row->completed_count ?? 0),
            'cancelled_count' => (int) ($row->cancelled_count ?? 0),
            'paid_amount_total' => $this->decimal($row->paid_amount_total ?? '0.00'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentOrders(int $userId): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }

        return DB::table('orders')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('order_amount_snapshots', function ($join): void {
                $join
                    ->on('order_amount_snapshots.order_no', '=', 'orders.order_no')
                    ->where('order_amount_snapshots.snapshot_type', '=', 'main_order');
            })
            ->where('orders.member_id', $userId)
            ->orderByDesc('orders.id')
            ->limit(10)
            ->get([
                'orders.order_no',
                'orders.order_type',
                'orders.status',
                'orders.ordered_at',
                'orders.completed_at',
                'stores.name as store_name',
                'order_amount_snapshots.paid_amount',
            ])
            ->map(fn (object $row): array => [
                'order_no' => (string) $row->order_no,
                'order_type' => (string) $row->order_type,
                'status' => (string) $row->status,
                'store_name' => $this->stringOrNull($row->store_name ?? null),
                'paid_amount' => $this->decimal($row->paid_amount ?? '0.00'),
                'ordered_at' => $this->dateTime($row->ordered_at ?? null),
                'completed_at' => $this->dateTime($row->completed_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function walletTransactions(int $userId): array
    {
        if (! Schema::hasTable('wallet_transactions')) {
            return [];
        }

        return DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->orderByDesc('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'transaction_no' => (string) $row->transaction_no,
                'transaction_type' => (string) $row->transaction_type,
                'direction' => (string) $row->direction,
                'total_amount' => $this->decimal($row->total_amount ?? '0.00'),
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'source_module' => (string) $row->source_module,
                'source_type' => (string) $row->source_type,
                'order_no' => $this->stringOrNull($row->order_no ?? null),
                'remark' => $this->stringOrNull($row->remark ?? null),
                'occurred_at' => $this->dateTime($row->occurred_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pointsTransactions(int $userId): array
    {
        if (! Schema::hasTable('points_transactions')) {
            return [];
        }

        return DB::table('points_transactions')
            ->where('user_id', $userId)
            ->orderByDesc('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'transaction_no' => (string) $row->transaction_no,
                'transaction_type' => (string) $row->transaction_type,
                'direction' => (string) $row->direction,
                'points' => (int) $row->points,
                'before_points' => (int) $row->before_points,
                'after_points' => (int) $row->after_points,
                'remark' => (string) $row->remark,
                'occurred_at' => $this->dateTime($row->occurred_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function benefitUsageLogs(int $userId): array
    {
        if (! Schema::hasTable('benefit_usage_logs')) {
            return [];
        }

        return DB::table('benefit_usage_logs')
            ->leftJoin('member_benefits', 'member_benefits.id', '=', 'benefit_usage_logs.member_benefit_id')
            ->where('benefit_usage_logs.user_id', $userId)
            ->orderByDesc('benefit_usage_logs.occurred_at')
            ->limit(20)
            ->get([
                'benefit_usage_logs.usage_no',
                'benefit_usage_logs.action_type',
                'benefit_usage_logs.quantity',
                'benefit_usage_logs.before_balance',
                'benefit_usage_logs.after_balance',
                'benefit_usage_logs.source_module',
                'benefit_usage_logs.source_type',
                'benefit_usage_logs.source_no',
                'benefit_usage_logs.remark',
                'benefit_usage_logs.occurred_at',
                'member_benefits.name as benefit_name',
                'member_benefits.benefit_type',
            ])
            ->map(fn (object $row): array => [
                'usage_no' => (string) $row->usage_no,
                'benefit_name' => $this->stringOrNull($row->benefit_name ?? null),
                'benefit_type' => $this->stringOrNull($row->benefit_type ?? null),
                'action_type' => (string) $row->action_type,
                'quantity' => (int) $row->quantity,
                'before_balance' => (int) $row->before_balance,
                'after_balance' => (int) $row->after_balance,
                'source_module' => (string) $row->source_module,
                'source_type' => (string) $row->source_type,
                'source_no' => $this->stringOrNull($row->source_no ?? null),
                'remark' => $this->stringOrNull($row->remark ?? null),
                'occurred_at' => $this->dateTime($row->occurred_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function storeProfiles(int $userId): array
    {
        if (! Schema::hasTable('member_store_profiles')) {
            return [];
        }

        return DB::table('member_store_profiles')
            ->leftJoin('stores', 'stores.id', '=', 'member_store_profiles.store_id')
            ->where('member_store_profiles.user_id', $userId)
            ->orderByDesc('member_store_profiles.updated_at')
            ->get([
                'member_store_profiles.store_id',
                'member_store_profiles.nick_name',
                'member_store_profiles.admin_remark',
                'member_store_profiles.last_service_note',
                'member_store_profiles.meta',
                'member_store_profiles.updated_at',
                'stores.name as store_name',
            ])
            ->map(fn (object $row): array => [
                'store_id' => (int) $row->store_id,
                'store_name' => $this->stringOrNull($row->store_name ?? null),
                'nick_name' => $this->stringOrNull($row->nick_name ?? null),
                'admin_remark' => $this->stringOrNull($row->admin_remark ?? null),
                'last_service_note' => $this->stringOrNull($row->last_service_note ?? null),
                'meta' => $this->decodeJson($row->meta ?? null),
                'updated_at' => $this->dateTime($row->updated_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function accessRestrictions(int $userId): array
    {
        if (! Schema::hasTable('member_access_restrictions')) {
            return [];
        }

        return DB::table('member_access_restrictions')
            ->leftJoin('stores', 'stores.id', '=', 'member_access_restrictions.store_id')
            ->where('member_access_restrictions.user_id', $userId)
            ->orderByDesc('member_access_restrictions.updated_at')
            ->get([
                'member_access_restrictions.*',
                'stores.name as store_name',
            ])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $this->stringOrNull($row->store_name ?? null),
                'restriction_type' => (string) $row->restriction_type,
                'status' => (string) $row->status,
                'reason' => $this->stringOrNull($row->reason ?? null),
                'operator_id' => $row->operator_id !== null ? (int) $row->operator_id : null,
                'starts_at' => $this->dateTime($row->starts_at ?? null),
                'ends_at' => $this->dateTime($row->ends_at ?? null),
                'meta' => $this->decodeJson($row->meta ?? null),
                'updated_at' => $this->dateTime($row->updated_at ?? null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function adjustmentEntries(int $userId): array
    {
        $items = [];

        if (Schema::hasTable('wallet_transactions')) {
            $walletAdjustments = DB::table('wallet_transactions')
                ->where('user_id', $userId)
                ->where('source_type', 'wallet_adjustment')
                ->orderByDesc('occurred_at')
                ->limit(10)
                ->get()
                ->map(fn (object $row): array => [
                    'domain' => 'wallet',
                    'entry_no' => (string) $row->transaction_no,
                    'status' => 'approved',
                    'amount' => $this->decimal($row->total_amount ?? '0.00'),
                    'operator_type' => (string) $row->operator_type,
                    'operator_id' => $row->operator_id !== null ? (int) $row->operator_id : null,
                    'remark' => $this->stringOrNull($row->remark ?? null),
                    'occurred_at' => $this->dateTime($row->occurred_at ?? null),
                ])
                ->all();

            $items = array_merge($items, $walletAdjustments);
        }

        if (Schema::hasTable('points_transactions')) {
            $pointsAdjustments = DB::table('points_transactions')
                ->where('user_id', $userId)
                ->where('source_type', 'points_adjustment')
                ->orderByDesc('occurred_at')
                ->limit(10)
                ->get()
                ->map(fn (object $row): array => [
                    'domain' => 'points',
                    'entry_no' => (string) $row->transaction_no,
                    'status' => 'approved',
                    'amount' => (string) $row->points,
                    'operator_type' => (string) $row->operator_type,
                    'operator_id' => $row->operator_id !== null ? (int) $row->operator_id : null,
                    'remark' => (string) $row->remark,
                    'occurred_at' => $this->dateTime($row->occurred_at ?? null),
                ])
                ->all();

            $items = array_merge($items, $pointsAdjustments);
        }

        usort(
            $items,
            static fn (array $left, array $right): int => strcmp((string) ($right['occurred_at'] ?? ''), (string) ($left['occurred_at'] ?? ''))
        );

        return array_slice($items, 0, 20);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function paginationMeta(array $filters, int $total): array
    {
        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        return [
            'page' => $page,
            'page_size' => $pageSize,
            'total' => $total,
            'page_count' => $pageSize > 0 ? (int) ceil($total / $pageSize) : 0,
        ];
    }

    private function positiveInt(mixed $value, int $fallback, int $max = 1000): int
    {
        $number = is_numeric($value) ? (int) $value : $fallback;
        if ($number < 1) {
            return $fallback;
        }

        return min($number, $max);
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) ? trim($value) !== '' : $value !== null && $value !== '';
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);
        return $string === '' ? null : $string;
    }

    private function nullableString(mixed $value): ?string
    {
        return $this->stringOrNull($value);
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;
        return $number > 0 ? $number : null;
    }

    private function dateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function statusText(string $status): string
    {
        return match ($status) {
            'active' => '正常',
            'disabled' => '已停用',
            'frozen' => '已冻结',
            default => $status,
        };
    }
}
