<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPaymentTroubleshootingService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function transactions(array $filters): array
    {
        if (! Schema::hasTable('payment_transactions')) {
            return [
                'items' => [],
                'meta' => $this->paginationMeta($filters, 0),
                'filters' => $this->normalizeFilters($filters),
            ];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('payment_transactions')
            ->leftJoin('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->select([
                'payment_transactions.*',
                'orders.status as order_status',
                'orders.store_id',
                'orders.legacy_source_id',
                'orders.legacy_source_table',
                'stores.name as store_name',
                'franchisees.id as franchisee_id',
                'franchisees.name as franchisee_name',
            ]);

        $this->applyFinanceFilters($query, $filters, 'payment_transactions');

        $total = (clone $query)->count('payment_transactions.id');

        $items = $query
            ->orderByDesc('payment_transactions.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(function (object $row): array {
                $status = (string) $row->status;
                $orderStatus = $row->order_status !== null ? (string) $row->order_status : null;

                return [
                    'payment_transaction_no' => (string) $row->payment_transaction_no,
                    'payment_order_no' => (string) $row->payment_order_no,
                    'transaction_no' => $this->stringOrNull($row->transaction_no ?? null),
                    'out_trade_no' => $this->stringOrNull($row->out_trade_no ?? null),
                    'order_no' => $this->stringOrNull($row->order_no ?? null),
                    'legacy_order_no' => $this->legacyOrderNo($row),
                    'business_type' => $this->stringOrNull($row->business_type ?? null),
                    'business_no' => $this->stringOrNull($row->business_no ?? null),
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $this->stringOrNull($row->store_name ?? null),
                    'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $this->stringOrNull($row->franchisee_name ?? null),
                    'channel_code' => (string) $row->channel_code,
                    'channel_text' => $this->channelText((string) $row->channel_code),
                    'status' => $status,
                    'status_text' => $this->paymentStatusText($status),
                    'order_status' => $orderStatus,
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->summary_amount ?? '0.00'),
                    'currency' => $this->stringOrFallback($row->currency ?? null, 'CNY'),
                    'payer_id' => $this->stringOrNull($row->payer_id ?? null),
                    'pay_scene' => $this->stringOrNull($row->pay_scene ?? null),
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'reconciled_at' => $this->dateTime($row->reconciled_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'callback_log_count' => $this->callbackCount((string) $row->payment_transaction_no),
                    'diagnosis' => $this->diagnosePaymentTransaction($status, $orderStatus, $row->paid_at ?? null),
                ];
            })
            ->all();

        return [
            'items' => $items,
            'meta' => $this->paginationMeta($filters, $total),
            'filters' => $this->normalizeFilters($filters),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function refunds(array $filters): array
    {
        if (! Schema::hasTable('refund_orders')) {
            return [
                'items' => [],
                'meta' => $this->paginationMeta($filters, 0),
                'filters' => $this->normalizeFilters($filters),
            ];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('refund_orders')
            ->leftJoin('refund_transactions', 'refund_transactions.refund_no', '=', 'refund_orders.refund_no')
            ->leftJoin('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
            ->leftJoin('room_status_projections', 'room_status_projections.current_order_id', '=', 'orders.id')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->select([
                'refund_orders.*',
                'refund_transactions.refund_transaction_no',
                'refund_transactions.payment_order_no',
                'refund_transactions.payment_transaction_no',
                'refund_transactions.order_no',
                'refund_transactions.channel_code',
                'refund_transactions.channel_refund_no',
                'refund_transactions.status as refund_transaction_status',
                'refund_transactions.refunded_at',
                'orders.status as order_status',
                'orders.store_id',
                'orders.legacy_source_id',
                'orders.legacy_source_table',
                'stores.name as store_name',
                'franchisees.id as franchisee_id',
                'franchisees.name as franchisee_name',
                'room_status_projections.current_state as room_state',
                'room_status_projections.last_changed_at as room_state_changed_at',
            ]);

        $this->applyRefundFilters($query, $filters);

        $total = (clone $query)->distinct('refund_orders.id')->count('refund_orders.id');

        $items = $query
            ->orderByDesc('refund_orders.id')
            ->forPage($page, $pageSize)
            ->get()
            ->unique('refund_no')
            ->map(function (object $row): array {
                $refundStatus = (string) $row->status;
                $roomState = $this->stringOrNull($row->room_state ?? null);

                return [
                    'refund_no' => (string) $row->refund_no,
                    'refund_transaction_no' => $this->stringOrNull($row->refund_transaction_no ?? null),
                    'payment_order_no' => $this->stringOrNull($row->payment_order_no ?? null),
                    'payment_transaction_no' => $this->stringOrNull($row->payment_transaction_no ?? null),
                    'channel_refund_no' => $this->stringOrNull($row->channel_refund_no ?? null),
                    'business_order_no' => (string) $row->business_order_no,
                    'legacy_order_no' => $this->legacyOrderNo($row),
                    'business_type' => (string) $row->business_type,
                    'channel_type' => (string) $row->channel_type,
                    'channel_text' => $this->channelText((string) $row->channel_type),
                    'status' => $refundStatus,
                    'status_text' => $this->refundStatusText($refundStatus),
                    'refund_transaction_status' => $this->stringOrNull($row->refund_transaction_status ?? null),
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'approved_amount' => $this->decimal($row->approved_amount ?? '0.00'),
                    'succeeded_amount' => $this->decimal($row->succeeded_amount ?? '0.00'),
                    'currency' => $this->stringOrFallback($row->currency ?? null, 'CNY'),
                    'reason' => $this->stringOrNull($row->reason ?? null),
                    'rejection_reason' => $this->stringOrNull($row->rejection_reason ?? null),
                    'needs_manual_compensation' => (bool) ($row->needs_manual_compensation ?? false),
                    'order_no' => $this->stringOrNull($row->order_no ?? null),
                    'order_status' => $this->stringOrNull($row->order_status ?? null),
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $this->stringOrNull($row->store_name ?? null),
                    'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $this->stringOrNull($row->franchisee_name ?? null),
                    'room_state' => $roomState,
                    'room_state_changed_at' => $this->dateTime($row->room_state_changed_at ?? null),
                    'reviewed_at' => $this->dateTime($row->reviewed_at ?? null),
                    'executed_at' => $this->dateTime($row->executed_at ?? null),
                    'closed_at' => $this->dateTime($row->closed_at ?? null),
                    'refunded_at' => $this->dateTime($row->refunded_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'diagnosis' => $this->diagnoseRefund($refundStatus, $roomState, $row->order_status ?? null),
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => $this->paginationMeta($filters, $total),
            'filters' => $this->normalizeFilters($filters),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function callbackLogs(array $filters): array
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return [
                'items' => [],
                'meta' => $this->paginationMeta($filters, 0),
                'filters' => $this->normalizeFilters($filters),
            ];
        }

        $page = $this->positiveInt($filters['page'] ?? 1, 1);
        $pageSize = $this->positiveInt($filters['page_size'] ?? 20, 20, 100);

        $query = DB::table('payment_callback_logs');

        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where('payment_order_no', trim((string) $filters['payment_order_no']));
        }

        if ($this->filled($filters['payment_transaction_no'] ?? null)) {
            $query->where('payment_transaction_no', trim((string) $filters['payment_transaction_no']));
        }

        if ($this->filled($filters['order_no'] ?? null)) {
            $query->where('order_no', trim((string) $filters['order_no']));
        }

        if ($this->filled($filters['callback_status'] ?? null)) {
            $query->where('status', trim((string) $filters['callback_status']));
        }

        if ($this->filled($filters['callback_type'] ?? null)) {
            $query->where('callback_type', trim((string) $filters['callback_type']));
        }

        if ($this->filled($filters['channel_code'] ?? null)) {
            $query->where('channel_code', trim((string) $filters['channel_code']));
        }

        $duplicateIdentities = $this->duplicateCallbackIdentities();
        $duplicateIdempotency = $this->duplicateIdempotencyKeys();
        $total = (clone $query)->count();

        $items = $query
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(function (object $row) use ($duplicateIdentities, $duplicateIdempotency): array {
                $callbackIdentity = $this->stringOrNull($row->callback_identity ?? null);
                $idempotencyKey = $this->stringOrNull($row->idempotency_key ?? null);
                $status = (string) $row->status;
                $tags = [];

                if (in_array($status, ['FAILED', 'REJECTED'], true)) {
                    $tags[] = 'callback_failed';
                }

                if ($callbackIdentity !== null && (($duplicateIdentities[$callbackIdentity] ?? 0) > 1)) {
                    $tags[] = 'duplicate_callback';
                }

                if ($idempotencyKey !== null && (($duplicateIdempotency[$idempotencyKey] ?? 0) > 1)) {
                    $tags[] = 'idempotency_replayed';
                }

                return [
                    'callback_log_no' => (string) $row->callback_log_no,
                    'payment_transaction_no' => $this->stringOrNull($row->payment_transaction_no ?? null),
                    'payment_order_no' => $this->stringOrNull($row->payment_order_no ?? null),
                    'order_no' => $this->stringOrNull($row->order_no ?? null),
                    'business_type' => $this->stringOrNull($row->business_type ?? null),
                    'business_no' => $this->stringOrNull($row->business_no ?? null),
                    'channel_code' => (string) $row->channel_code,
                    'channel_text' => $this->channelText((string) $row->channel_code),
                    'callback_type' => $this->stringOrNull($row->callback_type ?? null),
                    'status' => $status,
                    'status_text' => $this->callbackStatusText($status),
                    'signature_verified' => (bool) ($row->signature_verified ?? false),
                    'callback_identity' => $callbackIdentity,
                    'idempotency_key' => $idempotencyKey,
                    'received_at' => $this->dateTime($row->received_at ?? null),
                    'processed_at' => $this->dateTime($row->processed_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'duplicate_callback_count' => $callbackIdentity !== null ? (int) ($duplicateIdentities[$callbackIdentity] ?? 0) : 0,
                    'duplicate_idempotency_count' => $idempotencyKey !== null ? (int) ($duplicateIdempotency[$idempotencyKey] ?? 0) : 0,
                    'meta' => $this->decodeJson($row->meta ?? null),
                    'payload' => $this->decodeJson($row->payload ?? null),
                    'diagnosis_tags' => $tags,
                ];
            })
            ->all();

        return [
            'items' => $items,
            'meta' => $this->paginationMeta($filters, $total),
            'filters' => $this->normalizeFilters($filters),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function diagnostics(array $filters): array
    {
        return [
            'payment_success_without_order_update' => $this->paymentSuccessWithoutOrderUpdate($filters),
            'refund_success_without_room_release' => $this->refundSuccessWithoutRoomRelease($filters),
            'duplicate_callbacks' => $this->duplicateCallbacks($filters),
            'idempotency_risks' => $this->idempotencyRisks($filters),
            'reconciliation_differences' => $this->reconciliationDifferences($filters),
            'replay_entrypoints' => [
                [
                    'type' => 'missing_local_fact',
                    'route' => '/api/admin/reconciliation/supplementary-replays',
                    'description' => '渠道成功但本地事实缺失时，走补偿重放入口。',
                ],
                [
                    'type' => 'missing_projection',
                    'route' => '/api/admin/reconciliation/supplementary-replays',
                    'description' => '支付成功但订单或投影未更新时，走投影重放入口。',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function refundDetail(string $refundNo, array $filters = []): array
    {
        if (! Schema::hasTable('refund_orders')) {
            return ['status' => 'not_found', 'refund_no' => $refundNo];
        }

        $refund = DB::table('refund_orders')->where('refund_no', $refundNo)->first();
        if ($refund === null) {
            return ['status' => 'not_found', 'refund_no' => $refundNo];
        }

        $items = Schema::hasTable('refund_items')
            ? DB::table('refund_items')->where('refund_no', $refundNo)->orderBy('id')->get()->map(fn (object $row): array => [
                'item_no' => (string) $row->item_no,
                'item_type' => (string) $row->item_type,
                'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                'approved_amount' => $this->decimal($row->approved_amount ?? '0.00'),
                'succeeded_amount' => $this->decimal($row->succeeded_amount ?? '0.00'),
                'quantity' => (int) $row->quantity,
                'metadata' => $this->decodeJson($row->metadata ?? null),
            ])->all()
            : [];

        $channelRecords = Schema::hasTable('refund_channel_records')
            ? DB::table('refund_channel_records')->where('refund_no', $refundNo)->orderByDesc('id')->get()->map(fn (object $row): array => [
                'channel_record_no' => (string) $row->channel_record_no,
                'channel_type' => (string) $row->channel_type,
                'status' => (string) $row->status,
                'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                'channel_refund_no' => $this->stringOrNull($row->channel_refund_no ?? null),
                'payment_refund_no' => $this->stringOrNull($row->payment_refund_no ?? null),
                'payment_order_no' => $this->stringOrNull($row->payment_order_no ?? null),
                'idempotency_key' => $this->stringOrNull($row->idempotency_key ?? null),
                'executed_at' => $this->dateTime($row->executed_at ?? null),
                'confirmed_at' => $this->dateTime($row->confirmed_at ?? null),
            ])->all()
            : [];

        return [
            'refund_no' => $refundNo,
            'detail' => [
                'refund_no' => (string) $refund->refund_no,
                'business_order_no' => (string) $refund->business_order_no,
                'business_type' => (string) $refund->business_type,
                'status' => (string) $refund->status,
                'channel_type' => (string) $refund->channel_type,
                'requested_amount' => $this->decimal($refund->requested_amount ?? '0.00'),
                'approved_amount' => $this->decimal($refund->approved_amount ?? '0.00'),
                'succeeded_amount' => $this->decimal($refund->succeeded_amount ?? '0.00'),
                'currency' => $this->stringOrFallback($refund->currency ?? null, 'CNY'),
                'reason' => $this->stringOrNull($refund->reason ?? null),
                'rejection_reason' => $this->stringOrNull($refund->rejection_reason ?? null),
                'needs_manual_compensation' => (bool) ($refund->needs_manual_compensation ?? false),
                'reviewed_at' => $this->dateTime($refund->reviewed_at ?? null),
                'executed_at' => $this->dateTime($refund->executed_at ?? null),
                'closed_at' => $this->dateTime($refund->closed_at ?? null),
                'created_at' => $this->dateTime($refund->created_at ?? null),
                'updated_at' => $this->dateTime($refund->updated_at ?? null),
                'metadata' => $this->decodeJson($refund->metadata ?? null),
                'items' => $items,
                'channel_records' => $channelRecords,
                'diagnostics' => $this->refunds(['refund_no' => $refundNo, 'page' => 1, 'page_size' => 1])['items'][0] ?? null,
                'replay_entrypoint' => [
                    'route' => '/api/admin/reconciliation/supplementary-replays',
                    'payload' => [
                        'replay_type' => 'missing_local_fact',
                        'refund_transaction_no' => $filters['refund_transaction_no'] ?? null,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function transactionDetail(string $paymentTransactionNo): array
    {
        $list = $this->transactions([
            'payment_transaction_no' => $paymentTransactionNo,
            'page' => 1,
            'page_size' => 1,
        ]);

        $detail = $list['items'][0] ?? null;
        if ($detail === null) {
            return ['status' => 'not_found', 'payment_transaction_no' => $paymentTransactionNo];
        }

        $callbacks = $this->callbackLogs([
            'payment_transaction_no' => $paymentTransactionNo,
            'page' => 1,
            'page_size' => 20,
        ]);

        return [
            'payment_transaction_no' => $paymentTransactionNo,
            'detail' => [
                ...$detail,
                'callback_logs' => $callbacks['items'],
                'replay_entrypoint' => [
                    'route' => '/api/admin/reconciliation/supplementary-replays',
                    'payload' => [
                        'replay_type' => 'missing_projection',
                        'payment_order_no' => $detail['payment_order_no'] ?? null,
                    ],
                ],
            ],
        ];
    }

    private function callbackCount(string $paymentTransactionNo): int
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return 0;
        }

        return DB::table('payment_callback_logs')
            ->where('payment_transaction_no', $paymentTransactionNo)
            ->count();
    }

    /**
     * @param object $query
     * @param array<string, mixed> $filters
     */
    private function applyFinanceFilters(object $query, array $filters, string $tableAlias): void
    {
        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where("{$tableAlias}.payment_order_no", trim((string) $filters['payment_order_no']));
        }

        if ($this->filled($filters['payment_transaction_no'] ?? null)) {
            $query->where("{$tableAlias}.payment_transaction_no", trim((string) $filters['payment_transaction_no']));
        }

        if ($this->filled($filters['order_no'] ?? null)) {
            $query->where("{$tableAlias}.order_no", trim((string) $filters['order_no']));
        }

        if ($this->filled($filters['legacy_order_no'] ?? null)) {
            $legacyOrderNo = trim((string) $filters['legacy_order_no']);
            if (ctype_digit($legacyOrderNo)) {
                $query->where('orders.legacy_source_id', (int) $legacyOrderNo);
            }
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }

        if ($this->filled($filters['status'] ?? null)) {
            $query->where("{$tableAlias}.status", trim((string) $filters['status']));
        }

        if ($this->filled($filters['channel_code'] ?? null)) {
            $query->where("{$tableAlias}.channel_code", trim((string) $filters['channel_code']));
        }

        if ($this->filled($filters['business_type'] ?? null)) {
            $query->where("{$tableAlias}.business_type", trim((string) $filters['business_type']));
        }
    }

    /**
     * @param object $query
     * @param array<string, mixed> $filters
     */
    private function applyRefundFilters(object $query, array $filters): void
    {
        if ($this->filled($filters['refund_no'] ?? null)) {
            $query->where('refund_orders.refund_no', trim((string) $filters['refund_no']));
        }

        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where('refund_transactions.payment_order_no', trim((string) $filters['payment_order_no']));
        }

        if ($this->filled($filters['order_no'] ?? null)) {
            $query->where(function (object $builder) use ($filters): void {
                $keyword = trim((string) $filters['order_no']);
                $builder
                    ->where('refund_transactions.order_no', $keyword)
                    ->orWhere('refund_orders.business_order_no', $keyword);
            });
        }

        if ($this->filled($filters['legacy_order_no'] ?? null)) {
            $legacyOrderNo = trim((string) $filters['legacy_order_no']);
            if (ctype_digit($legacyOrderNo)) {
                $query->where('orders.legacy_source_id', (int) $legacyOrderNo);
            }
        }

        if ($this->filled($filters['status'] ?? null)) {
            $query->where('refund_orders.status', trim((string) $filters['status']));
        }

        if ($this->filled($filters['channel_code'] ?? null)) {
            $query->where(function (object $builder) use ($filters): void {
                $channelCode = trim((string) $filters['channel_code']);
                $builder
                    ->where('refund_orders.channel_type', $channelCode)
                    ->orWhere('refund_transactions.channel_code', $channelCode);
            });
        }

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        if ($this->filled($filters['franchisee_id'] ?? null)) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function diagnosePaymentTransaction(string $status, ?string $orderStatus, mixed $paidAt): array
    {
        $issues = [];

        if ($status === 'SUCCEEDED' && ! in_array($orderStatus, ['paid', 'completed', 'in_use', 'using'], true)) {
            $issues[] = [
                'code' => 'PAYMENT_SUCCESS_ORDER_NOT_UPDATED',
                'level' => 'warning',
                'message' => '支付流水已成功，但订单状态还未进入已支付或后续状态。',
            ];
        }

        if ($status === 'SUCCEEDED' && $paidAt === null) {
            $issues[] = [
                'code' => 'MISSING_PAID_AT',
                'level' => 'info',
                'message' => '支付状态已成功，但缺少 paid_at 时间。',
            ];
        }

        return [
            'healthy' => $issues === [],
            'issues' => $issues,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function diagnoseRefund(string $status, ?string $roomState, mixed $orderStatus): array
    {
        $issues = [];

        if (in_array($status, ['SUCCEEDED', 'COMPLETED'], true)
            && in_array($roomState, ['IN_USE', 'USING', 'LOCKED'], true)
            && ! in_array((string) $orderStatus, ['completed', 'cancelled', 'closed'], true)
        ) {
            $issues[] = [
                'code' => 'REFUND_SUCCESS_ROOM_NOT_RELEASED',
                'level' => 'warning',
                'message' => '退款已成功，但房态投影仍显示占用或锁定，请核对房态释放链路。',
            ];
        }

        if ($status === 'REJECTED') {
            $issues[] = [
                'code' => 'REFUND_REJECTED',
                'level' => 'info',
                'message' => '退款单已被驳回，请查看驳回原因和售后沟通记录。',
            ];
        }

        return [
            'healthy' => $issues === [],
            'issues' => $issues,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function duplicateCallbackIdentities(): array
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return [];
        }

        return DB::table('payment_callback_logs')
            ->selectRaw('callback_identity, count(*) as aggregate_count')
            ->whereNotNull('callback_identity')
            ->groupBy('callback_identity')
            ->havingRaw('count(*) > 1')
            ->pluck('aggregate_count', 'callback_identity')
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function duplicateIdempotencyKeys(): array
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return [];
        }

        return DB::table('payment_callback_logs')
            ->selectRaw('idempotency_key, count(*) as aggregate_count')
            ->whereNotNull('idempotency_key')
            ->groupBy('idempotency_key')
            ->havingRaw('count(*) > 1')
            ->pluck('aggregate_count', 'idempotency_key')
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function paymentSuccessWithoutOrderUpdate(array $filters): array
    {
        if (! Schema::hasTable('payment_transactions')) {
            return [];
        }

        $query = DB::table('payment_transactions')
            ->leftJoin('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->select([
                'payment_transactions.payment_transaction_no',
                'payment_transactions.payment_order_no',
                'payment_transactions.order_no',
                'payment_transactions.status',
                'payment_transactions.channel_code',
                'payment_transactions.confirmed_amount',
                'payment_transactions.paid_at',
                'orders.status as order_status',
                'orders.store_id',
                'stores.name as store_name',
            ])
            ->where('payment_transactions.status', 'SUCCEEDED')
            ->where(function (object $builder): void {
                $builder
                    ->whereNull('orders.status')
                    ->orWhereNotIn('orders.status', ['paid', 'completed', 'in_use', 'using']);
            });

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        return $query
            ->orderByDesc('payment_transactions.id')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'payment_transaction_no' => (string) $row->payment_transaction_no,
                'payment_order_no' => (string) $row->payment_order_no,
                'order_no' => $this->stringOrNull($row->order_no ?? null),
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $this->stringOrNull($row->store_name ?? null),
                'channel_code' => (string) $row->channel_code,
                'status' => (string) $row->status,
                'order_status' => $this->stringOrNull($row->order_status ?? null),
                'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                'paid_at' => $this->dateTime($row->paid_at ?? null),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function refundSuccessWithoutRoomRelease(array $filters): array
    {
        if (! Schema::hasTable('refund_transactions') || ! Schema::hasTable('room_status_projections')) {
            return [];
        }

        $query = DB::table('refund_transactions')
            ->join('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
            ->leftJoin('room_status_projections', 'room_status_projections.current_order_id', '=', 'orders.id')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->select([
                'refund_transactions.refund_transaction_no',
                'refund_transactions.refund_no',
                'refund_transactions.order_no',
                'refund_transactions.status',
                'refund_transactions.channel_code',
                'refund_transactions.confirmed_amount',
                'refund_transactions.refunded_at',
                'orders.store_id',
                'orders.status as order_status',
                'stores.name as store_name',
                'room_status_projections.current_state',
                'room_status_projections.last_changed_at',
            ])
            ->whereIn('refund_transactions.status', ['SUCCEEDED', 'COMPLETED'])
            ->whereIn('room_status_projections.current_state', ['IN_USE', 'USING', 'LOCKED']);

        if ($this->filled($filters['store_id'] ?? null)) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        return $query
            ->orderByDesc('refund_transactions.id')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'refund_transaction_no' => (string) $row->refund_transaction_no,
                'refund_no' => (string) $row->refund_no,
                'order_no' => (string) $row->order_no,
                'store_id' => (int) $row->store_id,
                'store_name' => $this->stringOrNull($row->store_name ?? null),
                'status' => (string) $row->status,
                'order_status' => $this->stringOrNull($row->order_status ?? null),
                'channel_code' => (string) $row->channel_code,
                'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                'refunded_at' => $this->dateTime($row->refunded_at ?? null),
                'room_state' => $this->stringOrNull($row->current_state ?? null),
                'room_state_changed_at' => $this->dateTime($row->last_changed_at ?? null),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function duplicateCallbacks(array $filters): array
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return [];
        }

        $query = DB::table('payment_callback_logs')
            ->selectRaw('callback_identity, count(*) as aggregate_count, max(received_at) as latest_received_at, max(payment_order_no) as payment_order_no')
            ->whereNotNull('callback_identity')
            ->groupBy('callback_identity')
            ->havingRaw('count(*) > 1');

        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where('payment_order_no', trim((string) $filters['payment_order_no']));
        }

        return $query
            ->orderByDesc(DB::raw('aggregate_count'))
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'callback_identity' => (string) $row->callback_identity,
                'payment_order_no' => $this->stringOrNull($row->payment_order_no ?? null),
                'duplicate_count' => (int) $row->aggregate_count,
                'latest_received_at' => $this->dateTime($row->latest_received_at ?? null),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function idempotencyRisks(array $filters): array
    {
        if (! Schema::hasTable('payment_callback_logs')) {
            return [];
        }

        $query = DB::table('payment_callback_logs')
            ->selectRaw('idempotency_key, count(*) as aggregate_count, max(status) as latest_status, max(payment_order_no) as payment_order_no, max(processed_at) as latest_processed_at')
            ->whereNotNull('idempotency_key')
            ->groupBy('idempotency_key')
            ->havingRaw('count(*) > 1');

        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where('payment_order_no', trim((string) $filters['payment_order_no']));
        }

        return $query
            ->orderByDesc(DB::raw('aggregate_count'))
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'idempotency_key' => (string) $row->idempotency_key,
                'payment_order_no' => $this->stringOrNull($row->payment_order_no ?? null),
                'duplicate_count' => (int) $row->aggregate_count,
                'latest_status' => $this->stringOrNull($row->latest_status ?? null),
                'latest_processed_at' => $this->dateTime($row->latest_processed_at ?? null),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function reconciliationDifferences(array $filters): array
    {
        if (! Schema::hasTable('reconciliation_differences')) {
            return [];
        }

        $query = DB::table('reconciliation_differences')
            ->select([
                'difference_no',
                'run_no',
                'run_type',
                'business_key',
                'difference_type',
                'status',
                'created_at',
                'updated_at',
            ]);

        if ($this->filled($filters['status'] ?? null)) {
            $query->where('status', trim((string) $filters['status']));
        }

        if ($this->filled($filters['payment_order_no'] ?? null)) {
            $query->where('business_key', trim((string) $filters['payment_order_no']));
        }

        return $query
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
                'updated_at' => $this->dateTime($row->updated_at ?? null),
            ])
            ->all();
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

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        return [
            'page' => $this->positiveInt($filters['page'] ?? 1, 1),
            'page_size' => $this->positiveInt($filters['page_size'] ?? 20, 20, 100),
            'order_no' => $this->stringOrNull($filters['order_no'] ?? null),
            'legacy_order_no' => $this->stringOrNull($filters['legacy_order_no'] ?? null),
            'payment_order_no' => $this->stringOrNull($filters['payment_order_no'] ?? null),
            'payment_transaction_no' => $this->stringOrNull($filters['payment_transaction_no'] ?? null),
            'refund_no' => $this->stringOrNull($filters['refund_no'] ?? null),
            'store_id' => $this->numericOrNull($filters['store_id'] ?? null),
            'franchisee_id' => $this->numericOrNull($filters['franchisee_id'] ?? null),
            'status' => $this->stringOrNull($filters['status'] ?? null),
            'channel_code' => $this->stringOrNull($filters['channel_code'] ?? null),
            'callback_status' => $this->stringOrNull($filters['callback_status'] ?? null),
            'callback_type' => $this->stringOrNull($filters['callback_type'] ?? null),
            'business_type' => $this->stringOrNull($filters['business_type'] ?? null),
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

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);
        return $string === '' ? null : $string;
    }

    private function stringOrFallback(mixed $value, string $fallback): string
    {
        return $this->stringOrNull($value) ?? $fallback;
    }

    private function numericOrNull(mixed $value): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : (string) $value;
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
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
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function legacyOrderNo(object $row): ?string
    {
        if (isset($row->legacy_source_id) && $row->legacy_source_id !== null) {
            return (string) $row->legacy_source_id;
        }

        return null;
    }

    private function channelText(string $value): string
    {
        return [
            'wechat' => '微信支付',
            'balance' => '余额',
            'coupon' => '卡券',
            'writeoff_reverse' => '第三方券冲正',
            'legacy' => '旧系统兼容',
        ][$value] ?? $value;
    }

    private function paymentStatusText(string $value): string
    {
        return [
            'PENDING' => '待支付',
            'SUCCEEDED' => '已支付',
            'FAILED' => '支付失败',
            'CLOSED' => '已关闭',
        ][$value] ?? $value;
    }

    private function refundStatusText(string $value): string
    {
        return [
            'PENDING' => '待退款',
            'APPROVED' => '已审核',
            'SUCCEEDED' => '退款成功',
            'COMPLETED' => '退款完成',
            'REJECTED' => '已驳回',
            'FAILED' => '退款失败',
        ][$value] ?? $value;
    }

    private function callbackStatusText(string $value): string
    {
        return [
            'RECEIVED' => '已接收',
            'PROCESSED' => '已处理',
            'REPLAYED' => '幂等重放',
            'FAILED' => '处理失败',
            'REJECTED' => '已拒绝',
        ][$value] ?? $value;
    }
}
