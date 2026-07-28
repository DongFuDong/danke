<?php

declare(strict_types=1);

namespace App\Modules\Order\Application\Services;

use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminOrderListService
{
    public function __construct(
        private readonly ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->listOrders($filters);
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($filters['page_size'] ?? 20)));
        $sortBy = $this->resolveSortBy($filters['sort_by'] ?? null);
        $sortOrder = $this->resolveSortOrder($filters['sort_order'] ?? null);

        $items = collect()
            ->merge($this->fetchMainOrders($filters))
            ->merge($this->fetchBenefitOrders($filters))
            ->merge($this->fetchRechargeOrders($filters));

        $items = $this->sortItems($items, $sortBy, $sortOrder)->values();

        $total = $items->count();
        $pagedItems = $items
            ->slice(($page - 1) * $pageSize, $pageSize)
            ->values()
            ->all();

        return [
            'items' => $pagedItems,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function createExportJob(array $filters = []): array
    {
        $jobId = (string) Str::ulid();

        return [
            'job_id' => $jobId,
            'job_no' => 'ORDER-EXPORT-' . now()->format('YmdHis'),
            'status' => 'queued',
            'filters_snapshot' => $this->normalizeExportPayload($filters),
            'columns' => [
                'order_no',
                'member_id',
                'user_display_name',
                'franchisee_name',
                'store_name',
                'room_name',
                'order_status',
                'payment_status',
                'order_amount',
                'paid_amount',
                'channel',
                'created_at',
                'use_start_at',
                'use_end_at',
            ],
            'queued_at' => now()->format('Y-m-d H:i:s'),
            'message' => 'Order export job skeleton queued.',
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function fetchMainOrders(array $filters): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        $itemSummary = DB::table('order_items')
            ->selectRaw('order_no, MIN(start_at) as use_start_at, MAX(end_at) as use_end_at, MAX(resource_name) as room_name')
            ->groupBy('order_no');

        $latestPaymentIds = DB::table('payment_transactions')
            ->selectRaw('order_no, MAX(id) as latest_id')
            ->whereNotNull('order_no')
            ->groupBy('order_no');

        $latestPayments = DB::table('payment_transactions as payment_transactions')
            ->joinSub($latestPaymentIds, 'latest_payment_ids', function ($join): void {
                $join->on('latest_payment_ids.latest_id', '=', 'payment_transactions.id');
            })
            ->select([
                'payment_transactions.id as payment_transaction_id',
                'payment_transactions.order_no',
                'payment_transactions.status as payment_transaction_status',
                'payment_transactions.channel_code',
                'payment_transactions.confirmed_amount',
                'payment_transactions.requested_amount',
                'payment_transactions.payer_id',
                'payment_transactions.paid_at',
            ]);

        $query = DB::table('orders')
            ->leftJoin('stores', function ($join): void {
                $join->on('stores.id', '=', 'orders.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->leftJoin('franchisees', function ($join): void {
                $join->on('franchisees.id', '=', 'stores.franchisee_id')
                    ->whereNull('franchisees.deleted_at');
            })
            ->leftJoinSub($itemSummary, 'item_summary', function ($join): void {
                $join->on('item_summary.order_no', '=', 'orders.order_no');
            })
            ->leftJoinSub($latestPayments, 'latest_payment', function ($join): void {
                $join->on('latest_payment.order_no', '=', 'orders.order_no');
            })
            ->select([
                'orders.id',
                'orders.order_no',
                'orders.order_type',
                'orders.member_id',
                'orders.room_id',
                'orders.store_id',
                'orders.status as order_status',
                'orders.final_amount as order_amount',
                'orders.source_channel',
                'orders.meta',
                DB::raw('COALESCE(orders.ordered_at, orders.created_at) as created_at'),
                'stores.franchisee_id',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
                'item_summary.room_name',
                'item_summary.use_start_at',
                'item_summary.use_end_at',
                'latest_payment.payment_transaction_status',
                'latest_payment.channel_code',
                'latest_payment.confirmed_amount',
                'latest_payment.requested_amount',
                'latest_payment.payer_id',
                DB::raw("'main_order' as aggregate_source"),
            ]);

        $this->applyMainOrderFilters($query, $filters);

        return $query
            ->get()
            ->map(fn (object $row): array => $this->mapMainOrderRow($row));
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function fetchBenefitOrders(array $filters): Collection
    {
        if (! Schema::hasTable('benefit_orders') || ! $this->shouldIncludeBenefitOrders($filters)) {
            return collect();
        }

        $latestPaymentIds = DB::table('payment_transactions')
            ->selectRaw('payment_order_no, MAX(id) as latest_id')
            ->whereNotNull('payment_order_no')
            ->groupBy('payment_order_no');

        $latestPayments = DB::table('payment_transactions as payment_transactions')
            ->joinSub($latestPaymentIds, 'latest_payment_ids', function ($join): void {
                $join->on('latest_payment_ids.latest_id', '=', 'payment_transactions.id');
            })
            ->select([
                'payment_transactions.id as payment_transaction_id',
                'payment_transactions.payment_order_no',
                'payment_transactions.status as payment_transaction_status',
                'payment_transactions.channel_code',
                'payment_transactions.confirmed_amount',
                'payment_transactions.requested_amount',
                'payment_transactions.payer_id',
                'payment_transactions.paid_at',
            ]);

        $query = DB::table('benefit_orders')
            ->leftJoin('stores', function ($join): void {
                $join->on('stores.id', '=', 'benefit_orders.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->leftJoin('franchisees', function ($join): void {
                $join->on('franchisees.id', '=', 'stores.franchisee_id')
                    ->whereNull('franchisees.deleted_at');
            })
            ->leftJoin('benefit_templates', 'benefit_templates.id', '=', 'benefit_orders.template_id')
            ->leftJoinSub($latestPayments, 'latest_payment', function ($join): void {
                $join->on('latest_payment.payment_order_no', '=', 'benefit_orders.payment_order_no');
            })
            ->select([
                'benefit_orders.id',
                'benefit_orders.benefit_order_no as order_no',
                'benefit_orders.user_id as member_id',
                'benefit_orders.store_id',
                'benefit_orders.status as order_status',
                'benefit_orders.benefit_type',
                'benefit_orders.source_type',
                'benefit_orders.source_channel',
                'benefit_orders.third_channel_type',
                'benefit_orders.third_voucher_code',
                'benefit_orders.payment_order_no',
                'benefit_orders.payment_transaction_no',
                'benefit_orders.metadata as meta',
                DB::raw('COALESCE(benefit_orders.paid_at, benefit_orders.created_at) as created_at'),
                'stores.franchisee_id',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
                'benefit_templates.name as template_name',
                'latest_payment.payment_transaction_status',
                'latest_payment.channel_code',
                'latest_payment.confirmed_amount',
                'latest_payment.requested_amount',
                'latest_payment.payer_id',
                DB::raw("'benefit_order' as aggregate_source"),
            ]);

        $this->applyBenefitOrderFilters($query, $filters);

        return $query
            ->get()
            ->map(fn (object $row): array => $this->mapBenefitOrderRow($row));
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function fetchRechargeOrders(array $filters): Collection
    {
        if (! Schema::hasTable('recharge_orders') || ! $this->shouldIncludeRechargeOrders($filters)) {
            return collect();
        }

        $latestPaymentIds = DB::table('payment_transactions')
            ->selectRaw('payment_order_no, MAX(id) as latest_id')
            ->whereNotNull('payment_order_no')
            ->groupBy('payment_order_no');

        $latestPayments = DB::table('payment_transactions as payment_transactions')
            ->joinSub($latestPaymentIds, 'latest_payment_ids', function ($join): void {
                $join->on('latest_payment_ids.latest_id', '=', 'payment_transactions.id');
            })
            ->select([
                'payment_transactions.id as payment_transaction_id',
                'payment_transactions.payment_order_no',
                'payment_transactions.status as payment_transaction_status',
                'payment_transactions.channel_code',
                'payment_transactions.confirmed_amount',
                'payment_transactions.requested_amount',
                'payment_transactions.payer_id',
                'payment_transactions.paid_at',
            ]);

        $query = DB::table('recharge_orders')
            ->leftJoin('stores', function ($join): void {
                $join->on('stores.id', '=', 'recharge_orders.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->leftJoin('franchisees', function ($join): void {
                $join->on('franchisees.id', '=', 'stores.franchisee_id')
                    ->whereNull('franchisees.deleted_at');
            })
            ->leftJoinSub($latestPayments, 'latest_payment', function ($join): void {
                $join->on('latest_payment.payment_order_no', '=', 'recharge_orders.payment_order_no');
            })
            ->select([
                'recharge_orders.id',
                'recharge_orders.recharge_order_no as order_no',
                'recharge_orders.user_id as member_id',
                'recharge_orders.store_id',
                'recharge_orders.status as order_status',
                'recharge_orders.pay_amount',
                'recharge_orders.gift_amount',
                'recharge_orders.credited_total_amount',
                'recharge_orders.payable_amount as order_amount',
                'recharge_orders.payment_order_no',
                'recharge_orders.payment_transaction_no',
                DB::raw("'recharge' as source_channel"),
                DB::raw('NULL as meta'),
                DB::raw('COALESCE(recharge_orders.paid_at, recharge_orders.created_at) as created_at'),
                'stores.franchisee_id',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
                'latest_payment.payment_transaction_status',
                'latest_payment.channel_code',
                'latest_payment.confirmed_amount',
                'latest_payment.requested_amount',
                'latest_payment.payer_id',
                DB::raw("'recharge_order' as aggregate_source"),
            ]);

        $this->applyRechargeOrderFilters($query, $filters);

        return $query
            ->get()
            ->map(fn (object $row): array => $this->mapRechargeOrderRow($row));
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     * @param array<string, mixed> $filters
     */
    private function applyMainOrderFilters($query, array $filters): void
    {
        $orderNo = trim((string) ($filters['order_no'] ?? ''));
        if ($orderNo !== '') {
            $query->where('orders.order_no', 'like', '%' . $orderNo . '%');
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('orders.order_no', 'like', '%' . $keyword . '%')
                    ->orWhere('stores.name', 'like', '%' . $keyword . '%')
                    ->orWhere('franchisees.name', 'like', '%' . $keyword . '%')
                    ->orWhere('item_summary.room_name', 'like', '%' . $keyword . '%')
                    ->orWhere('orders.meta', 'like', '%' . $keyword . '%');
            });
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }

        $orderStatus = trim((string) ($filters['order_status'] ?? ''));
        if ($orderStatus !== '') {
            $query->where('orders.status', $orderStatus);
        }

        $orderType = trim((string) ($filters['order_type'] ?? ''));
        if ($orderType !== '') {
            $query->where('orders.order_type', $orderType);
        }

        if ($this->filled($filters['room_id'] ?? null)) {
            $query->where('orders.room_id', (int) $filters['room_id']);
        }

        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($paymentStatus !== '') {
            $this->applyPaymentStatusFilter($query, 'latest_payment.payment_transaction_status', 'latest_payment.payment_transaction_id', $paymentStatus);
        }

        $paymentMethod = trim((string) ($filters['payment_method'] ?? ''));
        if ($paymentMethod !== '') {
            $query->where(function ($builder) use ($paymentMethod): void {
                $builder->where('latest_payment.channel_code', $paymentMethod)
                    ->orWhere('orders.source_channel', $paymentMethod);
            });
        }

        $exceptionStatus = trim((string) ($filters['exception_status'] ?? ''));
        if ($exceptionStatus !== '') {
            $this->applyMainOrderExceptionStatusFilter($query, $exceptionStatus);
        }

        $timeField = $this->resolveTimeField($filters['time_field'] ?? null, 'main');
        $dateFrom = $this->normalizeBoundaryDate($filters['date_from'] ?? null, false);
        $dateTo = $this->normalizeBoundaryDate($filters['date_to'] ?? null, true);

        if ($dateFrom !== null) {
            $query->whereRaw($timeField . ' >= ?', [$dateFrom]);
        }

        if ($dateTo !== null) {
            $query->whereRaw($timeField . ' <= ?', [$dateTo]);
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     * @param array<string, mixed> $filters
     */
    private function applyBenefitOrderFilters($query, array $filters): void
    {
        $orderNo = trim((string) ($filters['order_no'] ?? ''));
        if ($orderNo !== '') {
            $query->where('benefit_orders.benefit_order_no', 'like', '%' . $orderNo . '%');
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('benefit_orders.benefit_order_no', 'like', '%' . $keyword . '%')
                    ->orWhere('stores.name', 'like', '%' . $keyword . '%')
                    ->orWhere('franchisees.name', 'like', '%' . $keyword . '%')
                    ->orWhere('benefit_templates.name', 'like', '%' . $keyword . '%')
                    ->orWhere('benefit_orders.third_voucher_code', 'like', '%' . $keyword . '%')
                    ->orWhere('benefit_orders.metadata', 'like', '%' . $keyword . '%');
            });
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('benefit_orders.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }

        $orderStatus = trim((string) ($filters['order_status'] ?? ''));
        if ($orderStatus !== '') {
            $query->where('benefit_orders.status', $orderStatus);
        }

        $orderType = trim((string) ($filters['order_type'] ?? ''));
        if ($orderType === 'benefit_order') {
            $query->where(function ($builder): void {
                $builder->whereNull('benefit_orders.third_channel_type')
                    ->where('benefit_orders.benefit_type', '!=', 'third_party_coupon');
            });
        } elseif ($orderType === 'third_party_coupon_order') {
            $query->where(function ($builder): void {
                $builder->whereNotNull('benefit_orders.third_channel_type')
                    ->orWhere('benefit_orders.benefit_type', 'third_party_coupon');
            });
        }

        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($paymentStatus !== '') {
            $this->applyPaymentStatusFilter($query, 'latest_payment.payment_transaction_status', 'latest_payment.payment_transaction_id', $paymentStatus);
        }

        $paymentMethod = trim((string) ($filters['payment_method'] ?? ''));
        if ($paymentMethod !== '') {
            $query->where(function ($builder) use ($paymentMethod): void {
                $builder->where('latest_payment.channel_code', $paymentMethod)
                    ->orWhere('benefit_orders.source_channel', $paymentMethod);
            });
        }

        $timeField = $this->resolveTimeField($filters['time_field'] ?? null, 'benefit');
        $dateFrom = $this->normalizeBoundaryDate($filters['date_from'] ?? null, false);
        $dateTo = $this->normalizeBoundaryDate($filters['date_to'] ?? null, true);

        if ($dateFrom !== null) {
            $query->whereRaw($timeField . ' >= ?', [$dateFrom]);
        }

        if ($dateTo !== null) {
            $query->whereRaw($timeField . ' <= ?', [$dateTo]);
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     * @param array<string, mixed> $filters
     */
    private function applyRechargeOrderFilters($query, array $filters): void
    {
        $orderNo = trim((string) ($filters['order_no'] ?? ''));
        if ($orderNo !== '') {
            $query->where('recharge_orders.recharge_order_no', 'like', '%' . $orderNo . '%');
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('recharge_orders.recharge_order_no', 'like', '%' . $keyword . '%')
                    ->orWhere('stores.name', 'like', '%' . $keyword . '%')
                    ->orWhere('franchisees.name', 'like', '%' . $keyword . '%');
            });
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('recharge_orders.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }

        $orderStatus = trim((string) ($filters['order_status'] ?? ''));
        if ($orderStatus !== '') {
            $query->where('recharge_orders.status', $orderStatus);
        }

        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($paymentStatus !== '') {
            $this->applyPaymentStatusFilter($query, 'latest_payment.payment_transaction_status', 'latest_payment.payment_transaction_id', $paymentStatus);
        }

        $paymentMethod = trim((string) ($filters['payment_method'] ?? ''));
        if ($paymentMethod !== '') {
            $query->where(function ($builder) use ($paymentMethod): void {
                $builder->where('latest_payment.channel_code', $paymentMethod);
            });
        }

        $timeField = $this->resolveTimeField($filters['time_field'] ?? null, 'recharge');
        $dateFrom = $this->normalizeBoundaryDate($filters['date_from'] ?? null, false);
        $dateTo = $this->normalizeBoundaryDate($filters['date_to'] ?? null, true);

        if ($dateFrom !== null) {
            $query->whereRaw($timeField . ' >= ?', [$dateFrom]);
        }

        if ($dateTo !== null) {
            $query->whereRaw($timeField . ' <= ?', [$dateTo]);
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyPaymentStatusFilter($query, string $statusColumn, string $idColumn, string $paymentStatus): void
    {
        match ($paymentStatus) {
            'paid' => $query->where($statusColumn, 'SUCCEEDED'),
            'pending' => $query->where($statusColumn, 'PENDING'),
            'failed' => $query->where($statusColumn, 'FAILED'),
            'unpaid' => $query->whereNull($idColumn),
            default => null,
        };
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyMainOrderExceptionStatusFilter($query, string $exceptionStatus): void
    {
        $markedExists = function ($subQuery): void {
            $subQuery->selectRaw('1')
                ->from('order_operation_logs')
                ->whereColumn('order_operation_logs.order_no', 'orders.order_no')
                ->where('order_operation_logs.operation_type', 'mark_exception_admin');
        };
        $billingExists = function ($subQuery): void {
            $subQuery->selectRaw('1')
                ->from('billing_anomaly_records')
                ->whereColumn('billing_anomaly_records.order_no', 'orders.order_no');
        };
        $deviceExists = function ($subQuery): void {
            $subQuery->selectRaw('1')
                ->from('device_commands')
                ->whereColumn('device_commands.order_no', 'orders.order_no')
                ->whereIn('device_commands.status', ['FAILED', 'TIMEOUT', 'ABNORMAL']);
        };
        $refundExists = function ($subQuery): void {
            $subQuery->selectRaw('1')
                ->from('refund_transactions')
                ->whereColumn('refund_transactions.order_no', 'orders.order_no')
                ->whereIn('refund_transactions.status', ['FAILED', 'ABNORMAL', 'CANCELLED']);
        };

        if ($exceptionStatus === 'normal') {
            if (Schema::hasTable('order_operation_logs')) {
                $query->whereNotExists($markedExists);
            }
            if (Schema::hasTable('billing_anomaly_records')) {
                $query->whereNotExists($billingExists);
            }
            if (Schema::hasTable('device_commands')) {
                $query->whereNotExists($deviceExists);
            }
            if (Schema::hasTable('refund_transactions')) {
                $query->whereNotExists($refundExists);
            }

            return;
        }

        if (! Schema::hasTable('order_operation_logs')
            && ! Schema::hasTable('billing_anomaly_records')
            && ! Schema::hasTable('device_commands')
            && ! Schema::hasTable('refund_transactions')) {
            return;
        }

        $query->where(function ($builder) use ($exceptionStatus, $markedExists, $billingExists, $deviceExists, $refundExists): void {
            if (in_array($exceptionStatus, ['marked', 'any'], true) && Schema::hasTable('order_operation_logs')) {
                $builder->orWhereExists($markedExists);
            }

            if (in_array($exceptionStatus, ['billing', 'any'], true) && Schema::hasTable('billing_anomaly_records')) {
                $builder->orWhereExists($billingExists);
            }

            if (in_array($exceptionStatus, ['device', 'any'], true) && Schema::hasTable('device_commands')) {
                $builder->orWhereExists($deviceExists);
            }

            if (in_array($exceptionStatus, ['refund', 'any'], true) && Schema::hasTable('refund_transactions')) {
                $builder->orWhereExists($refundExists);
            }
        });
    }

    private function resolveTimeField(mixed $timeField, string $source): string
    {
        if ($source === 'main') {
            return $timeField === 'use_start_at'
                ? 'item_summary.use_start_at'
                : 'COALESCE(orders.ordered_at, orders.created_at)';
        }

        return match ($source) {
            'benefit' => 'COALESCE(benefit_orders.paid_at, benefit_orders.created_at)',
            'recharge' => 'COALESCE(recharge_orders.paid_at, recharge_orders.created_at)',
            default => 'created_at',
        };
    }

    private function resolveSortBy(mixed $sortBy): string
    {
        return match ($sortBy) {
            'use_start_at' => 'use_start_at',
            'order_amount' => 'order_amount',
            'paid_amount' => 'paid_amount',
            default => 'created_at',
        };
    }

    private function resolveSortOrder(mixed $sortOrder): string
    {
        return strtolower((string) $sortOrder) === 'asc' ? 'asc' : 'desc';
    }

    private function normalizeBoundaryDate(mixed $value, bool $endOfDay): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $raw = trim($value);

        try {
            if (strlen($raw) <= 10) {
                $date = Carbon::createFromFormat('Y-m-d', $raw);

                return ($endOfDay ? $date->endOfDay() : $date->startOfDay())->format('Y-m-d H:i:s');
            }

            return Carbon::parse($raw)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param Collection<int, array<string, mixed>> $items
     * @return Collection<int, array<string, mixed>>
     */
    private function sortItems(Collection $items, string $sortBy, string $sortOrder): Collection
    {
        return $items->sort(function (array $left, array $right) use ($sortBy, $sortOrder): int {
            $leftValue = $left[$sortBy] ?? null;
            $rightValue = $right[$sortBy] ?? null;

            $comparison = $this->compareValues($leftValue, $rightValue);
            if ($comparison === 0) {
                $comparison = $this->compareValues($left['created_at'] ?? null, $right['created_at'] ?? null);
            }
            if ($comparison === 0) {
                $comparison = strcmp((string) ($left['order_no'] ?? ''), (string) ($right['order_no'] ?? ''));
            }

            return $sortOrder === 'asc' ? $comparison : -$comparison;
        });
    }

    private function compareValues(mixed $left, mixed $right): int
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left <=> (float) $right;
        }

        $leftString = $left === null ? '' : (string) $left;
        $rightString = $right === null ? '' : (string) $right;

        return strcmp($leftString, $rightString);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapMainOrderRow(object $row): array
    {
        $paymentStatus = $this->mapPaymentStatus($row->payment_transaction_status ?? null);
        $channel = $this->mapChannel($row->channel_code ?? null, $row->source_channel ?? null);
        $exceptionStatus = $this->resolveMainOrderExceptionStatus((string) $row->order_no);

        return [
            'order_no' => (string) $row->order_no,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'user_display_name' => $this->resolveUserDisplayName($row->meta ?? null, $row->payer_id ?? null, $row->member_id ?? null),
            'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
            'franchisee_name' => $row->franchisee_name !== null ? (string) $row->franchisee_name : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
            'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
            'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
            'order_type' => isset($row->order_type) ? (string) $row->order_type : null,
            'order_status' => (string) $row->order_status,
            'order_status_text' => $this->mapMainOrderStatusText((string) $row->order_status),
            'payment_status' => $paymentStatus,
            'payment_status_text' => $this->mapPaymentStatusText($paymentStatus),
            'payment_method' => $channel,
            'order_amount' => $this->decimal($row->order_amount ?? 0),
            'paid_amount' => $this->decimal($row->confirmed_amount ?? 0),
            'channel' => $channel,
            'channel_text' => $this->mapChannelText($channel),
            'exception_status' => $exceptionStatus,
            'exception_status_text' => $this->mapExceptionStatusText($exceptionStatus),
            'created_at' => $row->created_at !== null ? (string) $row->created_at : null,
            'use_start_at' => $row->use_start_at !== null ? (string) $row->use_start_at : null,
            'use_end_at' => $row->use_end_at !== null ? (string) $row->use_end_at : null,
            'aggregate_source' => 'main_order',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapBenefitOrderRow(object $row): array
    {
        $paymentStatus = $this->mapPaymentStatus($row->payment_transaction_status ?? null);
        $channel = $this->mapChannel($row->channel_code ?? null, $row->source_channel ?? null);
        $orderType = $this->resolveBenefitOrderType($row);
        $amount = $row->confirmed_amount ?? $row->requested_amount ?? $this->benefitMetaAmount($row->meta ?? null);

        return [
            'order_no' => (string) $row->order_no,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'user_display_name' => $this->resolveUserDisplayName($row->meta ?? null, $row->payer_id ?? null, $row->member_id ?? null),
            'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
            'franchisee_name' => $row->franchisee_name !== null ? (string) $row->franchisee_name : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
            'room_id' => null,
            'room_name' => $row->template_name !== null ? (string) $row->template_name : null,
            'order_type' => $orderType,
            'order_status' => (string) $row->order_status,
            'order_status_text' => $this->mapBenefitOrderStatusText((string) $row->order_status),
            'payment_status' => $paymentStatus,
            'payment_status_text' => $this->mapPaymentStatusText($paymentStatus),
            'payment_method' => $channel,
            'order_amount' => $this->decimal($amount ?? 0),
            'paid_amount' => $this->decimal($row->confirmed_amount ?? 0),
            'channel' => $channel,
            'channel_text' => $this->mapChannelText($channel),
            'exception_status' => 'normal',
            'exception_status_text' => $this->mapExceptionStatusText('normal'),
            'created_at' => $row->created_at !== null ? (string) $row->created_at : null,
            'use_start_at' => null,
            'use_end_at' => null,
            'aggregate_source' => 'benefit_order',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRechargeOrderRow(object $row): array
    {
        $paymentStatus = $this->mapPaymentStatus($row->payment_transaction_status ?? null);
        $channel = $this->mapChannel($row->channel_code ?? null, 'recharge');

        return [
            'order_no' => (string) $row->order_no,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'user_display_name' => $this->resolveUserDisplayName($row->meta ?? null, $row->payer_id ?? null, $row->member_id ?? null),
            'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
            'franchisee_name' => $row->franchisee_name !== null ? (string) $row->franchisee_name : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
            'room_id' => null,
            'room_name' => '充值',
            'order_type' => 'recharge_order',
            'order_status' => (string) $row->order_status,
            'order_status_text' => $this->mapRechargeOrderStatusText((string) $row->order_status),
            'payment_status' => $paymentStatus,
            'payment_status_text' => $this->mapPaymentStatusText($paymentStatus),
            'payment_method' => $channel,
            'order_amount' => $this->decimal($row->order_amount ?? 0),
            'paid_amount' => $this->decimal($row->confirmed_amount ?? 0),
            'channel' => $channel,
            'channel_text' => $this->mapChannelText($channel),
            'exception_status' => 'normal',
            'exception_status_text' => $this->mapExceptionStatusText('normal'),
            'created_at' => $row->created_at !== null ? (string) $row->created_at : null,
            'use_start_at' => null,
            'use_end_at' => null,
            'aggregate_source' => 'recharge_order',
        ];
    }

    private function mapPaymentStatus(mixed $status): string
    {
        return match ((string) $status) {
            'SUCCEEDED' => 'paid',
            'PENDING' => 'pending',
            'FAILED' => 'failed',
            default => 'unpaid',
        };
    }

    private function mapPaymentStatusText(string $status): string
    {
        return match ($status) {
            'paid' => '已支付',
            'pending' => '处理中',
            'failed' => '支付失败',
            default => '未支付',
        };
    }

    private function mapMainOrderStatusText(string $status): string
    {
        return match ($status) {
            'PENDING_PAYMENT' => '待支付',
            'PAID' => '已支付',
            'WAIT_USE' => '待使用',
            'IN_PROGRESS' => '进行中',
            'FINISH_CONFIRMED' => '待完结确认',
            'COMPLETED' => '已完成',
            'CANCELLED' => '已取消',
            'REFUNDED' => '已退款',
            default => Str::of(strtolower($status))->replace('_', ' ')->title()->value(),
        };
    }

    private function mapBenefitOrderStatusText(string $status): string
    {
        return match ($status) {
            'draft' => '草稿',
            'pending' => '待处理',
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'completed' => '已完成',
            'cancelled' => '已取消',
            'failed' => '失败',
            default => $status,
        };
    }

    private function mapRechargeOrderStatusText(string $status): string
    {
        return match ($status) {
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'cancelled' => '已取消',
            'closed' => '已关闭',
            'refunded' => '已退款',
            'failed' => '失败',
            default => $status,
        };
    }

    private function mapChannel(mixed $channelCode, mixed $fallback): string
    {
        $channel = trim((string) ($channelCode ?? $fallback ?? ''));

        return $channel !== '' ? $channel : 'unknown';
    }

    private function mapChannelText(string $channel): string
    {
        return match ($channel) {
            'wechat' => '微信支付',
            'fuyou' => '富友支付',
            'huifu' => '汇付支付',
            'balance' => '余额支付',
            'cash' => '现金支付',
            'third_party' => '第三方渠道',
            'cashier' => '收银台',
            'app' => '用户端',
            'recharge' => '充值订单',
            'unknown' => '未知',
            default => Str::of($channel)->replace('_', ' ')->title()->value(),
        };
    }

    private function resolveUserDisplayName(mixed $meta, mixed $payerId, mixed $memberId): string
    {
        $decoded = $this->decodeMeta($meta);

        foreach (['user_display_name', 'member_name', 'nickname', 'nick_name'] as $key) {
            if (isset($decoded[$key]) && is_string($decoded[$key]) && trim($decoded[$key]) !== '') {
                return trim($decoded[$key]);
            }
        }

        if (is_string($payerId) && trim($payerId) !== '') {
            return trim($payerId);
        }

        if ($memberId !== null && $memberId !== '') {
            return 'Member #' . (string) $memberId;
        }

        return 'Guest';
    }

    private function resolveBenefitOrderType(object $row): string
    {
        if (($row->third_channel_type ?? null) !== null || (string) ($row->benefit_type ?? '') === 'third_party_coupon') {
            return 'third_party_coupon_order';
        }

        return 'benefit_order';
    }

    private function benefitMetaAmount(mixed $meta): string
    {
        $decoded = $this->decodeMeta($meta);

        foreach (['payable_amount', 'paid_amount', 'amount', 'order_amount', 'final_amount'] as $key) {
            if (isset($decoded[$key]) && is_numeric($decoded[$key])) {
                return number_format((float) $decoded[$key], 2, '.', '');
            }
        }

        return '0.00';
    }

    private function resolveMainOrderExceptionStatus(string $orderNo): string
    {
        if (Schema::hasTable('order_operation_logs')) {
            $marked = DB::table('order_operation_logs')
                ->where('order_no', $orderNo)
                ->where('operation_type', 'mark_exception_admin')
                ->exists();

            if ($marked) {
                return 'marked';
            }
        }

        if (Schema::hasTable('billing_anomaly_records')) {
            $hasBillingAnomaly = DB::table('billing_anomaly_records')
                ->where('order_no', $orderNo)
                ->exists();

            if ($hasBillingAnomaly) {
                return 'billing';
            }
        }

        if (Schema::hasTable('device_commands')) {
            $hasDeviceException = DB::table('device_commands')
                ->where('order_no', $orderNo)
                ->whereIn('status', ['FAILED', 'TIMEOUT', 'ABNORMAL'])
                ->exists();

            if ($hasDeviceException) {
                return 'device';
            }
        }

        if (Schema::hasTable('refund_transactions')) {
            $hasRefundException = DB::table('refund_transactions')
                ->where('order_no', $orderNo)
                ->whereIn('status', ['FAILED', 'ABNORMAL', 'CANCELLED'])
                ->exists();

            if ($hasRefundException) {
                return 'refund';
            }
        }

        return 'normal';
    }

    private function mapExceptionStatusText(string $status): string
    {
        return match ($status) {
            'marked' => '人工标记',
            'billing' => '计费异常',
            'device' => '设备异常',
            'refund' => '退款异常',
            default => '正常',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeMeta(mixed $meta): array
    {
        if (! is_string($meta) || $meta === '') {
            return [];
        }

        try {
            $decoded = json_decode($meta, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function filled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    private function shouldIncludeBenefitOrders(array $filters): bool
    {
        $orderType = trim((string) ($filters['order_type'] ?? ''));
        if ($orderType !== '' && ! in_array($orderType, ['benefit_order', 'third_party_coupon_order'], true)) {
            return false;
        }

        if ($this->filled($filters['room_id'] ?? null)) {
            return false;
        }

        return ! ($filters['time_field'] ?? null) || (string) $filters['time_field'] !== 'use_start_at';
    }

    private function shouldIncludeRechargeOrders(array $filters): bool
    {
        $orderType = trim((string) ($filters['order_type'] ?? ''));
        if ($orderType !== '' && $orderType !== 'recharge_order') {
            return false;
        }

        if ($this->filled($filters['room_id'] ?? null)) {
            return false;
        }

        return ! ($filters['time_field'] ?? null) || (string) $filters['time_field'] !== 'use_start_at';
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeExportPayload(array $filters): array
    {
        return [
            'order_no' => $filters['order_no'] ?? null,
            'keyword' => $filters['keyword'] ?? null,
            'store_id' => $filters['store_id'] ?? null,
            'franchisee_id' => $filters['franchisee_id'] ?? null,
            'room_id' => $filters['room_id'] ?? null,
            'order_type' => $filters['order_type'] ?? null,
            'order_status' => $filters['order_status'] ?? null,
            'payment_status' => $filters['payment_status'] ?? null,
            'payment_method' => $filters['payment_method'] ?? null,
            'exception_status' => $filters['exception_status'] ?? null,
            'time_field' => $filters['time_field'] ?? 'created_at',
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'sort_by' => $filters['sort_by'] ?? 'created_at',
            'sort_order' => $filters['sort_order'] ?? 'desc',
            'page' => $filters['page'] ?? 1,
            'page_size' => $filters['page_size'] ?? 20,
        ];
    }

    private function shouldUseLegacyPreview(): bool
    {
        if (! $this->legacyPreview()->hasLegacyOrderData()) {
            return false;
        }

        foreach (['orders', 'stores'] as $table) {
            if (! Schema::hasTable($table)) {
                return true;
            }
        }

        $hasOrders = Schema::hasTable('orders') && DB::table('orders')->count() > 0;
        $hasBenefitOrders = Schema::hasTable('benefit_orders') && DB::table('benefit_orders')->count() > 0;
        $hasRechargeOrders = Schema::hasTable('recharge_orders') && DB::table('recharge_orders')->count() > 0;

        return ! $hasOrders && ! $hasBenefitOrders && ! $hasRechargeOrders;
    }

    private function legacyPreview(): LegacyAdminPreviewRepository
    {
        return $this->legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }
}
