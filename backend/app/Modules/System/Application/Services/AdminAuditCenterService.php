<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use App\Modules\System\Domain\DTO\AdminAccountContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class AdminAuditCenterService
{
    private const CATEGORY_LABELS = [
        'admin_login' => '登录日志',
        'permission_change' => '权限变更',
        'finance_audit' => '财务审核',
        'room_state_change' => '房态修改',
        'device_control' => '设备控制',
        'coupon_rule_change' => '规则变更',
        'third_party_writeoff' => '第三方验券',
        'content_operation' => '内容发布',
        'order_operation' => '订单操作',
    ];

    private const MODULE_LABELS = [
        'merchant' => '商户',
        'permission' => '权限',
        'finance' => '财务',
        'room' => '房间',
        'device' => '设备',
        'marketing' => '营销',
        'third_party' => '第三方',
        'content' => '内容',
        'order' => '订单',
        'analysis' => '分析',
    ];

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters, AdminAccountContext $context): array
    {
        $logs = $this->listLogs($filters, $context);
        $exceptions = $this->listExceptions($filters, $context);

        $categorySummary = [];
        $levelSummary = ['info' => 0, 'warning' => 0, 'critical' => 0];
        $statusSummary = [];

        foreach ($logs['items'] as $item) {
            $category = (string) ($item['category'] ?? 'unknown');
            $level = (string) ($item['level'] ?? 'info');
            $status = (string) ($item['status'] ?? 'unknown');

            $categorySummary[$category] = ($categorySummary[$category] ?? 0) + 1;
            $levelSummary[$level] = ($levelSummary[$level] ?? 0) + 1;
            $statusSummary[$status] = ($statusSummary[$status] ?? 0) + 1;
        }

        return [
            'summary_cards' => [
                'log_total' => $logs['meta']['total'],
                'exception_total' => $exceptions['meta']['total'],
                'critical_total' => $levelSummary['critical'] ?? 0,
                'warning_total' => $levelSummary['warning'] ?? 0,
            ],
            'category_summary' => array_values(array_map(
                fn (string $code, int $count): array => [
                    'code' => $code,
                    'label' => self::CATEGORY_LABELS[$code] ?? $code,
                    'count' => $count,
                ],
                array_keys($categorySummary),
                array_values($categorySummary),
            )),
            'level_summary' => $levelSummary,
            'status_summary' => $statusSummary,
            'scope' => $context->dataScope->toArray(),
            'filters' => $this->normalizeFilters($filters),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listLogs(array $filters, AdminAccountContext $context): array
    {
        $filters = $this->normalizeFilters($filters);
        $union = $this->buildUnionQuery($context);

        $countQuery = DB::query()->fromSub($union, 'audit_logs');
        $this->applyOuterFilters($countQuery, $filters);
        $total = (int) $countQuery->count();

        $listQuery = DB::query()->fromSub($this->buildUnionQuery($context), 'audit_logs');
        $this->applyOuterFilters($listQuery, $filters);

        $items = $listQuery
            ->orderByDesc('occurred_at')
            ->orderByDesc('sort_id')
            ->forPage($filters['page'], $filters['page_size'])
            ->get()
            ->map(fn ($row): array => $this->mapLogRow((array) $row))
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'page' => $filters['page'],
                'page_size' => $filters['page_size'],
                'total' => $total,
                'total_pages' => (int) ceil($total / max(1, $filters['page_size'])),
            ],
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listExceptions(array $filters, AdminAccountContext $context): array
    {
        $filters = $this->normalizeFilters($filters);
        $items = [];

        if (Schema::hasTable('analysis_alert_events')) {
            $query = DB::table('analysis_alert_events');
            $this->applyDateRange($query, $filters, 'occurred_at');

            foreach ($query->orderByDesc('occurred_at')->limit(50)->get() as $row) {
                $items[] = [
                    'id' => 'analysis-'.$row->id,
                    'module' => 'analysis',
                    'module_label' => self::MODULE_LABELS['analysis'],
                    'level' => 'warning',
                    'status' => (string) $row->status,
                    'title' => '分析预警 '.$row->rule_code,
                    'summary' => '指标 '.$row->metric_code.'='.$row->metric_value,
                    'store_id' => null,
                    'store_name' => null,
                    'franchisee_id' => null,
                    'franchisee_name' => null,
                    'order_no' => null,
                    'occurred_at' => $this->toString($row->occurred_at),
                    'payload' => [
                        'rule_code' => (string) $row->rule_code,
                        'metric_code' => (string) $row->metric_code,
                        'metric_value' => (string) $row->metric_value,
                    ],
                ];
            }
        }

        if (Schema::hasTable('device_alert_work_items')) {
            $query = DB::table('device_alert_work_items')
                ->leftJoin('stores', 'stores.id', '=', 'device_alert_work_items.store_id')
                ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
                ->select([
                    'device_alert_work_items.*',
                    'stores.name as store_name',
                    'stores.franchisee_id as franchisee_id',
                    'franchisees.name as franchisee_name',
                ]);

            $this->applyScope($query, $context, 'device_alert_work_items.store_id', 'stores.franchisee_id');
            $this->applyDateRange($query, $filters, 'device_alert_work_items.last_seen_at');

            if ($filters['store_id'] !== null) {
                $query->where('device_alert_work_items.store_id', $filters['store_id']);
            }

            if ($filters['franchisee_id'] !== null) {
                $query->where('stores.franchisee_id', $filters['franchisee_id']);
            }

            if ($filters['status'] !== null) {
                $query->where('device_alert_work_items.status', $filters['status']);
            }

            foreach ($query->orderByDesc('device_alert_work_items.last_seen_at')->limit(50)->get() as $row) {
                $items[] = [
                    'id' => 'device-alert-'.$row->id,
                    'module' => 'device',
                    'module_label' => self::MODULE_LABELS['device'],
                    'level' => (string) ($row->alert_level ?: 'warning'),
                    'status' => (string) ($row->status ?: 'pending'),
                    'title' => '设备告警 '.($row->alert_code ?: 'unknown'),
                    'summary' => (string) ($row->summary ?: '待处理设备告警'),
                    'store_id' => $row->store_id ? (int) $row->store_id : null,
                    'store_name' => $this->toString($row->store_name),
                    'franchisee_id' => $row->franchisee_id ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $this->toString($row->franchisee_name),
                    'order_no' => null,
                    'occurred_at' => $this->toString($row->last_seen_at),
                    'payload' => $this->decodeJson($row->payload_json),
                ];
            }
        }

        usort(
            $items,
            static fn (array $a, array $b): int => strcmp((string) ($b['occurred_at'] ?? ''), (string) ($a['occurred_at'] ?? '')),
        );

        return [
            'items' => $items,
            'meta' => ['total' => count($items)],
            'filters' => $filters,
        ];
    }

    private function buildUnionQuery(AdminAccountContext $context): Builder
    {
        $queries = array_values(array_filter([
            $this->merchantLoginQuery($context),
            $this->merchantPermissionQuery($context),
            $this->withdrawQuery($context),
            $this->refundQuery(),
            $this->roomStateQuery($context),
            $this->deviceQuery($context),
            $this->configQuery($context),
            $this->thirdPartyQuery($context),
            $this->contentQuery(),
            $this->orderQuery($context),
        ]));

        if ($queries === []) {
            return DB::query()
                ->selectRaw("'0' as id, '' as category, '' as module, 'info' as level, 'unknown' as status, '' as title, null as summary, null as operator_type, null as operator_id, null as operator_name, null as franchisee_id, null as franchisee_name, null as store_id, null as store_name, null as order_no, null as object_type, null as object_id, null as before_snapshot, null as after_snapshot, null as payload, null as occurred_at, 0 as sort_id")
                ->whereRaw('1 = 0');
        }

        /** @var Builder $base */
        $base = array_shift($queries);
        foreach ($queries as $query) {
            $base->unionAll($query);
        }

        return $base;
    }

    private function merchantLoginQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('merchant_login_logs')) {
            return null;
        }

        $query = DB::table('merchant_login_logs')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_login_logs.selected_store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_login_logs.selected_franchisee_id')
            ->selectRaw("
                CAST(merchant_login_logs.id AS CHAR) as id,
                'admin_login' as category,
                'merchant' as module,
                CASE WHEN merchant_login_logs.successful = 1 THEN 'info' ELSE 'warning' END as level,
                CASE WHEN merchant_login_logs.successful = 1 THEN 'success' ELSE 'failed' END as status,
                CONCAT('商户登录 ', merchant_login_logs.account_input) as title,
                COALESCE(merchant_login_logs.failure_reason, merchant_login_logs.login_channel) as summary,
                'merchant_user' as operator_type,
                merchant_login_logs.merchant_user_id as operator_id,
                merchant_login_logs.account_input as operator_name,
                merchant_login_logs.selected_franchisee_id as franchisee_id,
                franchisees.name as franchisee_name,
                merchant_login_logs.selected_store_id as store_id,
                stores.name as store_name,
                NULL as order_no,
                'merchant_login_log' as object_type,
                merchant_login_logs.id as object_id,
                NULL as before_snapshot,
                JSON_OBJECT('successful', merchant_login_logs.successful, 'login_channel', merchant_login_logs.login_channel, 'request_ip', merchant_login_logs.request_ip, 'user_agent', merchant_login_logs.user_agent) as after_snapshot,
                NULL as payload,
                merchant_login_logs.occurred_at as occurred_at,
                merchant_login_logs.id as sort_id
            ");

        $this->applyScope($query, $context, 'merchant_login_logs.selected_store_id', 'merchant_login_logs.selected_franchisee_id');
        return $query;
    }

    private function merchantPermissionQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('merchant_permission_logs')) {
            return null;
        }

        $query = DB::table('merchant_permission_logs')
            ->leftJoin('merchant_user_store_scopes', 'merchant_user_store_scopes.merchant_user_id', '=', 'merchant_permission_logs.merchant_user_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_user_store_scopes.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_user_store_scopes.franchisee_id')
            ->selectRaw("
                CAST(merchant_permission_logs.id AS CHAR) as id,
                'permission_change' as category,
                'permission' as module,
                'warning' as level,
                'success' as status,
                CONCAT('权限变更 ', merchant_permission_logs.action) as title,
                CONCAT('legacy_auth=', COALESCE(merchant_permission_logs.legacy_auth_code, '-')) as summary,
                'admin' as operator_type,
                merchant_permission_logs.operator_user_id as operator_id,
                CONCAT('admin#', COALESCE(CAST(merchant_permission_logs.operator_user_id AS CHAR), '-')) as operator_name,
                merchant_user_store_scopes.franchisee_id as franchisee_id,
                franchisees.name as franchisee_name,
                merchant_user_store_scopes.store_id as store_id,
                stores.name as store_name,
                NULL as order_no,
                'merchant_permission_log' as object_type,
                merchant_permission_logs.id as object_id,
                NULL as before_snapshot,
                merchant_permission_logs.change_snapshot as after_snapshot,
                merchant_permission_logs.change_snapshot as payload,
                merchant_permission_logs.occurred_at as occurred_at,
                merchant_permission_logs.id as sort_id
            ")
            ->groupBy([
                'merchant_permission_logs.id',
                'merchant_permission_logs.action',
                'merchant_permission_logs.legacy_auth_code',
                'merchant_permission_logs.operator_user_id',
                'merchant_permission_logs.change_snapshot',
                'merchant_permission_logs.occurred_at',
                'merchant_user_store_scopes.franchisee_id',
                'franchisees.name',
                'merchant_user_store_scopes.store_id',
                'stores.name',
            ]);

        $this->applyScope($query, $context, 'merchant_user_store_scopes.store_id', 'merchant_user_store_scopes.franchisee_id');
        return $query;
    }

    private function withdrawQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('withdraw_operation_logs') || !Schema::hasTable('withdraw_requests')) {
            return null;
        }

        $query = DB::table('withdraw_operation_logs')
            ->leftJoin('withdraw_requests', 'withdraw_requests.id', '=', 'withdraw_operation_logs.withdraw_request_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'withdraw_requests.franchisee_id')
            ->selectRaw("
                CAST(withdraw_operation_logs.id AS CHAR) as id,
                'finance_audit' as category,
                'finance' as module,
                CASE WHEN withdraw_operation_logs.action = 'rejected' THEN 'warning' ELSE 'info' END as level,
                'success' as status,
                CONCAT('提现操作 ', withdraw_operation_logs.action) as title,
                COALESCE(withdraw_operation_logs.remark, withdraw_operation_logs.request_no) as summary,
                'admin' as operator_type,
                withdraw_operation_logs.operator_user_id as operator_id,
                CONCAT('admin#', COALESCE(CAST(withdraw_operation_logs.operator_user_id AS CHAR), '-')) as operator_name,
                withdraw_requests.franchisee_id as franchisee_id,
                franchisees.name as franchisee_name,
                NULL as store_id,
                NULL as store_name,
                withdraw_operation_logs.request_no as order_no,
                'withdraw_request' as object_type,
                withdraw_operation_logs.withdraw_request_id as object_id,
                withdraw_operation_logs.before_snapshot as before_snapshot,
                withdraw_operation_logs.after_snapshot as after_snapshot,
                NULL as payload,
                withdraw_operation_logs.occurred_at as occurred_at,
                withdraw_operation_logs.id as sort_id
            ");

        if ($context->dataScope->level->value !== 'platform' && $context->dataScope->franchiseeIds !== []) {
            $query->whereIn('withdraw_requests.franchisee_id', $context->dataScope->franchiseeIds);
        }

        return $query;
    }

    private function refundQuery(): ?Builder
    {
        if (!Schema::hasTable('refund_operation_logs')) {
            return null;
        }

        return DB::table('refund_operation_logs')
            ->selectRaw("
                CAST(refund_operation_logs.id AS CHAR) as id,
                'finance_audit' as category,
                'finance' as module,
                CASE WHEN refund_operation_logs.operation_type LIKE '%fail%' THEN 'warning' ELSE 'info' END as level,
                'success' as status,
                CONCAT('退款操作 ', refund_operation_logs.operation_type) as title,
                COALESCE(refund_operation_logs.remark, refund_operation_logs.refund_no) as summary,
                refund_operation_logs.operator_type as operator_type,
                refund_operation_logs.operator_id as operator_id,
                CONCAT(refund_operation_logs.operator_type, '#', COALESCE(CAST(refund_operation_logs.operator_id AS CHAR), '-')) as operator_name,
                NULL as franchisee_id,
                NULL as franchisee_name,
                NULL as store_id,
                NULL as store_name,
                refund_operation_logs.refund_no as order_no,
                'refund' as object_type,
                refund_operation_logs.id as object_id,
                NULL as before_snapshot,
                NULL as after_snapshot,
                refund_operation_logs.payload as payload,
                refund_operation_logs.created_at as occurred_at,
                refund_operation_logs.id as sort_id
            ");
    }

    private function roomStateQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('room_state_logs')) {
            return null;
        }

        $query = DB::table('room_state_logs')
            ->leftJoin('stores', 'stores.id', '=', 'room_state_logs.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->selectRaw("
                CAST(room_state_logs.id AS CHAR) as id,
                'room_state_change' as category,
                'room' as module,
                CASE WHEN room_state_logs.action_type = 'manual' THEN 'warning' ELSE 'info' END as level,
                'success' as status,
                CONCAT('房态变更 ', room_state_logs.from_status, ' -> ', room_state_logs.to_status) as title,
                COALESCE(room_state_logs.reason, room_state_logs.action) as summary,
                room_state_logs.operator_type as operator_type,
                room_state_logs.operator_id as operator_id,
                CONCAT(room_state_logs.operator_type, '#', COALESCE(CAST(room_state_logs.operator_id AS CHAR), '-')) as operator_name,
                stores.franchisee_id as franchisee_id,
                franchises.name as franchisee_name,
                room_state_logs.store_id as store_id,
                stores.name as store_name,
                NULL as order_no,
                'room' as object_type,
                room_state_logs.room_id as object_id,
                JSON_OBJECT('from_status', room_state_logs.from_status, 'state_version', room_state_logs.state_version) as before_snapshot,
                JSON_OBJECT('to_status', room_state_logs.to_status, 'action', room_state_logs.action) as after_snapshot,
                room_state_logs.context as payload,
                room_state_logs.occurred_at as occurred_at,
                room_state_logs.id as sort_id
            ")
            ->leftJoin('franchisees as franchises', 'franchises.id', '=', 'stores.franchisee_id');

        $this->applyScope($query, $context, 'room_state_logs.store_id', 'stores.franchisee_id');
        return $query;
    }

    private function deviceQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('device_operation_logs')) {
            return null;
        }

        $query = DB::table('device_operation_logs')
            ->leftJoin('stores', 'stores.id', '=', 'device_operation_logs.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->selectRaw("
                CAST(device_operation_logs.id AS CHAR) as id,
                'device_control' as category,
                'device' as module,
                CASE WHEN device_operation_logs.status IN ('failed', 'timeout') THEN 'critical' ELSE 'info' END as level,
                device_operation_logs.status as status,
                CONCAT('设备动作 ', device_operation_logs.action_code) as title,
                COALESCE(device_operation_logs.note, device_operation_logs.command_no) as summary,
                device_operation_logs.operator_type as operator_type,
                device_operation_logs.operator_id as operator_id,
                device_operation_logs.operator_name as operator_name,
                stores.franchisee_id as franchisee_id,
                franchisees.name as franchisee_name,
                device_operation_logs.store_id as store_id,
                stores.name as store_name,
                NULL as order_no,
                COALESCE(device_operation_logs.target_type, 'device') as object_type,
                COALESCE(device_operation_logs.target_id, device_operation_logs.device_id) as object_id,
                NULL as before_snapshot,
                NULL as after_snapshot,
                device_operation_logs.payload_json as payload,
                device_operation_logs.occurred_at as occurred_at,
                device_operation_logs.id as sort_id
            ");

        $this->applyScope($query, $context, 'device_operation_logs.store_id', 'stores.franchisee_id');
        return $query;
    }

    private function configQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('config_change_logs')) {
            return null;
        }

        $query = DB::table('config_change_logs')
            ->leftJoin('stores', function ($join): void {
                $join->on('stores.id', '=', 'config_change_logs.scope_id')
                    ->where('config_change_logs.scope_type', '=', 'store');
            })
            ->leftJoin('franchisees as franchisee_scope', function ($join): void {
                $join->on('franchisee_scope.id', '=', 'config_change_logs.scope_id')
                    ->where('config_change_logs.scope_type', '=', 'franchisee');
            })
            ->leftJoin('franchisees as franchisee_store', 'franchisee_store.id', '=', 'stores.franchisee_id')
            ->selectRaw("
                CAST(config_change_logs.id AS CHAR) as id,
                'coupon_rule_change' as category,
                'marketing' as module,
                'warning' as level,
                'success' as status,
                CONCAT('配置变更 ', config_change_logs.config_type, '/', config_change_logs.change_action) as title,
                config_change_logs.version_no as summary,
                config_change_logs.operator_type as operator_type,
                config_change_logs.operator_id as operator_id,
                CONCAT(config_change_logs.operator_type, '#', COALESCE(CAST(config_change_logs.operator_id AS CHAR), '-')) as operator_name,
                CASE WHEN config_change_logs.scope_type = 'franchisee' THEN config_change_logs.scope_id ELSE stores.franchisee_id END as franchisee_id,
                CASE WHEN config_change_logs.scope_type = 'franchisee' THEN franchisee_scope.name ELSE franchisee_store.name END as franchisee_name,
                CASE WHEN config_change_logs.scope_type = 'store' THEN config_change_logs.scope_id ELSE NULL END as store_id,
                stores.name as store_name,
                NULL as order_no,
                'config_version' as object_type,
                config_change_logs.id as object_id,
                config_change_logs.before_payload as before_snapshot,
                config_change_logs.after_payload as after_snapshot,
                JSON_OBJECT('trace_id', config_change_logs.trace_id) as payload,
                config_change_logs.created_at as occurred_at,
                config_change_logs.id as sort_id
            ");

        if ($context->dataScope->level->value !== 'platform') {
            $query->where(function (Builder $builder) use ($context): void {
                if ($context->dataScope->storeIds !== []) {
                    $builder->whereIn('stores.id', $context->dataScope->storeIds);
                }

                if ($context->dataScope->franchiseeIds !== []) {
                    $builder
                        ->orWhereIn('franchisee_scope.id', $context->dataScope->franchiseeIds)
                        ->orWhereIn('franchisee_store.id', $context->dataScope->franchiseeIds);
                }
            });
        }

        return $query;
    }

    private function thirdPartyQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('third_party_coupon_logs')) {
            return null;
        }

        $query = DB::table('third_party_coupon_logs')
            ->leftJoin('stores', 'stores.id', '=', 'third_party_coupon_logs.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->selectRaw("
                CAST(third_party_coupon_logs.id AS CHAR) as id,
                'third_party_writeoff' as category,
                'third_party' as module,
                CASE WHEN third_party_coupon_logs.successful = 1 THEN 'info' ELSE 'critical' END as level,
                third_party_coupon_logs.status as status,
                CONCAT('验券 ', third_party_coupon_logs.channel_type, '/', third_party_coupon_logs.action_type) as title,
                COALESCE(third_party_coupon_logs.message, third_party_coupon_logs.voucher_code) as summary,
                'channel' as operator_type,
                NULL as operator_id,
                third_party_coupon_logs.channel_type as operator_name,
                stores.franchisee_id as franchisee_id,
                franchisees.name as franchisee_name,
                third_party_coupon_logs.store_id as store_id,
                stores.name as store_name,
                third_party_coupon_logs.request_no as order_no,
                'third_party_coupon_log' as object_type,
                third_party_coupon_logs.id as object_id,
                third_party_coupon_logs.raw_request as before_snapshot,
                third_party_coupon_logs.raw_response as after_snapshot,
                third_party_coupon_logs.raw_response as payload,
                third_party_coupon_logs.occurred_at as occurred_at,
                third_party_coupon_logs.id as sort_id
            ");

        $this->applyScope($query, $context, 'third_party_coupon_logs.store_id', 'stores.franchisee_id');
        return $query;
    }

    private function contentQuery(): ?Builder
    {
        if (!Schema::hasTable('content_operation_logs')) {
            return null;
        }

        return DB::table('content_operation_logs')
            ->selectRaw("
                CAST(content_operation_logs.id AS CHAR) as id,
                'content_operation' as category,
                'content' as module,
                'info' as level,
                'success' as status,
                CONCAT('内容操作 ', content_operation_logs.action) as title,
                COALESCE(content_operation_logs.remark, CONCAT('内容ID ', content_operation_logs.content_item_id)) as summary,
                'admin' as operator_type,
                content_operation_logs.operator_id as operator_id,
                content_operation_logs.operator_name as operator_name,
                NULL as franchisee_id,
                NULL as franchisee_name,
                NULL as store_id,
                NULL as store_name,
                NULL as order_no,
                'content_item' as object_type,
                content_operation_logs.content_item_id as object_id,
                content_operation_logs.before_payload as before_snapshot,
                content_operation_logs.after_payload as after_snapshot,
                JSON_OBJECT('operator_role', content_operation_logs.operator_role) as payload,
                content_operation_logs.occurred_at as occurred_at,
                content_operation_logs.id as sort_id
            ");
    }

    private function orderQuery(AdminAccountContext $context): ?Builder
    {
        if (!Schema::hasTable('order_operation_logs') || !Schema::hasTable('orders')) {
            return null;
        }

        $query = DB::table('order_operation_logs')
            ->leftJoin('orders', 'orders.order_no', '=', 'order_operation_logs.order_no')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->selectRaw("
                CAST(order_operation_logs.id AS CHAR) as id,
                'order_operation' as category,
                'order' as module,
                CASE WHEN order_operation_logs.operation_type LIKE '%exception%' THEN 'warning' ELSE 'info' END as level,
                'success' as status,
                CONCAT('订单操作 ', order_operation_logs.operation_type) as title,
                order_operation_logs.order_no as summary,
                order_operation_logs.operator_type as operator_type,
                order_operation_logs.operator_id as operator_id,
                CONCAT(order_operation_logs.operator_type, '#', COALESCE(CAST(order_operation_logs.operator_id AS CHAR), '-')) as operator_name,
                stores.franchisee_id as franchisee_id,
                franchises.name as franchisee_name,
                orders.store_id as store_id,
                stores.name as store_name,
                order_operation_logs.order_no as order_no,
                'order' as object_type,
                orders.id as object_id,
                NULL as before_snapshot,
                order_operation_logs.meta as after_snapshot,
                order_operation_logs.payload as payload,
                order_operation_logs.occurred_at as occurred_at,
                order_operation_logs.id as sort_id
            ")
            ->leftJoin('franchisees as franchises', 'franchises.id', '=', 'stores.franchisee_id');

        $this->applyScope($query, $context, 'orders.store_id', 'stores.franchisee_id');
        return $query;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyOuterFilters(Builder $query, array $filters): void
    {
        foreach (['category', 'module', 'level', 'status'] as $field) {
            if ($filters[$field] !== null) {
                $query->where($field, $filters[$field]);
            }
        }

        if ($filters['franchisee_id'] !== null) {
            $query->where('franchisee_id', $filters['franchisee_id']);
        }

        if ($filters['store_id'] !== null) {
            $query->where('store_id', $filters['store_id']);
        }

        if ($filters['order_no'] !== null) {
            $query->where('order_no', 'like', '%'.$filters['order_no'].'%');
        }

        if ($filters['operator_keyword'] !== null) {
            $query->where(function (Builder $builder) use ($filters): void {
                $builder
                    ->where('operator_name', 'like', '%'.$filters['operator_keyword'].'%')
                    ->orWhere('operator_type', 'like', '%'.$filters['operator_keyword'].'%')
                    ->orWhere('operator_id', $filters['operator_keyword']);
            });
        }

        if ($filters['keyword'] !== null) {
            $query->where(function (Builder $builder) use ($filters): void {
                $builder
                    ->where('title', 'like', '%'.$filters['keyword'].'%')
                    ->orWhere('summary', 'like', '%'.$filters['keyword'].'%')
                    ->orWhere('store_name', 'like', '%'.$filters['keyword'].'%')
                    ->orWhere('franchisee_name', 'like', '%'.$filters['keyword'].'%')
                    ->orWhere('order_no', 'like', '%'.$filters['keyword'].'%');
            });
        }

        $this->applyDateRange($query, $filters, 'occurred_at');
    }

    private function applyScope(Builder $query, AdminAccountContext $context, string $storeColumn, string $franchiseeColumn): void
    {
        if ($context->dataScope->level->value === 'platform') {
            return;
        }

        $query->where(function (Builder $builder) use ($context, $storeColumn, $franchiseeColumn): void {
            if ($context->dataScope->storeIds !== []) {
                $builder->whereIn($storeColumn, $context->dataScope->storeIds);
            }

            if ($context->dataScope->franchiseeIds !== []) {
                $builder->orWhereIn($franchiseeColumn, $context->dataScope->franchiseeIds);
            }
        });
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyDateRange(Builder $query, array $filters, string $column): void
    {
        if (($filters['date_from'] ?? null) !== null) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }

        if (($filters['date_to'] ?? null) !== null) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        return [
            'category' => $this->nullableString($filters['category'] ?? null),
            'module' => $this->nullableString($filters['module'] ?? null),
            'level' => $this->nullableString($filters['level'] ?? null),
            'status' => $this->nullableString($filters['status'] ?? null),
            'franchisee_id' => $this->nullableInt($filters['franchisee_id'] ?? null),
            'store_id' => $this->nullableInt($filters['store_id'] ?? null),
            'keyword' => $this->nullableString($filters['keyword'] ?? null),
            'order_no' => $this->nullableString($filters['order_no'] ?? null),
            'operator_keyword' => $this->nullableString($filters['operator_keyword'] ?? null),
            'date_from' => $this->nullableString($filters['date_from'] ?? null),
            'date_to' => $this->nullableString($filters['date_to'] ?? null),
            'page' => max(1, (int) ($filters['page'] ?? 1)),
            'page_size' => min(100, max(1, (int) ($filters['page_size'] ?? 20))),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapLogRow(array $row): array
    {
        $category = (string) ($row['category'] ?? '');
        $module = (string) ($row['module'] ?? '');

        return [
            'id' => (string) ($row['id'] ?? ''),
            'category' => $category,
            'category_label' => self::CATEGORY_LABELS[$category] ?? $category,
            'module' => $module,
            'module_label' => self::MODULE_LABELS[$module] ?? $module,
            'level' => (string) ($row['level'] ?? 'info'),
            'status' => (string) ($row['status'] ?? 'unknown'),
            'title' => (string) ($row['title'] ?? ''),
            'summary' => $this->toString($row['summary'] ?? null),
            'operator_type' => $this->toString($row['operator_type'] ?? null),
            'operator_id' => $this->nullableInt($row['operator_id'] ?? null),
            'operator_name' => $this->toString($row['operator_name'] ?? null),
            'franchisee_id' => $this->nullableInt($row['franchisee_id'] ?? null),
            'franchisee_name' => $this->toString($row['franchisee_name'] ?? null),
            'store_id' => $this->nullableInt($row['store_id'] ?? null),
            'store_name' => $this->toString($row['store_name'] ?? null),
            'order_no' => $this->toString($row['order_no'] ?? null),
            'object_type' => $this->toString($row['object_type'] ?? null),
            'object_id' => $this->toString($row['object_id'] ?? null),
            'before_snapshot' => $this->decodeJson($row['before_snapshot'] ?? null),
            'after_snapshot' => $this->decodeJson($row['after_snapshot'] ?? null),
            'payload' => $this->decodeJson($row['payload'] ?? null),
            'occurred_at' => $this->toString($row['occurred_at'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $decoded = json_decode($encoded ?: 'null', true);
            return is_array($decoded) ? $decoded : null;
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);
        return $string === '' ? null : $string;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $number = (int) $value;
        return $number > 0 ? $number : null;
    }

    private function toString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if (is_object($value) && method_exists($value, '__toString')) {
            return (string) $value;
        }

        return null;
    }
}
