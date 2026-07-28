<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminFinanceCenterService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        $storeIds = $this->resolveStoreIds($filters);
        $franchiseeIds = $this->resolveFranchiseeIds($filters);

        return [
            'amount_glossary' => $this->amountGlossary(),
            'summary_cards' => [
                'store_actual_received_amount' => $this->sumOrderSnapshots('paid_amount', $storeIds),
                'store_channel_paid_amount' => $this->sumOrderSnapshots('channel_paid_amount', $storeIds),
                'franchisee_available_balance' => $this->sumFranchiseeWallets('available_balance', $franchiseeIds),
                'franchisee_frozen_balance' => $this->sumFranchiseeWallets('frozen_balance', $franchiseeIds),
                'pending_withdraw_amount' => $this->sumWithdrawRequestsByStatus(['pending_review', 'approved', 'paying'], $franchiseeIds),
                'settlement_posted_amount' => $this->sumSettlementEntries('franchisee_amount', $franchiseeIds, 'posted'),
                'third_party_coupon_writeoff_amount' => $this->sumOrderSnapshots('benefit_writeoff_amount', $storeIds),
                'reconciliation_difference_count' => $this->countReconciliationDifferences(),
            ],
            'store_finance_rankings' => $this->storeFinanceRankings($storeIds),
            'franchisee_finance_rankings' => $this->franchiseeFinanceRankings($franchiseeIds),
            'reconciliation_summary' => $this->reconciliationSummary(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function withdrawals(array $filters = []): array
    {
        if (! Schema::hasTable('withdraw_requests')) {
            return ['items' => [], 'meta' => $this->paginationMeta($filters, 0)];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('withdraw_requests')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'withdraw_requests.franchisee_id')
            ->leftJoin('withdraw_payout_records', 'withdraw_payout_records.id', '=', 'withdraw_requests.current_payout_record_id')
            ->select([
                'withdraw_requests.*',
                'franchisees.name as franchisee_name',
                'withdraw_payout_records.payout_no',
                'withdraw_payout_records.status as payout_status',
                'withdraw_payout_records.channel_type',
                'withdraw_payout_records.external_trade_no',
                'withdraw_payout_records.paid_amount',
                'withdraw_payout_records.channel_resp_code',
                'withdraw_payout_records.channel_resp_desc',
                'withdraw_payout_records.processed_at as payout_processed_at',
            ]);

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('withdraw_requests.franchisee_id', (int) $filters['franchisee_id']);
        }

        if ($this->filled($filters['status'] ?? null)) {
            $query->where('withdraw_requests.status', trim((string) $filters['status']));
        }

        if ($this->filled($filters['request_no'] ?? null)) {
            $query->where('withdraw_requests.request_no', trim((string) $filters['request_no']));
        }

        if ($this->filled($filters['wallet_type'] ?? null)) {
            $query->where('withdraw_requests.wallet_type', trim((string) $filters['wallet_type']));
        }

        $total = (clone $query)->count('withdraw_requests.id');

        return [
            'items' => $query
                ->orderByDesc('withdraw_requests.id')
                ->forPage($page, $pageSize)
                ->get()
                ->map(fn (object $row): array => [
                    'request_no' => (string) $row->request_no,
                    'franchisee_id' => (int) $row->franchisee_id,
                    'franchisee_name' => $this->stringOrNull($row->franchisee_name ?? null),
                    'wallet_type' => (string) $row->wallet_type,
                    'amount' => $this->decimal($row->amount ?? '0.00'),
                    'fee_amount' => $this->decimal($row->fee_amount ?? '0.00'),
                    'net_amount' => $this->decimal($row->net_amount ?? '0.00'),
                    'status' => (string) $row->status,
                    'status_text' => $this->withdrawStatusText((string) $row->status),
                    'channel_account_id' => $this->stringOrNull($row->channel_account_id ?? null),
                    'payout_no' => $this->stringOrNull($row->payout_no ?? null),
                    'payout_status' => $this->stringOrNull($row->payout_status ?? null),
                    'channel_type' => $this->stringOrNull($row->channel_type ?? null),
                    'external_trade_no' => $this->stringOrNull($row->external_trade_no ?? null),
                    'paid_amount' => $this->decimal($row->paid_amount ?? '0.00'),
                    'channel_resp_code' => $this->stringOrNull($row->channel_resp_code ?? null),
                    'channel_resp_desc' => $this->stringOrNull($row->channel_resp_desc ?? null),
                    'requested_at' => $this->dateTime($row->requested_at ?? null),
                    'approved_at' => $this->dateTime($row->approved_at ?? null),
                    'rejected_at' => $this->dateTime($row->rejected_at ?? null),
                    'processed_at' => $this->dateTime($row->payout_processed_at ?? $row->processed_at ?? null),
                    'remark' => $this->stringOrNull($row->remark ?? null),
                    'available_actions' => $this->withdrawAvailableActions((string) $row->status),
                ])
                ->all(),
            'meta' => $this->paginationMeta($filters, $total),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function settlementEntries(array $filters = []): array
    {
        if (! Schema::hasTable('settlement_entries')) {
            return ['items' => [], 'meta' => $this->paginationMeta($filters, 0)];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('settlement_entries')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'settlement_entries.franchisee_id')
            ->leftJoin('stores', 'stores.id', '=', 'settlement_entries.store_id')
            ->select([
                'settlement_entries.*',
                'franchisees.name as franchisee_name',
                'stores.name as store_name',
            ]);

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('settlement_entries.franchisee_id', (int) $filters['franchisee_id']);
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('settlement_entries.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['status'] ?? null)) {
            $query->where('settlement_entries.status', trim((string) $filters['status']));
        }

        if ($this->filled($filters['entry_type'] ?? null)) {
            $query->where('settlement_entries.entry_type', trim((string) $filters['entry_type']));
        }

        if ($this->filled($filters['order_no'] ?? null)) {
            $query->where('settlement_entries.order_no', trim((string) $filters['order_no']));
        }

        $total = (clone $query)->count('settlement_entries.id');

        return [
            'items' => $query
                ->orderByDesc('settlement_entries.id')
                ->forPage($page, $pageSize)
                ->get()
                ->map(fn (object $row): array => [
                    'entry_no' => (string) $row->entry_no,
                    'entry_type' => (string) $row->entry_type,
                    'status' => (string) $row->status,
                    'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $this->stringOrNull($row->franchisee_name ?? null),
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $this->stringOrNull($row->store_name ?? null),
                    'order_no' => $this->stringOrNull($row->order_no ?? null),
                    'gross_amount' => $this->decimal($row->gross_amount ?? '0.00'),
                    'platform_amount' => $this->decimal($row->platform_amount ?? '0.00'),
                    'franchisee_amount' => $this->decimal($row->franchisee_amount ?? '0.00'),
                    'agent_amount' => $this->decimal($row->agent_amount ?? '0.00'),
                    'rule_code' => $this->stringOrNull($row->rule_code ?? null),
                    'rule_version_no' => $row->rule_version_no !== null ? (int) $row->rule_version_no : null,
                    'source_module' => $this->stringOrNull($row->source_module ?? null),
                    'source_type' => $this->stringOrNull($row->source_type ?? null),
                    'source_id' => $this->stringOrNull($row->source_id ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                ])
                ->all(),
            'meta' => $this->paginationMeta($filters, $total),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function reconciliation(array $filters = []): array
    {
        return [
            'channel_balances' => $this->channelBalanceDiffs($filters),
            'difference_items' => $this->reconciliationDifferenceItems($filters),
            'third_party_coupon_summary' => $this->thirdPartyCouponSummary($filters),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function storeFinanceRankings(array $storeIds): array
    {
        if (! Schema::hasTable('stores')) {
            return [];
        }

        $query = DB::table('stores')
            ->leftJoin('orders', 'orders.store_id', '=', 'stores.id')
            ->leftJoin('order_amount_snapshots', function ($join): void {
                $join
                    ->on('order_amount_snapshots.order_no', '=', 'orders.order_no')
                    ->where('order_amount_snapshots.snapshot_type', '=', 'main_order');
            })
            ->selectRaw('
                stores.id,
                stores.name,
                stores.franchisee_id,
                COALESCE(SUM(order_amount_snapshots.channel_paid_amount), 0) as payment_amount,
                COALESCE(SUM(order_amount_snapshots.paid_amount), 0) as actual_received_amount,
                COALESCE(SUM(order_amount_snapshots.coupon_amount), 0) as coupon_amount,
                COALESCE(SUM(order_amount_snapshots.benefit_writeoff_amount), 0) as benefit_writeoff_amount,
                COUNT(DISTINCT orders.id) as order_count
            ')
            ->groupBy('stores.id', 'stores.name', 'stores.franchisee_id')
            ->orderByDesc(DB::raw('actual_received_amount'));

        if ($storeIds !== []) {
            $query->whereIn('stores.id', $storeIds);
        }

        return $query->limit(20)->get()->map(fn (object $row): array => [
            'store_id' => (int) $row->id,
            'store_name' => (string) $row->name,
            'franchisee_id' => (int) $row->franchisee_id,
            'payment_amount' => $this->decimal($row->payment_amount ?? '0.00'),
            'actual_received_amount' => $this->decimal($row->actual_received_amount ?? '0.00'),
            'coupon_amount' => $this->decimal($row->coupon_amount ?? '0.00'),
            'benefit_writeoff_amount' => $this->decimal($row->benefit_writeoff_amount ?? '0.00'),
            'order_count' => (int) $row->order_count,
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function franchiseeFinanceRankings(array $franchiseeIds): array
    {
        if (! Schema::hasTable('franchisees')) {
            return [];
        }

        $query = DB::table('franchisees')
            ->leftJoin('franchisee_wallets', function ($join): void {
                $join
                    ->on('franchisee_wallets.franchisee_id', '=', 'franchisees.id')
                    ->where('franchisee_wallets.wallet_type', '=', 'settlement');
            })
            ->leftJoin('withdraw_requests', 'withdraw_requests.franchisee_id', '=', 'franchisees.id')
            ->selectRaw('
                franchisees.id,
                franchisees.name,
                COALESCE(MAX(franchisee_wallets.available_balance), 0) as available_balance,
                COALESCE(MAX(franchisee_wallets.frozen_balance), 0) as frozen_balance,
                COALESCE(MAX(franchisee_wallets.total_posted_amount), 0) as total_posted_amount,
                COALESCE(MAX(franchisee_wallets.total_withdrawn_amount), 0) as total_withdrawn_amount,
                COUNT(DISTINCT withdraw_requests.id) as withdraw_request_count
            ')
            ->groupBy('franchisees.id', 'franchisees.name')
            ->orderByDesc(DB::raw('available_balance'));

        if ($franchiseeIds !== []) {
            $query->whereIn('franchisees.id', $franchiseeIds);
        }

        return $query->limit(20)->get()->map(fn (object $row): array => [
            'franchisee_id' => (int) $row->id,
            'franchisee_name' => (string) $row->name,
            'available_balance' => $this->decimal($row->available_balance ?? '0.00'),
            'frozen_balance' => $this->decimal($row->frozen_balance ?? '0.00'),
            'total_posted_amount' => $this->decimal($row->total_posted_amount ?? '0.00'),
            'total_withdrawn_amount' => $this->decimal($row->total_withdrawn_amount ?? '0.00'),
            'withdraw_request_count' => (int) $row->withdraw_request_count,
        ])->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function channelBalanceDiffs(array $filters): array
    {
        if (! Schema::hasTable('franchisee_wallets')) {
            return [];
        }

        return DB::table('franchisee_wallets')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'franchisee_wallets.franchisee_id')
            ->when(
                $this->filled($filters['franchisee_id'] ?? null),
                fn ($query) => $query->where('franchisee_wallets.franchisee_id', (int) $filters['franchisee_id'])
            )
            ->orderByDesc('franchisee_wallets.available_balance')
            ->limit(20)
            ->get([
                'franchisee_wallets.franchisee_id',
                'franchisee_wallets.wallet_type',
                'franchisee_wallets.available_balance',
                'franchisee_wallets.frozen_balance',
                'franchisees.name as franchisee_name',
            ])
            ->map(fn (object $row): array => [
                'franchisee_id' => (int) $row->franchisee_id,
                'franchisee_name' => $this->stringOrNull($row->franchisee_name ?? null),
                'wallet_type' => (string) $row->wallet_type,
                'system_available_balance' => $this->decimal($row->available_balance ?? '0.00'),
                'system_frozen_balance' => $this->decimal($row->frozen_balance ?? '0.00'),
                'channel_available_balance' => null,
                'difference_amount' => null,
                'message' => '当前仅展示系统账本余额；渠道余额还需要接入汇付同步结果后才能形成对比。',
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function reconciliationDifferenceItems(array $filters): array
    {
        if (! Schema::hasTable('reconciliation_differences')) {
            return [];
        }

        return DB::table('reconciliation_differences')
            ->when(
                $this->filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', trim((string) $filters['status']))
            )
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'difference_no' => (string) $row->difference_no,
                'run_no' => (string) $row->run_no,
                'run_type' => (string) $row->run_type,
                'business_key' => (string) $row->business_key,
                'difference_type' => (string) $row->difference_type,
                'status' => (string) $row->status,
                'created_at' => $this->dateTime($row->created_at ?? null),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function thirdPartyCouponSummary(array $filters): array
    {
        $storeIds = $this->resolveStoreIds($filters);

        if (! Schema::hasTable('third_party_coupon_logs')) {
            return [
                'writeoff_count' => 0,
                'successful_writeoff_count' => 0,
                'writeoff_amount' => $this->sumOrderSnapshots('benefit_writeoff_amount', $storeIds),
                'note' => '第三方券流水表当前不承载金额字段，金额口径先来自订单金额快照的 benefit_writeoff_amount。',
            ];
        }

        $query = DB::table('third_party_coupon_logs')
            ->when($storeIds !== [], fn ($builder) => $builder->whereIn('store_id', $storeIds));

        $summary = $query
            ->selectRaw('COUNT(*) as writeoff_count, SUM(CASE WHEN successful = 1 THEN 1 ELSE 0 END) as successful_writeoff_count')
            ->first();

        return [
            'writeoff_count' => (int) ($summary->writeoff_count ?? 0),
            'successful_writeoff_count' => (int) ($summary->successful_writeoff_count ?? 0),
            'writeoff_amount' => $this->sumOrderSnapshots('benefit_writeoff_amount', $storeIds),
            'note' => '第三方券金额展示口径来自订单金额快照的 benefit_writeoff_amount，不并入渠道实付金额。',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reconciliationSummary(): array
    {
        return [
            'difference_count' => $this->countReconciliationDifferences(),
            'payment_difference_count' => $this->countReconciliationDifferences('payment'),
            'refund_difference_count' => $this->countReconciliationDifferences('refund'),
            'withdraw_difference_count' => $this->countReconciliationDifferences('withdraw'),
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function amountGlossary(): array
    {
        return [
            [
                'code' => 'payment_amount',
                'label' => '支付金额',
                'definition' => '订单金额快照 channel_paid_amount，仅统计真实渠道支付现金金额，不含第三方券核销金额。',
            ],
            [
                'code' => 'actual_received_amount',
                'label' => '实收金额',
                'definition' => '订单金额快照 paid_amount，表示订单最终确认入账金额。',
            ],
            [
                'code' => 'revenue_sharing_amount',
                'label' => '分润金额',
                'definition' => '结算分录 settlement_entries 在冻结规则后的 franchisee_amount / agent_amount / platform_amount。',
            ],
            [
                'code' => 'withdrawable_amount',
                'label' => '可提现金额',
                'definition' => '加盟商结算钱包 franchisee_wallets.available_balance，可提现但尚未冻结的余额。',
            ],
            [
                'code' => 'third_party_coupon_writeoff_amount',
                'label' => '第三方券核销金额',
                'definition' => '订单金额快照 benefit_writeoff_amount，只做核销金额展示，不并入支付金额。',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int>
     */
    private function resolveStoreIds(array $filters): array
    {
        if ($this->filled($filters['store_id'] ?? null)) {
            return [(int) $filters['store_id']];
        }

        if ($this->filled($filters['franchisee_id'] ?? null) && Schema::hasTable('stores')) {
            return DB::table('stores')
                ->where('franchisee_id', (int) $filters['franchisee_id'])
                ->pluck('id')
                ->map(static fn ($item): int => (int) $item)
                ->all();
        }

        return [];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int>
     */
    private function resolveFranchiseeIds(array $filters): array
    {
        if ($this->filled($filters['franchisee_id'] ?? null)) {
            return [(int) $filters['franchisee_id']];
        }

        if ($this->filled($filters['store_id'] ?? null) && Schema::hasTable('stores')) {
            $franchiseeId = DB::table('stores')->where('id', (int) $filters['store_id'])->value('franchisee_id');

            return $franchiseeId !== null ? [(int) $franchiseeId] : [];
        }

        return [];
    }

    /**
     * @param array<int> $storeIds
     */
    private function sumOrderSnapshots(string $column, array $storeIds = []): string
    {
        if (! Schema::hasTable('order_amount_snapshots')) {
            return '0.00';
        }

        $query = DB::table('order_amount_snapshots')
            ->leftJoin('orders', 'orders.order_no', '=', 'order_amount_snapshots.order_no')
            ->where('order_amount_snapshots.snapshot_type', 'main_order');

        if ($storeIds !== []) {
            $query->whereIn('orders.store_id', $storeIds);
        }

        return $this->decimal($query->sum("order_amount_snapshots.{$column}") ?: 0);
    }

    /**
     * @param array<int> $franchiseeIds
     */
    private function sumFranchiseeWallets(string $column, array $franchiseeIds = []): string
    {
        if (! Schema::hasTable('franchisee_wallets')) {
            return '0.00';
        }

        $query = DB::table('franchisee_wallets')->where('wallet_type', 'settlement');
        if ($franchiseeIds !== []) {
            $query->whereIn('franchisee_id', $franchiseeIds);
        }

        return $this->decimal($query->sum($column) ?: 0);
    }

    /**
     * @param array<int> $franchiseeIds
     * @param array<int, string> $statuses
     */
    private function sumWithdrawRequestsByStatus(array $statuses, array $franchiseeIds = []): string
    {
        if (! Schema::hasTable('withdraw_requests')) {
            return '0.00';
        }

        $query = DB::table('withdraw_requests')->whereIn('status', $statuses);
        if ($franchiseeIds !== []) {
            $query->whereIn('franchisee_id', $franchiseeIds);
        }

        return $this->decimal($query->sum('amount') ?: 0);
    }

    /**
     * @param array<int> $franchiseeIds
     */
    private function sumSettlementEntries(string $column, array $franchiseeIds = [], ?string $status = null): string
    {
        if (! Schema::hasTable('settlement_entries')) {
            return '0.00';
        }

        $query = DB::table('settlement_entries');
        if ($franchiseeIds !== []) {
            $query->whereIn('franchisee_id', $franchiseeIds);
        }
        if ($status !== null) {
            $query->where('status', $status);
        }

        return $this->decimal($query->sum($column) ?: 0);
    }

    private function countReconciliationDifferences(?string $runType = null): int
    {
        if (! Schema::hasTable('reconciliation_differences')) {
            return 0;
        }

        $query = DB::table('reconciliation_differences');
        if ($runType !== null) {
            $query->where('run_type', $runType);
        }

        return $query->count();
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

    private function dateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function withdrawStatusText(string $status): string
    {
        return [
            'pending_review' => '待审核',
            'approved' => '已审核',
            'rejected' => '已驳回',
            'paying' => '打款中',
            'paid' => '已打款',
            'payout_failed' => '打款失败',
            'cancelled' => '已取消',
        ][$status] ?? $status;
    }

    /**
     * @return list<string>
     */
    private function withdrawAvailableActions(string $status): array
    {
        return match ($status) {
            'pending_review' => ['approve', 'reject'],
            'payout_failed' => ['retry_payout', 'reject'],
            default => [],
        };
    }
}
