<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LegacyAdminPreviewRepository
{
    private const HEALTH_ALERT_OFFLINE = 100000;
    private const HEALTH_ALERT_LOW_UTILIZATION = 200000;
    private const HEALTH_ALERT_REVENUE_DROP = 300000;

    public function hasLegacyStoreData(): bool
    {
        return $this->hasTable('hy_store') && $this->legacy()->table('hy_store')->count() > 0;
    }

    public function hasLegacyFranchiseeData(): bool
    {
        return $this->hasTable('hy_com') && $this->legacy()->table('hy_com')->count() > 0;
    }

    public function hasLegacyOrderData(): bool
    {
        return $this->hasTable('hy_order_game') && $this->legacy()->table('hy_order_game')->count() > 0;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listStores(array $filters = []): array
    {
        $rows = $this->storeRows();

        $items = $rows->filter(function (array $item) use ($filters): bool {
            if (! empty($filters['franchisee_id']) && (int) $filters['franchisee_id'] !== (int) $item['franchisee_id']) {
                return false;
            }

            if (! empty($filters['city']) && ! str_contains((string) $item['city'], (string) $filters['city'])) {
                return false;
            }

            if (! empty($filters['status']) && (string) $filters['status'] !== (string) $item['status']) {
                return false;
            }

            if (! empty($filters['open_status']) && (string) $filters['open_status'] !== (string) $item['open_status']) {
                return false;
            }

            if (! empty($filters['device_online_status']) && (string) $filters['device_online_status'] !== (string) $item['device_online_status']) {
                return false;
            }

            if (! empty($filters['keyword'])) {
                $keyword = mb_strtolower(trim((string) $filters['keyword']));
                $haystacks = [
                    mb_strtolower((string) $item['name']),
                    mb_strtolower((string) ($item['display_name'] ?? '')),
                    mb_strtolower((string) ($item['address_line'] ?? '')),
                    mb_strtolower((string) ($item['contact_name'] ?? '')),
                    mb_strtolower((string) ($item['contact_mobile'] ?? '')),
                ];

                $matched = false;
                foreach ($haystacks as $haystack) {
                    if ($haystack !== '' && str_contains($haystack, $keyword)) {
                        $matched = true;
                        break;
                    }
                }

                if (! $matched) {
                    return false;
                }
            }

            return true;
        })->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $total = $items->count();
        $pageItems = $items->forPage($page, $pageSize)->values()->all();

        return [
            'items' => $pageItems,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
            'supported_business_types' => ['general', 'table_tennis', 'chess_card', 'private_room'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getStoreDetail(int $storeId): array
    {
        $store = $this->storeRows()->firstWhere('id', $storeId);
        if (! is_array($store)) {
            return [];
        }

        return [
            'id' => $store['id'],
            'name' => $store['name'],
            'status' => $store['status'],
            'status_text' => $store['status_text'],
            'open_status' => $store['open_status'],
            'open_status_text' => $store['open_status_text'],
            'device_online_status' => $store['device_online_status'],
            'device_online_status_text' => $store['device_online_status_text'],
            'basic_info' => $store,
            'business_hours' => $this->legacyStoreBusinessHours($storeId),
            'status_logs' => $this->legacyStoreStatusLogs($storeId),
            'third_party_binding_summary' => $this->legacyStoreBindings($storeId),
            'supported_business_types' => ['general', 'table_tennis', 'chess_card', 'private_room'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getStoreOverview360(int $storeId): array
    {
        $detail = $this->getStoreDetail($storeId);
        if ($detail === []) {
            return [];
        }

        /** @var array<string, mixed> $basic */
        $basic = $detail['basic_info'];

        return [
            'store_summary' => [
                'id' => $basic['id'],
                'name' => $basic['name'],
                'display_name' => $basic['display_name'],
                'status' => $basic['status'],
                'status_text' => $basic['status_text'],
                'open_status' => $basic['open_status'],
                'open_status_text' => $basic['open_status_text'],
                'device_online_status' => $basic['device_online_status'],
                'device_online_status_text' => $basic['device_online_status_text'],
                'franchisee_name' => $basic['franchisee_name'],
                'city' => $basic['city'],
                'district' => $basic['district'],
                'address_line' => $basic['address_line'],
                'primary_business_type' => $basic['primary_business_type'],
                'device_count' => $basic['device_count'],
                'online_device_count' => $basic['online_device_count'],
                'offline_device_count' => $basic['offline_device_count'],
            ],
            'room_overview' => $this->legacyStoreRoomOverview($storeId),
            'device_overview' => $this->legacyStoreDeviceOverview($storeId),
            'price_overview' => $this->legacyStorePriceOverview($storeId),
            'seven_day_metrics' => $this->legacyStoreSevenDayMetrics($storeId),
            'exception_overview' => $this->legacyStoreExceptionOverview($storeId),
            'jump_links' => [
                'rooms' => '/rooms?store_id=' . $storeId,
                'devices' => '/devices?store_id=' . $storeId,
                'prices' => '/finance?store_id=' . $storeId,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listFranchisees(array $filters = []): array
    {
        $items = $this->franchiseeRows()->filter(function (array $item) use ($filters): bool {
            foreach (['name', 'contact_name', 'contact_mobile', 'status'] as $field) {
                if (! empty($filters[$field])) {
                    $needle = trim((string) $filters[$field]);
                    if ($field === 'status') {
                        if ($needle !== (string) $item[$field]) {
                            return false;
                        }
                    } elseif (! str_contains(mb_strtolower((string) ($item[$field] ?? '')), mb_strtolower($needle))) {
                        return false;
                    }
                }
            }

            return true;
        })->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $total = $items->count();

        return [
            'items' => $items->forPage($page, $pageSize)->values()->all(),
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFranchiseeDetail(int $franchiseeId): array
    {
        $franchisee = $this->franchiseeRows()->firstWhere('id', $franchiseeId);
        if (! is_array($franchisee)) {
            return [];
        }

        $stores = $this->storeRows()->where('franchisee_id', $franchiseeId)->values()->all();
        $financeSummary = [
            'wallet_count' => 1,
            'opening_balance' => '0.00',
            'available_balance' => $this->decimal($franchisee['withdrawable_amount']),
            'frozen_balance' => '0.00',
            'total_posted_amount' => $this->decimal($franchisee['cumulative_revenue']),
            'total_withdrawn_amount' => '0.00',
            'withdraw_request_count' => 0,
            'pending_review_count' => 0,
            'pending_review_amount' => '0.00',
            'approved_amount' => '0.00',
            'paid_amount' => '0.00',
        ];

        return [
            'id' => $franchisee['id'],
            'name' => $franchisee['name'],
            'status' => $franchisee['status'],
            'status_text' => $franchisee['status_text'],
            'basic_info' => [
                'id' => $franchisee['id'],
                'legacy_com_id' => $franchisee['legacy_com_id'],
                'name' => $franchisee['name'],
                'status' => $franchisee['status'],
                'status_text' => $franchisee['status_text'],
                'parent_franchisee_id' => null,
                'parent_name' => null,
                'contact_name' => $franchisee['contact_name'],
                'contact_mobile' => $franchisee['contact_mobile'],
                'settlement_subject_name' => $franchisee['settlement_subject_name'],
                'remarks' => $franchisee['remarks'],
                'created_at' => $franchisee['created_at'],
                'updated_at' => $franchisee['updated_at'],
            ],
            'metrics' => [
                'store_count' => $franchisee['store_count'],
                'cumulative_revenue' => $franchisee['cumulative_revenue'],
                'withdrawable_amount' => $franchisee['withdrawable_amount'],
            ],
            'stores' => $stores,
            'finance_summary' => $financeSummary,
            'revenue_sharing' => [
                'exists' => false,
                'status' => 'legacy_preview',
                'description' => '旧系统预览数据，分账配置待迁移。',
                'settlement_base_mode' => 'legacy_balance_detail',
                'include_principal_balance_flag' => true,
                'include_gift_balance_flag' => true,
                'include_third_party_subsidy_flag' => false,
                'platform_rate' => '0.00',
                'franchisee_rate' => '1.00',
                'agent_rate' => '0.00',
                'withdraw_fee_ratio' => '0.00',
                'agent_withdraw_fee_ratio' => '0.00',
                'updated_at' => $franchisee['updated_at'],
                'legacy_com_id' => $franchisee['legacy_com_id'],
                'history' => [],
            ],
            'current_contract' => null,
            'status_logs' => [],
            'operation_logs' => $this->legacyFranchiseeLogs($franchiseeId),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listOrders(array $filters = []): array
    {
        $items = $this->legacyOrderRows()->filter(function (array $item) use ($filters): bool {
            if (! empty($filters['order_no']) && ! str_contains((string) $item['order_no'], (string) $filters['order_no'])) {
                return false;
            }

            if (! empty($filters['store_id']) && (int) $filters['store_id'] !== (int) ($item['store_id'] ?? 0)) {
                return false;
            }

            if (! empty($filters['franchisee_id']) && (int) $filters['franchisee_id'] !== (int) ($item['franchisee_id'] ?? 0)) {
                return false;
            }

            if (! empty($filters['order_status']) && (string) $filters['order_status'] !== (string) $item['order_status']) {
                return false;
            }

            if (! empty($filters['payment_status']) && (string) $filters['payment_status'] !== (string) $item['payment_status']) {
                return false;
            }

            $timeField = (string) ($filters['time_field'] ?? 'created_at');
            $subjectTime = $timeField === 'use_start_at'
                ? (string) ($item['use_start_at'] ?? '')
                : (string) ($item['created_at'] ?? '');

            if (! empty($filters['date_from']) && $subjectTime !== '' && substr($subjectTime, 0, 10) < (string) $filters['date_from']) {
                return false;
            }

            if (! empty($filters['date_to']) && $subjectTime !== '' && substr($subjectTime, 0, 10) > (string) $filters['date_to']) {
                return false;
            }

            return true;
        })->values();

        $sortBy = (string) ($filters['sort_by'] ?? 'created_at');
        $sortOrder = strtolower((string) ($filters['sort_order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $items = $items->sortBy(function (array $item) use ($sortBy) {
            return match ($sortBy) {
                'paid_amount' => (float) ($item['paid_amount'] ?? 0),
                'order_amount' => (float) ($item['order_amount'] ?? 0),
                'use_start_at' => (string) ($item['use_start_at'] ?? ''),
                default => (string) ($item['created_at'] ?? ''),
            };
        }, SORT_REGULAR, $sortOrder === 'desc')->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $total = $items->count();

        return [
            'items' => $items->forPage($page, $pageSize)->values()->all(),
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrderDetail(string $orderNo): array
    {
        $order = $this->legacyOrderRows()->firstWhere('order_no', $orderNo);
        if (! is_array($order)) {
            return [];
        }

        $billingBreakdown = [
            'source' => 'legacy_preview',
            'order_type' => $order['legacy_order_type'],
            'order_amount' => $order['order_amount'],
            'paid_amount' => $order['paid_amount'],
            'refund_amount' => $order['amount_info']['refund_amount'],
        ];

        return [
            'detail' => [
                'order_no' => $order['order_no'],
                'order_type' => $order['legacy_order_type'],
                'status' => $order['order_status'],
                'status_text' => $order['order_status_text'],
                'basic_info' => [
                    'member_id' => $order['member_id'],
                    'user_display_name' => $order['user_display_name'],
                    'store_name' => $order['store_name'],
                    'room_name' => $order['room_name'],
                    'source_channel' => $order['channel_text'],
                    'created_at' => $order['created_at'],
                    'paid_at' => $order['created_at'],
                    'completed_at' => $order['use_end_at'],
                ],
                'amount_info' => $order['amount_info'],
                'payment_transactions' => [
                    [
                        'payment_transaction_no' => $order['order_no'],
                        'payment_order_no' => $order['order_no'],
                        'status' => $order['payment_status'] === 'paid' ? 'SUCCEEDED' : ($order['payment_status'] === 'pending' ? 'PENDING' : 'FAILED'),
                        'status_text' => $order['payment_status_text'],
                        'channel' => $order['channel'],
                        'channel_text' => $order['channel_text'],
                        'currency' => 'CNY',
                        'requested_amount' => $order['order_amount'],
                        'confirmed_amount' => $order['paid_amount'],
                        'summary_amount' => $order['paid_amount'],
                        'payer_id' => $order['user_display_name'],
                        'paid_at' => $order['created_at'],
                        'created_at' => $order['created_at'],
                        'updated_at' => $order['created_at'],
                        'callback_log_count' => 0,
                    ],
                ],
                'refund_transactions' => ((float) $order['amount_info']['refund_amount']) > 0
                    ? [[
                        'refund_transaction_no' => 'RF-' . $order['order_no'],
                        'refund_no' => 'RF-' . $order['order_no'],
                        'status' => 'SUCCEEDED',
                        'status_text' => '已退款',
                        'channel' => $order['channel'],
                        'channel_text' => $order['channel_text'],
                        'requested_amount' => $order['amount_info']['refund_amount'],
                        'confirmed_amount' => $order['amount_info']['refund_amount'],
                        'summary_amount' => $order['amount_info']['refund_amount'],
                        'reason' => '旧系统退款记录',
                        'created_at' => $order['use_end_at'],
                        'updated_at' => $order['use_end_at'],
                    ]]
                    : [],
                'status_timeline' => [
                    [
                        'key' => $order['order_no'] . '-created',
                        'title' => '订单创建',
                        'status' => 'CREATED',
                        'status_text' => '订单创建',
                        'occurred_at' => $order['created_at'],
                    ],
                    [
                        'key' => $order['order_no'] . '-current',
                        'title' => '当前状态',
                        'status' => $order['order_status'],
                        'status_text' => $order['order_status_text'],
                        'occurred_at' => $order['use_end_at'] ?: $order['created_at'],
                    ],
                ],
                'renewal_records' => [],
                'refund_records' => [],
                'event_records' => [
                    [
                        'event_name' => 'legacy_order_synced',
                        'occurred_at' => $order['created_at'],
                        'payload' => [
                            'legacy_type' => $order['legacy_order_type'],
                            'legacy_row_id' => $order['legacy_row_id'],
                        ],
                    ],
                ],
                'device_actions' => [],
                'share_visitors' => [],
                'share_records' => [],
                'device_commands' => [],
                'billing_snapshot' => [
                    'current' => $order['amount_info'],
                    'created' => [
                        'billing_snapshot_id' => 'legacy-' . $order['order_no'],
                        'billing_snapshot_db_id' => $order['legacy_row_id'],
                        'snapshot_type' => 'legacy',
                        'scenario' => $order['legacy_order_type'],
                        'order_no' => $order['order_no'],
                        'committed' => true,
                        'captured_at' => $order['created_at'],
                        'line_count' => 3,
                        'summary' => $billingBreakdown,
                    ],
                    'settlement' => null,
                    'placeholder' => false,
                ],
                'billing_breakdown' => $billingBreakdown,
                'operation_logs' => [
                    [
                        'operation_type' => 'legacy_preview_read',
                        'operation_title' => '旧系统预览数据',
                        'operator_type' => 'system',
                        'operator_id' => null,
                        'occurred_at' => $order['created_at'],
                        'payload' => [
                            'legacy_order_type' => $order['legacy_order_type'],
                            'legacy_row_id' => $order['legacy_row_id'],
                        ],
                    ],
                ],
                'exception_records' => [
                    'manual_marks' => [],
                    'billing_anomalies' => [],
                    'device_exceptions' => [],
                    'refund_exceptions' => [],
                    'items' => [],
                ],
                'available_actions' => ['mark_exception'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function dashboardOverview(array $filters = []): array
    {
        $date = isset($filters['date']) && is_string($filters['date']) && $filters['date'] !== ''
            ? CarbonImmutable::parse($filters['date'])
            : CarbonImmutable::now();
        $dateString = $date->format('Y-m-d');
        $storeRows = $this->storeRows();
        $orderRows = $this->legacyOrderRows();
        $todayOrders = $orderRows->filter(fn (array $item): bool => str_starts_with((string) $item['created_at'], $dateString));
        $deviceSummary = $this->legacyDeviceSummary();

        $summary = [
            'today_order_count' => $todayOrders->count(),
            'today_revenue_amount' => $this->decimal($todayOrders->sum(fn (array $item): float => (float) $item['paid_amount'])),
            'today_refund_amount' => $this->decimal($todayOrders->sum(fn (array $item): float => (float) ($item['amount_info']['refund_amount'] ?? 0))),
            'in_use_room_count' => (int) $storeRows->sum(fn (array $item): int => (int) ($item['in_use_room_count'] ?? 0)),
            'idle_room_count' => (int) $storeRows->sum(fn (array $item): int => max(0, (int) $item['room_count'] - (int) ($item['in_use_room_count'] ?? 0))),
            'wait_clean_room_count' => 0,
            'device_online_rate' => $deviceSummary['device_online_rate'],
            'exception_order_count' => $orderRows->where('order_status', 'EXCEPTION')->count(),
            'pending_withdraw_count' => 0,
            'pending_refund_count' => $orderRows->where('payment_status', 'pending')->count(),
        ];

        return [
            'generated_at' => CarbonImmutable::now()->toAtomString(),
            'scope' => [
                'date' => $dateString,
                'start_at' => $date->startOfDay()->format('Y-m-d H:i:s'),
                'end_at' => $date->endOfDay()->format('Y-m-d H:i:s'),
            ],
            'summary' => $summary,
            'cards' => [
                ['key' => 'today_order_count', 'label' => '今日订单', 'value' => $summary['today_order_count'], 'unit' => '单'],
                ['key' => 'today_revenue_amount', 'label' => '今日营收', 'value' => $summary['today_revenue_amount'], 'unit' => '元'],
                ['key' => 'device_online_rate', 'label' => '设备在线率', 'value' => $summary['device_online_rate'], 'unit' => '%'],
                ['key' => 'pending_refund_count', 'label' => '待处理订单', 'value' => $summary['pending_refund_count'], 'unit' => '单'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardRevenueTrend(int $days): array
    {
        $days = max(1, min($days, 30));
        $endDate = CarbonImmutable::now()->startOfDay();
        $startDate = $endDate->subDays($days - 1);
        $buckets = [];

        for ($cursor = $startDate; $cursor->lte($endDate); $cursor = $cursor->addDay()) {
            $buckets[$cursor->format('Y-m-d')] = [
                'date' => $cursor->format('Y-m-d'),
                'payment_amount' => '0.00',
                'refund_amount' => '0.00',
                'net_amount' => '0.00',
            ];
        }

        foreach ($this->legacyOrderRows() as $item) {
            $date = substr((string) ($item['created_at'] ?? ''), 0, 10);
            if (! isset($buckets[$date])) {
                continue;
            }

            $payment = (float) ($buckets[$date]['payment_amount']) + (float) $item['paid_amount'];
            $refund = (float) ($buckets[$date]['refund_amount']) + (float) ($item['amount_info']['refund_amount'] ?? 0);
            $buckets[$date]['payment_amount'] = $this->decimal($payment);
            $buckets[$date]['refund_amount'] = $this->decimal($refund);
            $buckets[$date]['net_amount'] = $this->decimal($payment - $refund);
        }

        return [
            'generated_at' => CarbonImmutable::now()->toAtomString(),
            'scope' => [
                'interval' => 'day',
                'days' => $days,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'legend' => [
                ['key' => 'payment_amount', 'label' => '营收'],
                ['key' => 'refund_amount', 'label' => '退款'],
                ['key' => 'net_amount', 'label' => '净营收'],
            ],
            'series' => array_values($buckets),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardOrderTrend(int $days): array
    {
        $days = max(1, min($days, 30));
        $endDate = CarbonImmutable::now()->startOfDay();
        $startDate = $endDate->subDays($days - 1);
        $buckets = [];

        for ($cursor = $startDate; $cursor->lte($endDate); $cursor = $cursor->addDay()) {
            $buckets[$cursor->format('Y-m-d')] = [
                'date' => $cursor->format('Y-m-d'),
                'created_orders' => 0,
                'paid_orders' => 0,
                'exception_orders' => 0,
            ];
        }

        foreach ($this->legacyOrderRows() as $item) {
            $date = substr((string) ($item['created_at'] ?? ''), 0, 10);
            if (! isset($buckets[$date])) {
                continue;
            }

            $buckets[$date]['created_orders']++;
            if ($item['payment_status'] === 'paid') {
                $buckets[$date]['paid_orders']++;
            }
            if ($item['order_status'] === 'EXCEPTION') {
                $buckets[$date]['exception_orders']++;
            }
        }

        return [
            'generated_at' => CarbonImmutable::now()->toAtomString(),
            'scope' => [
                'interval' => 'day',
                'days' => $days,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'legend' => [
                ['key' => 'created_orders', 'label' => '下单数'],
                ['key' => 'paid_orders', 'label' => '支付数'],
                ['key' => 'exception_orders', 'label' => '异常数'],
            ],
            'series' => array_values($buckets),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardAlerts(): array
    {
        $alerts = $this->listSyntheticAlerts();

        return [
            'generated_at' => CarbonImmutable::now()->toAtomString(),
            'summary' => [
                'total_alert_count' => count($alerts),
                'active_alert_types' => count(array_filter($alerts, static fn (array $item): bool => (($item['severity'] ?? '') !== ''))),
            ],
            'items' => [
                [
                    'code' => 'exception_orders',
                    'label' => '异常订单',
                    'count' => count(array_filter($alerts, static fn (array $item): bool => $item['rule_code'] === 'revenue_drop_anomaly')),
                    'level' => 'warning',
                    'has_items' => true,
                    'target' => ['module' => 'orders', 'query' => ['source' => 'dashboard']],
                ],
                [
                    'code' => 'offline_devices',
                    'label' => '离线设备',
                    'count' => count(array_filter($alerts, static fn (array $item): bool => $item['rule_code'] === 'device_offline_alert')),
                    'level' => 'warning',
                    'has_items' => true,
                    'target' => ['module' => 'devices', 'query' => ['source' => 'dashboard']],
                ],
                [
                    'code' => 'pending_review_withdrawals',
                    'label' => '待关注门店',
                    'count' => count(array_filter($alerts, static fn (array $item): bool => $item['severity'] === 'critical')),
                    'level' => 'warning',
                    'has_items' => true,
                    'target' => ['module' => 'stores', 'query' => ['source' => 'dashboard']],
                ],
                [
                    'code' => 'pending_refunds',
                    'label' => '低使用率房间提醒',
                    'count' => count(array_filter($alerts, static fn (array $item): bool => $item['rule_code'] === 'low_room_utilization_reminder')),
                    'level' => 'warning',
                    'has_items' => true,
                    'target' => ['module' => 'data-center', 'query' => ['tab' => 'alerts']],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function analysisOverview(): array
    {
        $date = CarbonImmutable::now();
        $stores = $this->storeRows();
        $rankedStores = $stores->sortByDesc(fn (array $row): float => (float) $row['cumulative_revenue'])->values();
        $rankedFranchisees = $this->franchiseeRows()->sortByDesc(fn (array $row): float => (float) $row['cumulative_revenue'])->values();
        $deviceSummary = $this->legacyDeviceSummary();

        $utilizationAverage = $stores->count() > 0
            ? $stores->avg(fn (array $row): float => (float) ($row['room_utilization_rate'] ?? 0))
            : 0.0;

        $refundAmount = $this->legacyOrderRows()->sum(fn (array $row): float => (float) ($row['amount_info']['refund_amount'] ?? 0));
        $paidAmount = $this->legacyOrderRows()->sum(fn (array $row): float => (float) ($row['paid_amount'] ?? 0));
        $hotPeriods = $this->legacyHotPeriods();

        return [
            'scope' => [
                'stat_date' => $date->format('Y-m-d'),
                'generated_at' => $date->toAtomString(),
                'start_date' => $date->subDays(6)->format('Y-m-d'),
                'end_date' => $date->format('Y-m-d'),
                'days' => 7,
            ],
            'revenue_trend' => $this->dashboardRevenueTrend(7),
            'order_trend' => $this->dashboardOrderTrend(7),
            'store_revenue_ranking' => [
                'metric_code' => 'revenue_amount',
                'metric_label' => '门店营收',
                'items' => $rankedStores->take(10)->map(fn (array $row): array => [
                    'store_id' => $row['id'],
                    'store_name' => $row['name'],
                    'franchisee_id' => $row['franchisee_id'],
                    'franchisee_name' => $row['franchisee_name'],
                    'city' => $row['city'],
                    'district' => $row['district'],
                    'revenue_amount' => $row['cumulative_revenue'],
                    'order_count' => $row['order_count_30d'],
                    'refund_count' => $row['refund_count_30d'],
                    'room_utilization_rate' => $this->rate($row['room_utilization_rate']),
                    'device_online_rate' => $this->ratePercent($row['device_online_rate']),
                    'context_text' => $row['address_line'],
                    'jump_links' => [
                        'store_detail' => [
                            'name' => 'stores',
                            'query' => [
                                'mode' => 'detail',
                                'store_id' => $row['id'],
                            ],
                        ],
                    ],
                ])->all(),
            ],
            'franchisee_revenue_ranking' => [
                'metric_code' => 'revenue_amount',
                'metric_label' => '加盟商营收',
                'items' => $rankedFranchisees->take(10)->map(fn (array $row): array => [
                    'franchisee_id' => $row['id'],
                    'franchisee_name' => $row['name'],
                    'store_count' => $row['store_count'],
                    'active_store_count' => $row['active_store_count'],
                    'revenue_amount' => $row['cumulative_revenue'],
                    'order_count' => $row['order_count_30d'],
                    'refund_count' => $row['refund_count_30d'],
                    'context_text' => $row['contact_mobile'],
                    'jump_links' => [
                        'franchisee_detail' => [
                            'name' => 'franchisee-detail',
                            'params' => [
                                'franchiseeId' => $row['id'],
                            ],
                        ],
                    ],
                ])->all(),
            ],
            'room_utilization' => [
                'average_rate' => $this->rate($utilizationAverage),
                'high_utilization_store_count' => $stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) >= 0.5)->count(),
                'low_utilization_store_count' => $stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) < 0.2)->count(),
                'distribution' => [
                    ['label' => '高使用率', 'value' => $this->rate($stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) >= 0.5)->count() / max(1, $stores->count())), 'store_count' => $stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) >= 0.5)->count()],
                    ['label' => '中使用率', 'value' => $this->rate($stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) >= 0.2 && (float) ($row['room_utilization_rate'] ?? 0) < 0.5)->count() / max(1, $stores->count())), 'store_count' => $stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) >= 0.2 && (float) ($row['room_utilization_rate'] ?? 0) < 0.5)->count()],
                    ['label' => '低使用率', 'value' => $this->rate($stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) < 0.2)->count() / max(1, $stores->count())), 'store_count' => $stores->filter(fn (array $row): bool => (float) ($row['room_utilization_rate'] ?? 0) < 0.2)->count()],
                ],
                'jump_links' => [
                    'orders' => [
                        'name' => 'orders',
                        'query' => ['source' => 'data-center'],
                    ],
                ],
            ],
            'hot_periods' => [
                'items' => $hotPeriods,
            ],
            'refund_rate' => [
                'refund_rate' => $this->rate($paidAmount > 0 ? $refundAmount / $paidAmount : 0),
                'refund_order_count' => $this->legacyOrderRows()->filter(fn (array $row): bool => (float) ($row['amount_info']['refund_amount'] ?? 0) > 0)->count(),
                'total_order_count' => $this->legacyOrderRows()->count(),
                'refund_amount' => $this->decimal($refundAmount),
                'jump_links' => [
                    'orders' => [
                        'name' => 'orders',
                        'query' => ['source' => 'refund-rate'],
                    ],
                ],
            ],
            'device_online_rate' => [
                'online_rate' => $this->rate($deviceSummary['online_ratio']),
                'online_device_count' => $deviceSummary['online_device_count'],
                'offline_device_count' => $deviceSummary['offline_device_count'],
                'total_device_count' => $deviceSummary['device_count'],
                'affected_store_count' => $deviceSummary['affected_store_count'],
                'jump_links' => [
                    'store_detail' => [
                        'name' => 'stores',
                        'query' => ['source' => 'device-health'],
                    ],
                ],
            ],
            'jump_links' => [
                'orders' => [
                    'name' => 'orders',
                    'query' => ['source' => 'data-center'],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listStoreHealth(array $filters = []): array
    {
        $items = $this->storeRows()->map(fn (array $row): array => $this->buildStoreHealthItem($row))->filter(function (array $row) use ($filters): bool {
            if (! empty($filters['franchisee_id']) && (int) $filters['franchisee_id'] !== (int) $row['franchisee_id']) {
                return false;
            }

            if (! empty($filters['store_id']) && (int) $filters['store_id'] !== (int) $row['store_id']) {
                return false;
            }

            $scoreMin = $filters['score_min'] ?? null;
            if ($scoreMin !== null && $scoreMin !== '' && (float) $row['total_score'] < (float) $scoreMin) {
                return false;
            }

            $scoreMax = $filters['score_max'] ?? null;
            if ($scoreMax !== null && $scoreMax !== '' && (float) $row['total_score'] > (float) $scoreMax) {
                return false;
            }

            return true;
        })->sortBy('total_score')->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $total = $items->count();
        $pageItems = $items->forPage($page, $pageSize)->values();

        return [
            'items' => $pageItems->all(),
            'meta' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
            'score_summary' => [
                'average_score' => round((float) $items->avg('total_score'), 1),
                'healthy_count' => $items->where('risk_level', 'healthy')->count(),
                'attention_count' => $items->where('risk_level', 'attention')->count(),
                'risk_count' => $items->where('risk_level', 'risk')->count(),
                'total' => $total,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listAlerts(array $filters = []): array
    {
        $items = collect($this->listSyntheticAlerts())->filter(function (array $item) use ($filters): bool {
            if (! empty($filters['status']) && (string) $filters['status'] !== (string) $item['status']) {
                return false;
            }
            if (! empty($filters['rule_code']) && (string) $filters['rule_code'] !== (string) $item['rule_code']) {
                return false;
            }
            if (! empty($filters['severity']) && (string) $filters['severity'] !== (string) $item['severity']) {
                return false;
            }
            if (! empty($filters['store_id']) && (int) $filters['store_id'] !== (int) ($item['store_id'] ?? 0)) {
                return false;
            }
            if (! empty($filters['subject_type']) && (string) $filters['subject_type'] !== (string) $item['subject_type']) {
                return false;
            }
            if (! empty($filters['date_from']) && (string) $item['latest_stat_date'] < (string) $filters['date_from']) {
                return false;
            }
            if (! empty($filters['date_to']) && (string) $item['latest_stat_date'] > (string) $filters['date_to']) {
                return false;
            }

            return true;
        })->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $total = $items->count();

        return [
            'items' => $items->forPage($page, $pageSize)->values()->all(),
            'meta' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
            'status_summary' => [
                'total' => $total,
                'pending' => $total,
                'ignored' => 0,
                'recovered' => 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAlertDetail(int $alertId): array
    {
        $alert = collect($this->listSyntheticAlerts())->firstWhere('id', $alertId);
        if (! is_array($alert)) {
            return [];
        }

        $healthItem = $this->storeRows()
            ->map(fn (array $row): array => $this->buildStoreHealthItem($row))
            ->firstWhere('store_id', $alert['store_id']);

        return [
            'id' => $alert['id'],
            'alert_key' => $alert['alert_key'],
            'rule' => [
                'code' => $alert['rule_code'],
                'name' => $alert['rule_name'],
                'type' => 'legacy_preview',
                'subject_type' => $alert['subject_type'],
                'config_json' => $alert['payload_json'],
            ],
            'status' => $alert['status'],
            'severity' => $alert['severity'],
            'title' => $alert['title'],
            'summary' => $alert['summary'],
            'first_detected_at' => $alert['first_detected_at'],
            'last_detected_at' => $alert['last_detected_at'],
            'resolved_at' => null,
            'latest_stat_date' => $alert['latest_stat_date'],
            'subject' => [
                'type' => $alert['subject_type'],
                'id' => $alert['subject_id'],
                'store_id' => $alert['store_id'],
                'store_name' => $alert['store_name'],
                'room_id' => null,
                'room_name' => null,
            ],
            'payload_json' => $alert['payload_json'],
            'store_health_score' => $healthItem ? [
                'stat_date' => $healthItem['stat_date'],
                'store_id' => $healthItem['store_id'],
                'total_score' => $healthItem['total_score'],
                'revenue_score' => $healthItem['revenue_score'],
                'refund_score' => $healthItem['refund_score'],
                'device_score' => $healthItem['device_score'],
                'cleaning_score' => $healthItem['cleaning_score'],
                'utilization_score' => $healthItem['utilization_score'],
                'payload_json' => $healthItem['payload_json'],
            ] : null,
            'related_device_work_items' => [],
            'room_summary' => null,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function storeRows(): Collection
    {
        if (! $this->hasTable('hy_store') || ! $this->hasTable('hy_com')) {
            return collect();
        }

        $stores = $this->legacy()->table('hy_store as store')
            ->leftJoin('hy_com as com', 'com.id', '=', 'store.com_id')
            ->select([
                'store.id',
                'store.com_id',
                'store.store_name',
                'store.address',
                'store.description',
                'store.status',
                'store.hot_tel',
                'store.type',
                'store.nickname',
                'store.phone',
                'store.lat',
                'store.lng',
                'store.order_num',
                'store.carport_total_num',
                'store.carport_use_num',
                'store.total_money',
                'store.create_time',
                'store.update_time',
                'store.douyin_store_id',
                'store.mt_store_id',
                'store.clean_phone1',
                'store.cleaner1',
                'store.resting_start',
                'store.resting_end',
                'store.tq_business_time_flag',
                'store.tq_business_start',
                'store.tq_business_end',
                'store.qp_business_time_flag',
                'store.qp_business_start',
                'store.qp_business_end',
                'com.com_name',
                'com.realname',
                'com.phone as com_phone',
                'com.balance as com_balance',
            ])
            ->orderBy('store.id')
            ->get();

        $roomStats = $this->legacyRoomStats();
        $deviceStats = $this->legacyStoreDeviceStats();
        $revenueByStore = $this->legacyRevenueByStore();
        $orderSummaryByStore = $this->legacyOrderSummaryByStore();

        return $stores->map(function (object $row) use ($roomStats, $deviceStats, $revenueByStore, $orderSummaryByStore): array {
            $storeId = (int) $row->id;
            $roomStat = $roomStats[$storeId] ?? ['room_count' => 0, 'in_use_room_count' => 0];
            $deviceStat = $deviceStats[$storeId] ?? ['device_count' => 0, 'online_device_count' => 0, 'offline_device_count' => 0];
            $revenue = (float) ($revenueByStore[$storeId] ?? 0);
            $orderSummary = $orderSummaryByStore[$storeId] ?? ['order_count_30d' => 0, 'refund_count_30d' => 0];
            $city = $this->extractCity((string) ($row->address ?? ''));
            $district = $this->extractDistrict((string) ($row->address ?? ''));
            $deviceCount = (int) $deviceStat['device_count'];
            $onlineDevices = (int) $deviceStat['online_device_count'];
            $offlineDevices = (int) $deviceStat['offline_device_count'];
            $deviceRatio = $deviceCount > 0 ? $onlineDevices / $deviceCount : 0.0;
            $roomCount = max((int) ($row->carport_total_num ?? 0), (int) $roomStat['room_count']);
            $inUseRooms = max((int) ($row->carport_use_num ?? 0), (int) $roomStat['in_use_room_count']);

            return [
                'id' => $storeId,
                'franchisee_id' => (int) $row->com_id,
                'franchisee_name' => $this->stringOrNull($row->com_name),
                'legacy_store_id' => $storeId,
                'code' => 'LEGACY-STORE-' . $storeId,
                'name' => (string) ($row->store_name ?: ('门店 #' . $storeId)),
                'display_name' => $this->stringOrNull($row->nickname ?: $row->store_name),
                'short_name' => $this->stringOrNull($row->nickname),
                'city' => $city,
                'district' => $district,
                'address_line' => $this->stringOrNull($row->address),
                'status' => (int) $row->status === 2 ? 'active' : 'draft',
                'status_text' => (int) $row->status === 2 ? '已启用' : '待完善',
                'open_status' => (int) $row->status === 2 ? 'open' : 'closed',
                'open_status_text' => (int) $row->status === 2 ? '营业中' : '未营业',
                'primary_business_type' => 'general',
                'store_types' => ['general'],
                'contact_name' => $this->stringOrNull($row->realname ?: $row->nickname),
                'contact_mobile' => $this->stringOrNull($row->phone ?: $row->com_phone),
                'service_phone' => $this->stringOrNull($row->hot_tel ?: $row->phone),
                'province' => $this->extractProvince((string) ($row->address ?? '')),
                'description' => $this->stringOrNull($row->description),
                'notice' => null,
                'geo_lat' => $row->lat !== null ? (string) $row->lat : null,
                'geo_lng' => $row->lng !== null ? (string) $row->lng : null,
                'meta' => [
                    'source' => 'legacy_preview',
                    'legacy_store_id' => $storeId,
                ],
                'profile_meta' => [
                    'resting_start' => $row->resting_start,
                    'resting_end' => $row->resting_end,
                ],
                'published_at' => $this->fromTimestamp($row->create_time),
                'renewed_at' => null,
                'expired_at' => null,
                'device_count' => $deviceCount,
                'online_device_count' => $onlineDevices,
                'offline_device_count' => $offlineDevices,
                'device_online_status' => $deviceCount === 0 ? 'unknown' : ($onlineDevices > 0 ? 'online' : 'offline'),
                'device_online_status_text' => $deviceCount === 0 ? '未知' : ($onlineDevices > 0 ? '在线' : '离线'),
                'updated_at' => $this->fromTimestamp($row->update_time),
                'room_count' => $roomCount,
                'in_use_room_count' => $inUseRooms,
                'room_utilization_rate' => $roomCount > 0 ? min(1, $inUseRooms / $roomCount) : 0.0,
                'device_online_rate' => $deviceRatio,
                'cumulative_revenue' => $this->decimal($revenue),
                'order_count_30d' => (int) $orderSummary['order_count_30d'],
                'refund_count_30d' => (int) $orderSummary['refund_count_30d'],
            ];
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function franchiseeRows(): Collection
    {
        if (! $this->hasTable('hy_com')) {
            return collect();
        }

        $storeRows = $this->storeRows();
        $storeGrouped = $storeRows->groupBy('franchisee_id');
        $revenueByFranchisee = $this->legacyRevenueByFranchisee();

        return $this->legacy()->table('hy_com')
            ->orderBy('id')
            ->get()
            ->map(function (object $row) use ($storeGrouped, $revenueByFranchisee): array {
                $franchiseeId = (int) $row->id;
                $stores = $storeGrouped->get($franchiseeId, collect());

                return [
                    'id' => $franchiseeId,
                    'legacy_com_id' => $franchiseeId,
                    'name' => (string) ($row->com_name ?: ('加盟商 #' . $franchiseeId)),
                    'status' => (int) ($row->status ?? 0) === 1 ? 'active' : 'draft',
                    'status_text' => (int) ($row->status ?? 0) === 1 ? '已启用' : '待完善',
                    'parent_franchisee_id' => null,
                    'parent_name' => null,
                    'contact_name' => $this->stringOrNull($row->realname),
                    'contact_mobile' => $this->stringOrNull($row->phone),
                    'settlement_subject_name' => $this->stringOrNull($row->realname ?: $row->com_name),
                    'remarks' => $this->stringOrNull($row->remark),
                    'store_count' => $stores->count(),
                    'active_store_count' => $stores->where('status', 'active')->count(),
                    'cumulative_revenue' => $this->decimal((float) ($revenueByFranchisee[$franchiseeId] ?? 0)),
                    'withdrawable_amount' => $this->decimal((float) ($row->balance ?? 0)),
                    'created_at' => $this->fromTimestamp($row->create_time),
                    'updated_at' => $this->fromTimestamp($row->update_time),
                    'order_count_30d' => (int) $stores->sum(fn (array $store): int => (int) ($store['order_count_30d'] ?? 0)),
                    'refund_count_30d' => (int) $stores->sum(fn (array $store): int => (int) ($store['refund_count_30d'] ?? 0)),
                ];
            })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function legacyOrderRows(): Collection
    {
        $memberMap = $this->legacyMemberMap();
        $storeMap = $this->storeRows()->keyBy('id');
        $roomMap = $this->legacyRoomMap();
        $orders = collect();

        if ($this->hasTable('hy_order_game')) {
            $orders = $orders->merge(
                $this->legacy()->table('hy_order_game')
                    ->orderByDesc('id')
                    ->get()
                    ->map(function (object $row) use ($memberMap, $storeMap, $roomMap): array {
                        $store = $storeMap->get((int) $row->store_id);
                        $member = $memberMap[(int) ($row->member_id ?? 0)] ?? null;
                        $room = $roomMap[(int) ($row->carport_id ?? 0)] ?? null;
                        $status = $this->mapLegacyGameOrderStatus((int) ($row->status ?? 0));
                        $paymentStatus = (int) ($row->status ?? 0) === 0 ? 'unpaid' : 'paid';
                        $paidAmount = (float) ($row->pay_money ?? 0);
                        $refundAmount = (float) ($row->refund_money ?? 0);

                        return [
                            'order_no' => (string) $row->out_trade_no,
                            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
                            'user_display_name' => $member['display_name'] ?? ('会员 #' . (int) ($row->member_id ?? 0)),
                            'franchisee_id' => $store['franchisee_id'] ?? ((int) ($row->com_id ?? 0) ?: null),
                            'franchisee_name' => $store['franchisee_name'] ?? null,
                            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                            'store_name' => $store['name'] ?? ('门店 #' . (int) ($row->store_id ?? 0)),
                            'room_id' => $row->carport_id !== null ? (int) $row->carport_id : null,
                            'room_name' => $room['name'] ?? null,
                            'order_status' => $status['code'],
                            'order_status_text' => $status['text'],
                            'payment_status' => $paymentStatus,
                            'payment_status_text' => $this->paymentStatusText($paymentStatus),
                            'order_amount' => $this->decimal($row->order_money ?? $row->pay_money ?? 0),
                            'paid_amount' => $this->decimal($paidAmount),
                            'channel' => $this->legacyPayChannel((int) ($row->pay_type ?? 0)),
                            'channel_text' => $this->legacyPayChannelText((int) ($row->pay_type ?? 0)),
                            'created_at' => $this->fromTimestamp($row->create_time),
                            'use_start_at' => $this->fromTimestamp($row->pay_time ?: $row->create_time),
                            'use_end_at' => $this->fromTimestamp($row->finish_time),
                            'legacy_order_type' => 'game',
                            'legacy_row_id' => (int) $row->id,
                            'amount_info' => [
                                'currency' => 'CNY',
                                'original_amount' => $this->decimal($row->total_money ?? $row->order_money ?? 0),
                                'payable_amount' => $this->decimal($row->order_money ?? $row->pay_money ?? 0),
                                'final_amount' => $this->decimal($row->order_money ?? $row->pay_money ?? 0),
                                'paid_amount' => $this->decimal($paidAmount),
                                'refund_amount' => $this->decimal($refundAmount),
                                'channel_paid_amount' => $this->decimal($paidAmount),
                                'summary_amount' => $this->decimal($paidAmount),
                                'order_amount' => $this->decimal($row->order_money ?? $row->pay_money ?? 0),
                            ],
                        ];
                    })
            );
        }

        if ($this->hasTable('hy_order_card')) {
            $orders = $orders->merge(
                $this->legacy()->table('hy_order_card')
                    ->orderByDesc('id')
                    ->get()
                    ->map(function (object $row) use ($memberMap, $storeMap): array {
                        $store = $storeMap->get((int) $row->store_id);
                        $member = $memberMap[(int) ($row->member_id ?? 0)] ?? null;
                        $paymentStatus = (int) ($row->status ?? 0) === 4 ? 'paid' : 'unpaid';

                        return [
                            'order_no' => (string) $row->out_trade_no,
                            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
                            'user_display_name' => $member['display_name'] ?? ('会员 #' . (int) ($row->member_id ?? 0)),
                            'franchisee_id' => $store['franchisee_id'] ?? ((int) ($row->com_id ?? 0) ?: null),
                            'franchisee_name' => $store['franchisee_name'] ?? null,
                            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                            'store_name' => $store['name'] ?? ('门店 #' . (int) ($row->store_id ?? 0)),
                            'room_id' => null,
                            'room_name' => '会员卡',
                            'order_status' => (int) ($row->status ?? 0) === 4 ? 'COMPLETED' : 'PENDING_PAYMENT',
                            'order_status_text' => (int) ($row->status ?? 0) === 4 ? '已完成' : '待支付',
                            'payment_status' => $paymentStatus,
                            'payment_status_text' => $this->paymentStatusText($paymentStatus),
                            'order_amount' => $this->decimal($row->pay_money ?? 0),
                            'paid_amount' => $this->decimal($row->pay_money ?? 0),
                            'channel' => $this->legacyPayChannel((int) ($row->pay_type ?? 0)),
                            'channel_text' => $this->legacyPayChannelText((int) ($row->pay_type ?? 0)),
                            'created_at' => $this->fromTimestamp($row->create_time),
                            'use_start_at' => $this->fromTimestamp($row->pay_time ?: $row->create_time),
                            'use_end_at' => $this->fromTimestamp($row->pay_time ?: $row->create_time),
                            'legacy_order_type' => 'card',
                            'legacy_row_id' => (int) $row->id,
                            'amount_info' => [
                                'currency' => 'CNY',
                                'original_amount' => $this->decimal($row->pay_money ?? 0),
                                'payable_amount' => $this->decimal($row->pay_money ?? 0),
                                'final_amount' => $this->decimal($row->pay_money ?? 0),
                                'paid_amount' => $this->decimal($row->pay_money ?? 0),
                                'refund_amount' => '0.00',
                                'channel_paid_amount' => $this->decimal($row->pay_money ?? 0),
                                'summary_amount' => $this->decimal($row->pay_money ?? 0),
                                'order_amount' => $this->decimal($row->pay_money ?? 0),
                            ],
                        ];
                    })
            );
        }

        if ($this->hasTable('hy_order_recharge')) {
            $orders = $orders->merge(
                $this->legacy()->table('hy_order_recharge')
                    ->orderByDesc('id')
                    ->get()
                    ->map(function (object $row) use ($memberMap, $storeMap): array {
                        $store = $storeMap->get((int) $row->store_id);
                        $member = $memberMap[(int) ($row->member_id ?? 0)] ?? null;
                        $paymentStatus = (int) ($row->status ?? 0) === 4 ? 'paid' : 'unpaid';

                        return [
                            'order_no' => (string) $row->out_trade_no,
                            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
                            'user_display_name' => $member['display_name'] ?? ('会员 #' . (int) ($row->member_id ?? 0)),
                            'franchisee_id' => $store['franchisee_id'] ?? ((int) ($row->com_id ?? 0) ?: null),
                            'franchisee_name' => $store['franchisee_name'] ?? null,
                            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                            'store_name' => $store['name'] ?? ('门店 #' . (int) ($row->store_id ?? 0)),
                            'room_id' => null,
                            'room_name' => '余额充值',
                            'order_status' => (int) ($row->status ?? 0) === 4 ? 'COMPLETED' : 'PENDING_PAYMENT',
                            'order_status_text' => (int) ($row->status ?? 0) === 4 ? '已完成' : '待支付',
                            'payment_status' => $paymentStatus,
                            'payment_status_text' => $this->paymentStatusText($paymentStatus),
                            'order_amount' => $this->decimal($row->pay_money ?? 0),
                            'paid_amount' => $this->decimal($row->pay_money ?? 0),
                            'channel' => 'wechat',
                            'channel_text' => '微信支付',
                            'created_at' => $this->fromTimestamp($row->create_time),
                            'use_start_at' => $this->fromTimestamp($row->pay_time ?: $row->create_time),
                            'use_end_at' => $this->fromTimestamp($row->pay_time ?: $row->create_time),
                            'legacy_order_type' => 'recharge',
                            'legacy_row_id' => (int) $row->id,
                            'amount_info' => [
                                'currency' => 'CNY',
                                'original_amount' => $this->decimal($row->pay_money ?? 0),
                                'payable_amount' => $this->decimal($row->pay_money ?? 0),
                                'final_amount' => $this->decimal($row->pay_money ?? 0),
                                'paid_amount' => $this->decimal($row->pay_money ?? 0),
                                'refund_amount' => '0.00',
                                'channel_paid_amount' => $this->decimal($row->pay_money ?? 0),
                                'summary_amount' => $this->decimal($row->pay_money ?? 0),
                                'order_amount' => $this->decimal($row->pay_money ?? 0),
                            ],
                        ];
                    })
            );
        }

        return $orders->sortByDesc('created_at')->values();
    }

    /**
     * @return array<int, array{name:string}>
     */
    private function legacyRoomMap(): array
    {
        if (! $this->hasTable('hy_carport')) {
            return [];
        }

        return $this->legacy()->table('hy_carport')
            ->get(['id', 'carport_name'])
            ->mapWithKeys(static fn (object $row): array => [
                (int) $row->id => ['name' => (string) $row->carport_name],
            ])
            ->all();
    }

    /**
     * @return array<int, array{display_name:string}>
     */
    private function legacyMemberMap(): array
    {
        if (! $this->hasTable('hy_member')) {
            return [];
        }

        return $this->legacy()->table('hy_member')
            ->get(['id', 'nickname', 'mobile', 'realname'])
            ->mapWithKeys(function (object $row): array {
                $displayName = trim((string) ($row->nickname ?: $row->realname ?: $row->mobile ?: ('会员 #' . $row->id)));

                return [
                    (int) $row->id => ['display_name' => $displayName],
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{room_count:int,in_use_room_count:int}>
     */
    private function legacyRoomStats(): array
    {
        if (! $this->hasTable('hy_carport')) {
            return [];
        }

        return $this->legacy()->table('hy_carport')
            ->selectRaw('store_id, COUNT(*) AS room_count, SUM(CASE WHEN state = 1 THEN 1 ELSE 0 END) AS in_use_room_count')
            ->where('store_id', '>', 0)
            ->groupBy('store_id')
            ->get()
            ->mapWithKeys(static fn (object $row): array => [
                (int) $row->store_id => [
                    'room_count' => (int) $row->room_count,
                    'in_use_room_count' => (int) $row->in_use_room_count,
                ],
            ])
            ->all();
    }

    /**
     * @return array<int, array{device_count:int,online_device_count:int,offline_device_count:int}>
     */
    private function legacyStoreDeviceStats(): array
    {
        $stats = [];

        $tables = [
            ['table' => 'hy_store_device', 'online_column' => 'net_statu'],
            ['table' => 'hy_store_monitor', 'online_column' => 'online'],
            ['table' => 'hy_store_jiankong', 'online_column' => 'net_statu'],
        ];

        foreach ($tables as $source) {
            if (! $this->hasTable($source['table'])) {
                continue;
            }

            $rows = $this->legacy()->table($source['table'])
                ->selectRaw(sprintf(
                    'store_id, COUNT(*) AS device_count, SUM(CASE WHEN %s = 1 THEN 1 ELSE 0 END) AS online_device_count',
                    $source['online_column']
                ))
                ->groupBy('store_id')
                ->get();

            foreach ($rows as $row) {
                $storeId = (int) $row->store_id;
                $stats[$storeId] ??= ['device_count' => 0, 'online_device_count' => 0, 'offline_device_count' => 0];
                $stats[$storeId]['device_count'] += (int) $row->device_count;
                $stats[$storeId]['online_device_count'] += (int) $row->online_device_count;
            }
        }

        foreach ($stats as $storeId => $item) {
            $stats[$storeId]['offline_device_count'] = max(0, $item['device_count'] - $item['online_device_count']);
        }

        return $stats;
    }

    /**
     * @return array<int, float>
     */
    private function legacyRevenueByStore(): array
    {
        if (! $this->hasTable('hy_balance_detail')) {
            return [];
        }

        return $this->legacy()->table('hy_balance_detail')
            ->selectRaw('store_id, SUM(amount) AS aggregate_amount')
            ->where('store_id', '>', 0)
            ->groupBy('store_id')
            ->pluck('aggregate_amount', 'store_id')
            ->map(static fn (mixed $value): float => (float) $value)
            ->all();
    }

    /**
     * @return array<int, float>
     */
    private function legacyRevenueByFranchisee(): array
    {
        if (! $this->hasTable('hy_balance_detail')) {
            return [];
        }

        return $this->legacy()->table('hy_balance_detail')
            ->selectRaw('com_id, SUM(amount) AS aggregate_amount')
            ->where('com_id', '>', 0)
            ->groupBy('com_id')
            ->pluck('aggregate_amount', 'com_id')
            ->map(static fn (mixed $value): float => (float) $value)
            ->all();
    }

    /**
     * @return array<int, array{order_count_30d:int,refund_count_30d:int}>
     */
    private function legacyOrderSummaryByStore(): array
    {
        $summary = [];

        if ($this->hasTable('hy_order_game')) {
            $rows = $this->legacy()->table('hy_order_game')
                ->selectRaw('store_id, COUNT(*) AS order_count_30d, SUM(CASE WHEN refund_money > 0 THEN 1 ELSE 0 END) AS refund_count_30d')
                ->where('store_id', '>', 0)
                ->groupBy('store_id')
                ->get();

            foreach ($rows as $row) {
                $storeId = (int) $row->store_id;
                $summary[$storeId] ??= ['order_count_30d' => 0, 'refund_count_30d' => 0];
                $summary[$storeId]['order_count_30d'] += (int) $row->order_count_30d;
                $summary[$storeId]['refund_count_30d'] += (int) $row->refund_count_30d;
            }
        }

        if ($this->hasTable('hy_order_card')) {
            $rows = $this->legacy()->table('hy_order_card')
                ->selectRaw('store_id, COUNT(*) AS order_count_30d')
                ->where('store_id', '>', 0)
                ->groupBy('store_id')
                ->get();

            foreach ($rows as $row) {
                $storeId = (int) $row->store_id;
                $summary[$storeId] ??= ['order_count_30d' => 0, 'refund_count_30d' => 0];
                $summary[$storeId]['order_count_30d'] += (int) $row->order_count_30d;
            }
        }

        if ($this->hasTable('hy_order_recharge')) {
            $rows = $this->legacy()->table('hy_order_recharge')
                ->selectRaw('store_id, COUNT(*) AS order_count_30d')
                ->where('store_id', '>', 0)
                ->groupBy('store_id')
                ->get();

            foreach ($rows as $row) {
                $storeId = (int) $row->store_id;
                $summary[$storeId] ??= ['order_count_30d' => 0, 'refund_count_30d' => 0];
                $summary[$storeId]['order_count_30d'] += (int) $row->order_count_30d;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStoreRoomOverview(int $storeId): array
    {
        if (! $this->hasTable('hy_carport')) {
            return [
                'total_rooms' => 0,
                'enabled_rooms' => 0,
                'in_use_rooms' => 0,
                'idle_rooms' => 0,
                'wait_clean_rooms' => 0,
                'maintenance_rooms' => 0,
                'items' => [],
            ];
        }

        $rows = $this->legacy()->table('hy_carport as room')
            ->leftJoin('hy_carport_cate as cate', 'cate.id', '=', 'room.carport_cate_id')
            ->where('room.store_id', $storeId)
            ->orderBy('room.id')
            ->get([
                'room.id',
                'room.carport_name',
                'room.status',
                'room.state',
                'room.orders_id',
                'room.update_time',
                'cate.name as cate_name',
            ]);

        return [
            'total_rooms' => $rows->count(),
            'enabled_rooms' => $rows->where('status', 1)->count(),
            'in_use_rooms' => $rows->where('state', 1)->count(),
            'idle_rooms' => $rows->where('state', 0)->count(),
            'wait_clean_rooms' => 0,
            'maintenance_rooms' => $rows->where('status', 5)->count(),
            'items' => $rows->take(5)->map(function (object $row): array {
                $state = (int) $row->state === 1 ? 'IN_USE' : ((int) $row->status === 5 ? 'MAINTENANCE' : 'IDLE');

                return [
                    'id' => (int) $row->id,
                    'name' => (string) $row->carport_name,
                    'code' => 'ROOM-' . (int) $row->id,
                    'room_type_name' => $row->cate_name !== null ? (string) $row->cate_name : null,
                    'status' => (int) $row->status === 5 ? 'maintenance' : 'published',
                    'enabled_flag' => (int) $row->status === 1,
                    'current_state' => $state,
                    'current_state_text' => match ($state) {
                        'IN_USE' => '使用中',
                        'MAINTENANCE' => '维护中',
                        default => '空闲',
                    },
                    'current_order_id' => $row->orders_id !== null ? (int) $row->orders_id : null,
                    'last_changed_at' => $this->fromTimestamp($row->update_time),
                ];
            })->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStoreDeviceOverview(int $storeId): array
    {
        $items = collect();

        if ($this->hasTable('hy_store_device')) {
            $items = $items->merge(
                $this->legacy()->table('hy_store_device')
                    ->where('store_id', $storeId)
                    ->get()
                    ->map(fn (object $row): array => [
                        'id' => 'device-' . $row->id,
                        'device_no' => (string) ($row->device_sn ?: $row->lock_no ?: $row->id),
                        'name' => (string) ($row->name ?: '设备'),
                        'status' => (int) ($row->status ?? 0) === 1 ? 'active' : 'inactive',
                        'online_status' => (int) ($row->net_statu ?? 0) === 1 ? 'online' : 'offline',
                        'online_status_text' => (int) ($row->net_statu ?? 0) === 1 ? '在线' : '离线',
                        'device_type' => 'legacy-store-device',
                        'device_type_code' => 'legacy-store-device',
                        'current_room_id' => $row->carport_id !== null ? (int) $row->carport_id : null,
                    ])
            );
        }

        if ($this->hasTable('hy_store_monitor')) {
            $items = $items->merge(
                $this->legacy()->table('hy_store_monitor')
                    ->where('store_id', $storeId)
                    ->selectRaw('hy_store_monitor.*, online as net_statu')
                    ->get()
                    ->map(fn (object $row): array => [
                        'id' => 'monitor-' . $row->id,
                        'device_no' => (string) ($row->sn ?: $row->deviceSerial ?: $row->id),
                        'name' => (string) ($row->name ?: '监控'),
                        'status' => (int) ($row->status ?? 0) === 1 ? 'active' : 'inactive',
                        'online_status' => (int) ($row->net_statu ?? 0) === 1 ? 'online' : 'offline',
                        'online_status_text' => (int) ($row->net_statu ?? 0) === 1 ? '在线' : '离线',
                        'device_type' => 'legacy-monitor',
                        'device_type_code' => 'legacy-monitor',
                        'current_room_id' => null,
                    ])
            );
        }

        $onlineCount = $items->where('online_status', 'online')->count();

        return [
            'total_devices' => $items->count(),
            'online_devices' => $onlineCount,
            'offline_devices' => $items->count() - $onlineCount,
            'warning_devices' => $items->where('online_status', 'offline')->count(),
            'items' => $items->take(5)->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStorePriceOverview(int $storeId): array
    {
        if (! $this->hasTable('hy_card')) {
            return [
                'scope' => 'store',
                'version' => null,
                'effective_at' => null,
                'status' => 'legacy_preview',
                'summary' => '旧系统权益与价格数据已接入预览。',
                'matched_version' => null,
            ];
        }

        $cardCount = $this->legacy()->table('hy_card_store')->where('store_id', $storeId)->count();
        $latestCard = $this->legacy()->table('hy_card_store as cs')
            ->leftJoin('hy_card as c', 'c.id', '=', 'cs.card_id')
            ->where('cs.store_id', $storeId)
            ->orderByDesc('cs.id')
            ->first(['c.card_name', 'c.price', 'c.free_time', 'c.update_time']);

        return [
            'scope' => 'store',
            'version' => $latestCard !== null ? 'legacy-card-' . $storeId : null,
            'effective_at' => $latestCard !== null ? $this->fromTimestamp($latestCard->update_time) : null,
            'status' => 'legacy_preview',
            'summary' => $latestCard !== null
                ? sprintf('已关联 %d 个卡券配置，最新为 %s。', $cardCount, (string) $latestCard->card_name)
                : '当前门店暂无旧系统卡券配置。',
            'matched_version' => $latestCard !== null ? [
                'card_name' => (string) $latestCard->card_name,
                'price' => $this->decimal($latestCard->price ?? 0),
                'free_time' => (int) ($latestCard->free_time ?? 0),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStoreSevenDayMetrics(int $storeId): array
    {
        $since = CarbonImmutable::now()->subDays(6)->format('Y-m-d');
        $orders = $this->legacyOrderRows()
            ->where('store_id', $storeId)
            ->filter(fn (array $item): bool => substr((string) ($item['created_at'] ?? ''), 0, 10) >= $since);

        $store = $this->storeRows()->firstWhere('id', $storeId);
        $utilization = is_array($store) ? (float) ($store['room_utilization_rate'] ?? 0) : 0.0;

        return [
            'days' => 7,
            'order_count' => $orders->count(),
            'revenue_amount' => $this->decimal($orders->sum(fn (array $item): float => (float) $item['paid_amount'])),
            'room_utilization' => $this->ratePercent($utilization),
            'room_utilization_label' => '按当前房间使用中占比估算',
            'is_placeholder' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStoreExceptionOverview(int $storeId): array
    {
        $deviceOverview = $this->legacyStoreDeviceOverview($storeId);
        $orders = $this->legacyOrderRows()->where('store_id', $storeId);
        $lowUtil = $this->storeRows()->firstWhere('id', $storeId);
        $lowUtilCount = is_array($lowUtil) && (float) ($lowUtil['room_utilization_rate'] ?? 0) < 0.15 ? 1 : 0;

        return [
            'offline_devices' => [
                'count' => (int) $deviceOverview['offline_devices'],
                'is_placeholder' => false,
            ],
            'exception_orders' => [
                'count' => $orders->where('order_status', 'EXCEPTION')->count(),
                'is_placeholder' => false,
            ],
            'wait_clean_timeout' => [
                'count' => $lowUtilCount,
                'is_placeholder' => true,
            ],
            'items' => [
                [
                    'code' => 'offline_devices',
                    'label' => '离线设备',
                    'count' => (int) $deviceOverview['offline_devices'],
                    'is_placeholder' => false,
                ],
                [
                    'code' => 'exception_orders',
                    'label' => '异常订单',
                    'count' => $orders->where('order_status', 'EXCEPTION')->count(),
                    'is_placeholder' => false,
                ],
                [
                    'code' => 'wait_clean_timeout',
                    'label' => '低使用率提醒',
                    'count' => $lowUtilCount,
                    'is_placeholder' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function legacyStoreBusinessHours(int $storeId): array
    {
        $store = $this->legacy()->table('hy_store')->where('id', $storeId)->first();
        if ($store === null) {
            return [];
        }

        $start = $this->normalizeClock((string) ($store->qp_business_start ?: $store->tq_business_start ?: '00:00'));
        $end = $this->normalizeClock((string) ($store->qp_business_end ?: $store->tq_business_end ?: '23:59'));

        return [[
            'id' => 1,
            'store_id' => $storeId,
            'business_type' => 'general',
            'weekday' => null,
            'enabled' => true,
            'start_time' => $start,
            'end_time' => $end,
            'cross_day' => false,
        ]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function legacyStoreStatusLogs(int $storeId): array
    {
        $store = $this->legacy()->table('hy_store')->where('id', $storeId)->first();
        if ($store === null) {
            return [];
        }

        return [[
            'id' => 1,
            'store_id' => $storeId,
            'from_status' => (int) ($store->status ?? 0) === 2 ? 'draft' : 'draft',
            'from_status_text' => '待完善',
            'to_status' => (int) ($store->status ?? 0) === 2 ? 'active' : 'draft',
            'to_status_text' => (int) ($store->status ?? 0) === 2 ? '已启用' : '待完善',
            'reason' => '旧系统门店预览数据',
            'operator_id' => null,
            'operator_type' => 'legacy',
            'occurred_at' => $this->fromTimestamp($store->update_time ?: $store->create_time),
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyStoreBindings(int $storeId): array
    {
        $store = $this->legacy()->table('hy_store')->where('id', $storeId)->first();
        if ($store === null) {
            return [
                'total_bindings' => 0,
                'active_binding_count' => 0,
                'channels' => [],
                'items' => [],
            ];
        }

        $items = [];
        if (! empty($store->douyin_store_id)) {
            $items[] = [
                'id' => 1,
                'channel' => 'douyin',
                'business_type' => 'general',
                'binding_status' => 'active',
                'external_store_id' => (string) $store->douyin_store_id,
                'external_shop_id' => null,
                'external_org_id' => null,
                'bound_at' => $this->fromTimestamp($store->update_time),
                'unbound_at' => null,
            ];
        }
        if (! empty($store->mt_store_id)) {
            $items[] = [
                'id' => 2,
                'channel' => 'meituan',
                'business_type' => 'general',
                'binding_status' => 'active',
                'external_store_id' => (string) $store->mt_store_id,
                'external_shop_id' => null,
                'external_org_id' => null,
                'bound_at' => $this->fromTimestamp($store->update_time),
                'unbound_at' => null,
            ];
        }

        return [
            'total_bindings' => count($items),
            'active_binding_count' => count($items),
            'channels' => array_values(array_unique(array_map(static fn (array $item): string => $item['channel'], $items))),
            'items' => $items,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function legacyFranchiseeLogs(int $franchiseeId): array
    {
        if (! $this->hasTable('hy_com_log')) {
            return [];
        }

        return $this->legacy()->table('hy_com_log')
            ->where('com_id', $franchiseeId)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'id' => 'legacy-log-' . $row->id,
                'source' => 'legacy_com_log',
                'action' => (string) ($row->action ?: $row->method ?: 'legacy_action'),
                'operator_id' => $row->staff_id !== null ? (int) $row->staff_id : null,
                'operator_user_id' => $row->staff_id !== null ? (int) $row->staff_id : null,
                'before_snapshot' => null,
                'after_snapshot' => null,
                'remark' => $this->stringOrNull($row->msg ?: $row->url),
                'occurred_at' => $this->fromTimestamp($row->create_time),
            ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listSyntheticAlerts(): array
    {
        $today = CarbonImmutable::now()->format('Y-m-d');
        $alerts = [];

        foreach ($this->storeRows() as $store) {
            $health = $this->buildStoreHealthItem($store);

            if ((int) $store['offline_device_count'] > 0) {
                $alerts[] = $this->buildAlertPayload(
                    self::HEALTH_ALERT_OFFLINE + (int) $store['id'],
                    'device_offline_alert',
                    '设备离线预警',
                    'store',
                    (int) $store['id'],
                    (string) $store['name'],
                    (int) $store['id'],
                    (string) $store['name'],
                    (int) $store['offline_device_count'] >= 2 ? 'critical' : 'warning',
                    sprintf('门店有 %d 台设备离线。', (int) $store['offline_device_count']),
                    $today,
                    [
                        'offline_device_count' => $store['offline_device_count'],
                        'online_device_count' => $store['online_device_count'],
                        'jump_links' => [
                            'store_detail' => [
                                'name' => 'stores',
                                'query' => [
                                    'mode' => 'detail',
                                    'store_id' => $store['id'],
                                ],
                            ],
                        ],
                    ]
                );
            }

            if ((float) ($store['room_utilization_rate'] ?? 0) < 0.15) {
                $alerts[] = $this->buildAlertPayload(
                    self::HEALTH_ALERT_LOW_UTILIZATION + (int) $store['id'],
                    'low_room_utilization_reminder',
                    '低使用率提醒',
                    'store',
                    (int) $store['id'],
                    (string) $store['name'],
                    (int) $store['id'],
                    (string) $store['name'],
                    'warning',
                    sprintf('门店当前房间使用率约为 %s。', $this->ratePercent((float) $store['room_utilization_rate'])),
                    $today,
                    [
                        'utilization_rate' => $this->rate((float) $store['room_utilization_rate']),
                        'jump_links' => [
                            'store_detail' => [
                                'name' => 'stores',
                                'query' => [
                                    'mode' => 'detail',
                                    'store_id' => $store['id'],
                                ],
                            ],
                        ],
                    ]
                );
            }

            if ((float) $health['revenue_score'] <= 10.0) {
                $alerts[] = $this->buildAlertPayload(
                    self::HEALTH_ALERT_REVENUE_DROP + (int) $store['id'],
                    'revenue_drop_anomaly',
                    '营收异常预警',
                    'store',
                    (int) $store['id'],
                    (string) $store['name'],
                    (int) $store['id'],
                    (string) $store['name'],
                    (float) $health['revenue_score'] <= 6.0 ? 'critical' : 'warning',
                    sprintf('门店近 30 日营收表现偏弱，健康分营收项为 %s。', $health['revenue_score']),
                    $today,
                    [
                        'revenue_score' => $health['revenue_score'],
                        'jump_links' => [
                            'store_detail' => [
                                'name' => 'stores',
                                'query' => [
                                    'mode' => 'detail',
                                    'store_id' => $store['id'],
                                ],
                            ],
                            'orders' => [
                                'name' => 'orders',
                                'query' => [
                                    'store_id' => $store['id'],
                                    'source' => 'alert-center',
                                ],
                            ],
                        ],
                    ]
                );
            }
        }

        return $alerts;
    }

    /**
     * @param array<string, mixed> $store
     * @return array<string, mixed>
     */
    private function buildStoreHealthItem(array $store): array
    {
        $revenueScore = min(20.0, round(min(1.0, ((float) $store['cumulative_revenue']) / 5000.0) * 20, 1));
        $refundScore = (float) ($store['refund_count_30d'] ?? 0) > 0 ? 12.0 : 20.0;
        $deviceScore = round(min(20.0, max(0.0, (float) $store['device_online_rate'] * 20)), 1);
        $cleaningScore = 16.0;
        $utilizationScore = round(min(20.0, max(0.0, (float) $store['room_utilization_rate'] * 40)), 1);
        $total = round($revenueScore + $refundScore + $deviceScore + $cleaningScore + $utilizationScore, 1);

        return [
            'stat_date' => CarbonImmutable::now()->format('Y-m-d'),
            'store_id' => $store['id'],
            'store_name' => $store['name'],
            'franchisee_id' => $store['franchisee_id'],
            'franchisee_name' => $store['franchisee_name'],
            'total_score' => $total,
            'revenue_score' => $revenueScore,
            'refund_score' => $refundScore,
            'device_score' => $deviceScore,
            'cleaning_score' => $cleaningScore,
            'utilization_score' => $utilizationScore,
            'risk_level' => $total >= 80 ? 'healthy' : ($total >= 60 ? 'attention' : 'risk'),
            'payload_json' => [
                'source' => 'legacy_preview',
                'room_utilization_rate' => $this->rate((float) $store['room_utilization_rate']),
                'device_online_rate' => $this->rate((float) $store['device_online_rate']),
                'cumulative_revenue' => $store['cumulative_revenue'],
            ],
            'jump_links' => [
                'store_detail' => [
                    'name' => 'stores',
                    'query' => [
                        'mode' => 'detail',
                        'store_id' => $store['id'],
                    ],
                ],
                'franchisee_detail' => [
                    'name' => 'franchisee-detail',
                    'params' => [
                        'franchiseeId' => $store['franchisee_id'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function buildAlertPayload(
        int $id,
        string $ruleCode,
        string $ruleName,
        string $subjectType,
        int $subjectId,
        string $title,
        int $storeId,
        string $storeName,
        string $severity,
        string $summary,
        string $statDate,
        array $payload
    ): array {
        return [
            'id' => $id,
            'alert_key' => $ruleCode . ':' . $subjectType . ':' . $subjectId,
            'rule_code' => $ruleCode,
            'rule_name' => $ruleName,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'store_id' => $storeId,
            'store_name' => $storeName,
            'room_id' => null,
            'room_name' => null,
            'severity' => $severity,
            'status' => 'pending',
            'title' => $title,
            'summary' => $summary,
            'first_detected_at' => $statDate . ' 09:00:00',
            'last_detected_at' => $statDate . ' 09:00:00',
            'resolved_at' => null,
            'latest_stat_date' => $statDate,
            'payload_json' => $payload,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function legacyHotPeriods(): array
    {
        $buckets = [];

        foreach ($this->legacyOrderRows() as $item) {
            $time = (string) ($item['created_at'] ?? '');
            if ($time === '') {
                continue;
            }
            $hour = substr($time, 11, 2);
            $label = $hour . ':00-' . $hour . ':59';
            $buckets[$label] ??= ['label' => $label, 'order_count' => 0, 'revenue_amount' => '0.00', 'room_utilization_rate' => null];
            $buckets[$label]['order_count']++;
            $buckets[$label]['revenue_amount'] = $this->decimal((float) $buckets[$label]['revenue_amount'] + (float) $item['paid_amount']);
        }

        usort($buckets, static fn (array $left, array $right): int => $right['order_count'] <=> $left['order_count']);

        return array_slice($buckets, 0, 8);
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyDeviceSummary(): array
    {
        $deviceStats = $this->legacyStoreDeviceStats();
        $deviceCount = array_sum(array_column($deviceStats, 'device_count'));
        $onlineCount = array_sum(array_column($deviceStats, 'online_device_count'));
        $offlineCount = array_sum(array_column($deviceStats, 'offline_device_count'));

        return [
            'device_count' => $deviceCount,
            'online_device_count' => $onlineCount,
            'offline_device_count' => $offlineCount,
            'online_ratio' => $deviceCount > 0 ? $onlineCount / $deviceCount : 0.0,
            'device_online_rate' => $deviceCount > 0 ? number_format(($onlineCount / $deviceCount) * 100, 2, '.', '') : '0.00',
            'affected_store_count' => count(array_filter($deviceStats, static fn (array $item): bool => $item['offline_device_count'] > 0)),
        ];
    }

    private function mapLegacyGameOrderStatus(int $status): array
    {
        return match ($status) {
            0 => ['code' => 'PENDING_PAYMENT', 'text' => '待支付'],
            2 => ['code' => 'IN_PROGRESS', 'text' => '进行中'],
            4 => ['code' => 'COMPLETED', 'text' => '已完成'],
            default => ['code' => 'EXCEPTION', 'text' => '异常'],
        };
    }

    private function paymentStatusText(string $status): string
    {
        return match ($status) {
            'paid' => '已支付',
            'pending' => '处理中',
            'failed' => '支付失败',
            default => '未支付',
        };
    }

    private function legacyPayChannel(int $payType): string
    {
        return match ($payType) {
            1 => 'wechat',
            2 => 'balance',
            3 => 'cash',
            default => 'unknown',
        };
    }

    private function legacyPayChannelText(int $payType): string
    {
        return match ($payType) {
            1 => '微信支付',
            2 => '余额支付',
            3 => '现金',
            default => '未知渠道',
        };
    }

    private function hasTable(string $table): bool
    {
        return $this->legacy()->getSchemaBuilder()->hasTable($table);
    }

    private function legacy(): ConnectionInterface
    {
        return DB::connection('legacy_mysql');
    }

    private function fromTimestamp(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $timestamp = (int) $value;
        if ($timestamp <= 0) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp($timestamp, 'Asia/Shanghai')->format('Y-m-d H:i:s');
    }

    private function extractProvince(string $address): ?string
    {
        if ($address === '') {
            return null;
        }

        if (preg_match('/^(.{2,8}?(省|市|自治区))/u', $address, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function extractCity(string $address): ?string
    {
        if ($address === '') {
            return null;
        }

        if (preg_match('/(北京市|上海市|天津市|重庆市|[^省]+市)/u', $address, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function extractDistrict(string $address): ?string
    {
        if ($address === '') {
            return null;
        }

        if (preg_match('/([^市]+(区|县|镇))/u', $address, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function normalizeClock(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '00:00:00';
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed . ':00';
        }

        return '00:00:00';
    }

    private function rate(float $value): string
    {
        return number_format($value, 4, '.', '');
    }

    private function ratePercent(float $value): string
    {
        return number_format($value * 100, 2, '.', '');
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

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
