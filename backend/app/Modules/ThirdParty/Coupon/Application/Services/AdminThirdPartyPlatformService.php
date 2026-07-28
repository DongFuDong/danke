<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Application\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminThirdPartyPlatformService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        $authorizations = $this->authorizations($filters)['items'];
        $storeMappings = $this->storeMappings($filters)['items'];
        $productMappings = $this->productMappings($filters)['items'];
        $writeoffLogs = $this->queryWriteoffLogs($filters, min($this->pageSize($filters), 20), 1);
        $exceptions = $this->exceptions($filters)['items'];

        $authorizedCount = count(array_filter(
            $authorizations,
            static fn (array $item): bool => in_array($item['authorization_status'], ['authorized', 'degraded'], true)
        ));

        $writeoffSuccessCount = count(array_filter(
            $writeoffLogs['items'],
            static fn (array $item): bool => $item['successful'] === true
        ));

        $writeoffAmount = $this->writeoffAmountSummary($filters);

        return [
            'summary_cards' => [
                'channel_total' => count($authorizations),
                'authorized_channel_total' => $authorizedCount,
                'store_mapping_total' => count($storeMappings),
                'product_mapping_total' => count($productMappings),
                'writeoff_total' => $writeoffLogs['meta']['total'],
                'writeoff_success_total' => $writeoffSuccessCount,
                'writeoff_failed_total' => max(0, $writeoffLogs['meta']['total'] - $writeoffSuccessCount),
                'exception_total' => count($exceptions),
                'writeoff_amount' => $writeoffAmount['writeoff_amount'],
            ],
            'channel_cards' => $authorizations,
            'recent_failures' => array_values(array_filter(
                $writeoffLogs['items'],
                static fn (array $item): bool => $item['successful'] === false
            )),
            'reconciliation_summary' => $writeoffAmount,
            'action_notes' => [
                '授权状态优先来自门店第三方绑定；若 payload 中带 token/过期时间，会额外推导 token 状态。',
                '商品映射统一来自 benefit_templates.rule_snapshot.third_party_mapping，避免页面再拼旧字段。',
                '核销金额口径来自订单金额快照 benefit_writeoff_amount，只做展示，不并入渠道实付金额。',
                '刷新 token、校验映射、重试验券当前为后台预留入口，便于联调时统一接入真实渠道能力。',
            ],
            'filters' => $this->normalizeFilters($filters),
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function authorizations(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $bindings = $this->bindingRows($filters);
        $productMappings = $this->productMappingRows($filters);
        $logs = $this->writeoffLogRows($filters);
        $channels = $this->collectChannels($filters, $bindings, $productMappings, $logs);

        $items = [];
        foreach ($channels as $channel) {
            $channelBindings = $bindings->filter(static fn (array $item): bool => $item['channel'] === $channel)->values();
            $channelMappings = $productMappings->filter(static fn (array $item): bool => $item['channel_type'] === $channel)->values();
            $channelLogs = $logs->filter(static fn (array $item): bool => $item['channel_type'] === $channel)->values();

            $bindingStatuses = $channelBindings->pluck('binding_status')->filter()->unique()->values()->all();
            $activeBindingCount = $channelBindings->where('binding_status', 'active')->count();
            $latestBinding = $this->maxDateTimeString($channelBindings->pluck('updated_at')->all(), $channelBindings->pluck('bound_at')->all());
            $latestLog = $this->maxDateTimeString($channelLogs->pluck('occurred_at')->all(), $channelLogs->pluck('created_at')->all());
            $latestFailedLog = $channelLogs->filter(static fn (array $item): bool => $item['successful'] === false)->first();

            [$tokenStatus, $tokenExpiresAt] = $this->deriveChannelTokenStatus($channelBindings);
            $authorizationStatus = $this->deriveAuthorizationStatus(
                $activeBindingCount,
                $channelMappings->count(),
                $tokenStatus,
                $latestFailedLog,
            );

            $items[] = [
                'channel' => $channel,
                'channel_label' => $this->channelLabel($channel),
                'authorization_status' => $authorizationStatus,
                'authorization_status_text' => $this->authorizationStatusText($authorizationStatus),
                'token_status' => $tokenStatus,
                'token_status_text' => $this->tokenStatusText($tokenStatus),
                'token_expires_at' => $tokenExpiresAt,
                'binding_store_count' => $channelBindings->pluck('store_id')->unique()->count(),
                'active_binding_count' => $activeBindingCount,
                'binding_statuses' => $bindingStatuses,
                'mapped_product_count' => $channelMappings->count(),
                'recent_writeoff_count' => $channelLogs->count(),
                'recent_success_count' => $channelLogs->where('successful', true)->count(),
                'recent_failed_count' => $channelLogs->where('successful', false)->count(),
                'updated_at' => $this->maxDateTimeString([$latestBinding, $latestLog]),
                'last_error_message' => $latestFailedLog['message'] ?? null,
                'latest_log_at' => $latestLog,
                'latest_binding_at' => $latestBinding,
                'available_actions' => ['refresh_token', 'revalidate_mappings'],
            ];
        }

        return [
            'items' => array_values($items),
            'total' => count($items),
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function storeMappings(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $bindings = $this->bindingRows($filters)
            ->filter(function (array $item) use ($filters): bool {
                if ($filters['binding_status'] !== null && $item['binding_status'] !== $filters['binding_status']) {
                    return false;
                }

                if ($filters['keyword'] === null) {
                    return true;
                }

                $keyword = mb_strtolower($filters['keyword']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['store_name'] ?? '',
                    $item['franchisee_name'] ?? '',
                    $item['external_store_id'] ?? '',
                    $item['external_shop_id'] ?? '',
                    $item['external_org_id'] ?? '',
                ])));

                return str_contains($haystack, $keyword);
            })
            ->values();

        $items = $bindings->map(function (array $item): array {
            [$tokenStatus, $tokenExpiresAt] = $this->deriveBindingTokenStatus($item['payload']);

            return [
                'id' => $item['id'],
                'store_id' => $item['store_id'],
                'store_name' => $item['store_name'],
                'franchisee_name' => $item['franchisee_name'],
                'channel' => $item['channel'],
                'channel_label' => $this->channelLabel($item['channel']),
                'business_type' => $item['business_type'],
                'binding_status' => $item['binding_status'],
                'binding_status_text' => $this->bindingStatusText($item['binding_status']),
                'external_store_id' => $item['external_store_id'],
                'external_shop_id' => $item['external_shop_id'],
                'external_org_id' => $item['external_org_id'],
                'token_status' => $tokenStatus,
                'token_status_text' => $this->tokenStatusText($tokenStatus),
                'token_expires_at' => $tokenExpiresAt,
                'payload_digest' => $this->payloadDigest($item['payload']),
                'bound_at' => $item['bound_at'],
                'updated_at' => $item['updated_at'],
            ];
        })->values()->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function productMappings(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $items = $this->productMappingRows($filters)
            ->filter(function (array $item) use ($filters): bool {
                if ($filters['keyword'] === null) {
                    return true;
                }

                $keyword = mb_strtolower($filters['keyword']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['template_no'],
                    $item['template_name'],
                    $item['external_product_id'],
                    $item['external_sku_id'],
                    implode(',', $item['mapped_goods_codes']),
                    implode(',', $item['mapped_store_names']),
                ])));

                return str_contains($haystack, $keyword);
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function writeoffLogs(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $pageSize = $this->pageSize($filters);
        $page = $this->page($filters);

        return $this->queryWriteoffLogs($filters, $pageSize, $page);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function exceptions(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $bindings = $this->bindingRows($filters);
        $productMappings = $this->productMappingRows($filters);
        $logs = $this->writeoffLogRows($filters);
        $mappingIndex = $this->buildMappingIndex($productMappings);

        $buckets = [];

        foreach ($logs as $log) {
            $category = $this->classifyExceptionCategory($log, $mappingIndex);
            if ($category['code'] === 'healthy') {
                continue;
            }

            $key = $category['code'].'::'.$log['channel_type'];
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'category_code' => $category['code'],
                    'category_text' => $category['text'],
                    'severity' => $category['severity'],
                    'channel' => $log['channel_type'],
                    'channel_label' => $this->channelLabel($log['channel_type']),
                    'count' => 0,
                    'sample_log_no' => $log['log_no'],
                    'sample_request_no' => $log['request_no'],
                    'sample_message' => $log['message'],
                    'suggested_action' => $category['suggested_action'],
                    'latest_occurred_at' => $log['occurred_at'] ?? $log['created_at'],
                ];
            }

            $buckets[$key]['count']++;
            $buckets[$key]['latest_occurred_at'] = $this->maxDateTimeString([
                $buckets[$key]['latest_occurred_at'],
                $log['occurred_at'] ?? $log['created_at'],
            ]);
        }

        $channelsToCheck = array_values(array_unique(array_merge(
            $bindings->pluck('channel')->map(static fn (mixed $item): string => (string) $item)->all(),
            $logs->pluck('channel_type')->map(static fn (mixed $item): string => (string) $item)->all(),
        )));

        foreach ($channelsToCheck as $channel) {
            $channelMappings = $mappingIndex[$channel] ?? [];
            if ($channelMappings === []) {
                $key = 'mapping_missing::'.$channel;
                $buckets[$key] = [
                    'category_code' => 'mapping_missing',
                    'category_text' => '缺少商品映射',
                    'severity' => 'warning',
                    'channel' => $channel,
                    'channel_label' => $this->channelLabel($channel),
                    'count' => 1,
                    'sample_log_no' => null,
                    'sample_request_no' => null,
                    'sample_message' => '当前渠道存在门店绑定或核销行为，但没有找到 benefit template 商品映射。',
                    'suggested_action' => '先补齐 third_party_mapping，再发起映射校验。',
                    'latest_occurred_at' => now()->toDateTimeString(),
                ];
            }
        }

        $items = array_values($buckets);
        usort($items, function (array $left, array $right): int {
            $severityOrder = ['critical' => 0, 'warning' => 1, 'info' => 2];
            $leftOrder = $severityOrder[$left['severity']] ?? 99;
            $rightOrder = $severityOrder[$right['severity']] ?? 99;

            if ($leftOrder !== $rightOrder) {
                return $leftOrder <=> $rightOrder;
            }

            return strcmp((string) ($right['latest_occurred_at'] ?? ''), (string) ($left['latest_occurred_at'] ?? ''));
        });

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function refreshToken(string $channel): array
    {
        $items = $this->authorizations(['channel_type' => $channel])['items'];
        $authorization = $items[0] ?? null;

        return [
            'channel' => $channel,
            'channel_label' => $this->channelLabel($channel),
            'action' => 'refresh_token',
            'status' => 'reserved',
            'message' => '已保留刷新 token 入口。当前版本先返回渠道状态摘要，待接入真实 SDK / 回调后可直接落执行链路。',
            'authorization' => $authorization,
            'next_step' => '如需真实执行，请在对应渠道 gateway 中补齐 token 刷新实现。',
            'triggered_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function revalidateMappings(string $channel): array
    {
        $storeMappings = $this->storeMappings(['channel_type' => $channel])['items'];
        $productMappings = $this->productMappings(['channel_type' => $channel])['items'];
        $exceptions = $this->exceptions(['channel_type' => $channel])['items'];

        return [
            'channel' => $channel,
            'channel_label' => $this->channelLabel($channel),
            'action' => 'revalidate_mappings',
            'status' => 'completed',
            'message' => '映射校验已完成，返回当前门店绑定、商品映射和异常摘要。',
            'summary' => [
                'store_mapping_total' => count($storeMappings),
                'product_mapping_total' => count($productMappings),
                'exception_total' => count($exceptions),
            ],
            'exceptions' => $exceptions,
            'triggered_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retryWriteoff(string $logNo): array
    {
        $record = DB::table('third_party_coupon_logs')->where('log_no', $logNo)->first();

        if ($record === null) {
            throw new \RuntimeException('未找到对应的验券日志。');
        }

        return [
            'log_no' => (string) $record->log_no,
            'channel' => (string) $record->channel_type,
            'channel_label' => $this->channelLabel((string) $record->channel_type),
            'action' => 'retry_writeoff',
            'status' => 'reserved',
            'message' => '已保留重试验券入口。当前版本返回原始日志快照，方便联调时按 log_no 精确补接渠道重试。',
            'payload_preview' => [
                'request_no' => (string) $record->request_no,
                'voucher_code' => (string) $record->voucher_code,
                'verify_id' => $record->verify_id !== null ? (string) $record->verify_id : null,
                'store_id' => (int) $record->store_id,
            ],
            'triggered_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function queryWriteoffLogs(array $filters, int $pageSize, int $page): array
    {
        $filters = $this->normalizeFilters($filters);
        $productMappings = $this->productMappingRows($filters);
        $mappingIndex = $this->buildMappingIndex($productMappings);

        $rows = $this->writeoffLogRows($filters)
            ->filter(function (array $item) use ($filters): bool {
                if ($filters['successful'] !== null && $item['successful'] !== $filters['successful']) {
                    return false;
                }

                if ($filters['action_type'] !== null && $item['action_type'] !== $filters['action_type']) {
                    return false;
                }

                if ($filters['keyword'] === null) {
                    return true;
                }

                $keyword = mb_strtolower($filters['keyword']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['log_no'],
                    $item['request_no'],
                    $item['voucher_code'],
                    $item['verify_id'] ?? '',
                    $item['message'] ?? '',
                    $item['store_name'] ?? '',
                ])));

                return str_contains($haystack, $keyword);
            })
            ->values()
            ->map(function (array $item) use ($mappingIndex): array {
                $category = $this->classifyExceptionCategory($item, $mappingIndex);

                return [
                    ...$item,
                    'channel_label' => $this->channelLabel($item['channel_type']),
                    'action_type_text' => $this->actionTypeText($item['action_type']),
                    'result_text' => $item['successful'] ? '成功' : '失败',
                    'exception_category' => $category['code'],
                    'exception_category_text' => $category['text'],
                    'exception_severity' => $category['severity'],
                    'logid' => $this->extractLogId($item['raw_response']),
                ];
            })
            ->all();

        $total = count($rows);
        $offset = max(0, ($page - 1) * $pageSize);
        $items = array_slice($rows, $offset, $pageSize);

        return [
            'items' => array_values($items),
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function bindingRows(array $filters): Collection
    {
        if (!Schema::hasTable('store_third_party_bindings')) {
            return collect();
        }

        $query = DB::table('store_third_party_bindings as bindings')
            ->leftJoin('stores', 'stores.id', '=', 'bindings.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->whereNull('bindings.deleted_at')
            ->select([
                'bindings.id',
                'bindings.store_id',
                'bindings.channel',
                'bindings.business_type',
                'bindings.binding_status',
                'bindings.external_store_id',
                'bindings.external_shop_id',
                'bindings.external_org_id',
                'bindings.payload',
                'bindings.bound_at',
                'bindings.updated_at',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
            ]);

        if ($filters['channel_type'] !== null) {
            $query->where('bindings.channel', $filters['channel_type']);
        }

        if ($filters['store_id'] !== null) {
            $query->where('bindings.store_id', $filters['store_id']);
        }

        return $query
            ->orderByDesc('bindings.updated_at')
            ->orderByDesc('bindings.id')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (int) $record->id,
                'store_id' => (int) $record->store_id,
                'channel' => (string) $record->channel,
                'business_type' => (string) $record->business_type,
                'binding_status' => (string) $record->binding_status,
                'external_store_id' => $record->external_store_id !== null ? (string) $record->external_store_id : null,
                'external_shop_id' => $record->external_shop_id !== null ? (string) $record->external_shop_id : null,
                'external_org_id' => $record->external_org_id !== null ? (string) $record->external_org_id : null,
                'payload' => $this->decodeJson($record->payload),
                'bound_at' => $record->bound_at !== null ? (string) $record->bound_at : null,
                'updated_at' => $record->updated_at !== null ? (string) $record->updated_at : null,
                'store_name' => $record->store_name !== null ? (string) $record->store_name : null,
                'franchisee_name' => $record->franchisee_name !== null ? (string) $record->franchisee_name : null,
            ]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function productMappingRows(array $filters): Collection
    {
        if (!Schema::hasTable('benefit_templates')) {
            return collect();
        }

        $storeNameMap = Schema::hasTable('stores')
            ? DB::table('stores')->pluck('name', 'id')->all()
            : [];

        return DB::table('benefit_templates')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (object $record) use ($filters, $storeNameMap): ?array {
                $snapshot = $this->decodeJson($record->rule_snapshot);
                $mapping = is_array($snapshot['third_party_mapping'] ?? null) ? $snapshot['third_party_mapping'] : [];
                $channelType = trim((string) ($mapping['channel_type'] ?? ''));

                if ($channelType === '') {
                    return null;
                }

                if ($filters['channel_type'] !== null && $channelType !== $filters['channel_type']) {
                    return null;
                }

                $mappedStoreIds = $this->numericList($mapping['mapped_store_ids'] ?? []);
                $mappedStoreNames = array_values(array_filter(array_map(
                    static fn (int $storeId): ?string => isset($storeNameMap[$storeId]) ? (string) $storeNameMap[$storeId] : null,
                    $mappedStoreIds
                )));

                return [
                    'id' => (int) $record->id,
                    'template_no' => (string) $record->template_no,
                    'template_name' => (string) $record->name,
                    'benefit_type' => (string) $record->benefit_type,
                    'status' => (string) $record->status,
                    'channel_type' => $channelType,
                    'channel_label' => $this->channelLabel($channelType),
                    'external_product_id' => trim((string) ($mapping['external_product_id'] ?? '')),
                    'external_sku_id' => trim((string) ($mapping['external_sku_id'] ?? '')),
                    'mapped_store_ids' => $mappedStoreIds,
                    'mapped_store_names' => $mappedStoreNames,
                    'mapped_goods_codes' => $this->stringList($mapping['mapped_goods_codes'] ?? []),
                    'settlement_mode' => trim((string) ($mapping['settlement_mode'] ?? '')),
                    'valid_from' => $record->valid_from !== null ? (string) $record->valid_from : null,
                    'valid_until' => $record->valid_until !== null ? (string) $record->valid_until : null,
                    'updated_at' => $record->updated_at !== null ? (string) $record->updated_at : null,
                ];
            })
            ->filter(static fn (?array $item): bool => $item !== null)
            ->values();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function writeoffLogRows(array $filters): Collection
    {
        if (!Schema::hasTable('third_party_coupon_logs')) {
            return collect();
        }

        $query = DB::table('third_party_coupon_logs as logs')
            ->leftJoin('stores', 'stores.id', '=', 'logs.store_id');

        if ($filters['channel_type'] !== null) {
            $query->where('logs.channel_type', $filters['channel_type']);
        }

        if ($filters['store_id'] !== null) {
            $query->where('logs.store_id', $filters['store_id']);
        }

        return $query
            ->select([
                'logs.id',
                'logs.log_no',
                'logs.channel_type',
                'logs.action_type',
                'logs.request_no',
                'logs.voucher_code',
                'logs.verify_id',
                'logs.user_id',
                'logs.store_id',
                'logs.successful',
                'logs.status',
                'logs.message',
                'logs.raw_request',
                'logs.raw_response',
                'logs.occurred_at',
                'logs.created_at',
                'stores.name as store_name',
            ])
            ->orderByDesc('logs.occurred_at')
            ->orderByDesc('logs.id')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (int) $record->id,
                'log_no' => (string) $record->log_no,
                'channel_type' => (string) $record->channel_type,
                'action_type' => (string) $record->action_type,
                'request_no' => (string) $record->request_no,
                'voucher_code' => (string) $record->voucher_code,
                'verify_id' => $record->verify_id !== null ? (string) $record->verify_id : null,
                'user_id' => (int) $record->user_id,
                'store_id' => (int) $record->store_id,
                'successful' => (bool) $record->successful,
                'status' => (string) $record->status,
                'message' => $record->message !== null ? (string) $record->message : null,
                'raw_request' => $this->decodeJson($record->raw_request),
                'raw_response' => $this->decodeJson($record->raw_response),
                'occurred_at' => $record->occurred_at !== null ? (string) $record->occurred_at : null,
                'created_at' => $record->created_at !== null ? (string) $record->created_at : null,
                'store_name' => $record->store_name !== null ? (string) $record->store_name : null,
            ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @param Collection<int, array<string, mixed>> $bindings
     * @param Collection<int, array<string, mixed>> $productMappings
     * @param Collection<int, array<string, mixed>> $logs
     * @return list<string>
     */
    private function collectChannels(array $filters, Collection $bindings, Collection $productMappings, Collection $logs): array
    {
        if ($filters['channel_type'] !== null) {
            return [$filters['channel_type']];
        }

        return array_values(array_unique(array_filter([
            ...$this->defaultChannels(),
            ...$bindings->pluck('channel')->map(static fn (mixed $item): string => (string) $item)->all(),
            ...$productMappings->pluck('channel_type')->map(static fn (mixed $item): string => (string) $item)->all(),
            ...$logs->pluck('channel_type')->map(static fn (mixed $item): string => (string) $item)->all(),
        ])));
    }

    /**
     * @param Collection<int, array<string, mixed>> $channelBindings
     * @return array{0:string,1:?string}
     */
    private function deriveChannelTokenStatus(Collection $channelBindings): array
    {
        $statuses = [];
        $expiresAt = [];

        foreach ($channelBindings as $binding) {
            [$status, $expireAt] = $this->deriveBindingTokenStatus($binding['payload']);
            $statuses[] = $status;
            if ($expireAt !== null) {
                $expiresAt[] = $expireAt;
            }
        }

        if (in_array('expired', $statuses, true)) {
            return ['expired', $this->maxDateTimeString($expiresAt)];
        }

        if (in_array('active', $statuses, true)) {
            return ['active', $this->maxDateTimeString($expiresAt)];
        }

        if (in_array('missing', $statuses, true) && $statuses !== []) {
            return ['missing', $this->maxDateTimeString($expiresAt)];
        }

        return ['unknown', $this->maxDateTimeString($expiresAt)];
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array{0:string,1:?string}
     */
    private function deriveBindingTokenStatus(?array $payload): array
    {
        if (!is_array($payload) || $payload === []) {
            return ['unknown', null];
        }

        $tokenStatus = trim((string) ($payload['token_status'] ?? $payload['auth_status'] ?? ''));
        $expiresAt = $this->extractString($payload, ['expires_at', 'token_expires_at', 'expire_at', 'token_expired_at']);

        if ($tokenStatus !== '') {
            return [$this->normalizeTokenStatus($tokenStatus, $expiresAt), $expiresAt];
        }

        if ($expiresAt !== null && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
            return ['expired', $expiresAt];
        }

        if ($this->extractString($payload, ['access_token', 'token', 'refresh_token']) !== null) {
            return ['active', $expiresAt];
        }

        return ['missing', $expiresAt];
    }

    private function deriveAuthorizationStatus(
        int $activeBindingCount,
        int $mappedProductCount,
        string $tokenStatus,
        ?array $latestFailedLog,
    ): string {
        if ($activeBindingCount === 0 && $mappedProductCount === 0) {
            return 'unconfigured';
        }

        if ($activeBindingCount === 0) {
            return 'unauthorized';
        }

        if ($tokenStatus === 'expired') {
            return 'degraded';
        }

        if ($latestFailedLog !== null) {
            $category = $this->classifyExceptionCategory($latestFailedLog, []);
            if (in_array($category['code'], ['unauthorized', 'token_expired', 'gateway_error'], true)) {
                return 'degraded';
            }
        }

        return 'authorized';
    }

    /**
     * @param Collection<int, array<string, mixed>> $productMappings
     * @return array<string, list<array<string, mixed>>>
     */
    private function buildMappingIndex(Collection $productMappings): array
    {
        $index = [];

        foreach ($productMappings as $mapping) {
            $index[$mapping['channel_type']] ??= [];
            $index[$mapping['channel_type']][] = $mapping;
        }

        foreach ($this->defaultChannels() as $channel) {
            $index[$channel] ??= [];
        }

        return $index;
    }

    /**
     * @param array<string, mixed> $log
     * @param array<string, list<array<string, mixed>>> $mappingIndex
     * @return array{code:string,text:string,severity:string,suggested_action:string}
     */
    private function classifyExceptionCategory(array $log, array $mappingIndex): array
    {
        $channelMappings = $mappingIndex[$log['channel_type']] ?? [];
        $payloadText = mb_strtolower(json_encode([
            'status' => $log['status'] ?? '',
            'message' => $log['message'] ?? '',
            'raw_request' => $log['raw_request'] ?? [],
            'raw_response' => $log['raw_response'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        $hasMappedStoreScope = array_values(array_unique(array_merge(...array_map(
            static fn (array $mapping): array => $mapping['mapped_store_ids'] ?? [],
            $channelMappings
        ))));

        if (str_contains($payloadText, '未授权') || str_contains($payloadText, 'unauthorized') || str_contains($payloadText, 'forbidden')) {
            return $this->exceptionDescriptor('unauthorized');
        }

        if (str_contains($payloadText, 'token') && (str_contains($payloadText, 'expired') || str_contains($payloadText, '失效') || str_contains($payloadText, '无效'))) {
            return $this->exceptionDescriptor('token_expired');
        }

        if ($channelMappings === []) {
            return $this->exceptionDescriptor('mapping_missing');
        }

        if ($hasMappedStoreScope !== [] && !in_array((int) $log['store_id'], $hasMappedStoreScope, true)) {
            return $this->exceptionDescriptor('wrong_store_writeoff');
        }

        if (
            str_contains($payloadText, '重复') ||
            str_contains($payloadText, 'already') ||
            str_contains($payloadText, 'used') ||
            str_contains($payloadText, '核销过')
        ) {
            return $this->exceptionDescriptor('repeated_writeoff');
        }

        if (
            str_contains($payloadText, '商品') ||
            str_contains($payloadText, 'sku') ||
            str_contains($payloadText, 'goods') ||
            str_contains($payloadText, 'product') ||
            str_contains($payloadText, '券码不匹配')
        ) {
            return $this->exceptionDescriptor('product_mismatch');
        }

        if ($log['successful'] === true && (
            str_contains($payloadText, 'business') ||
            str_contains($payloadText, '订单') ||
            str_contains($payloadText, '落库') ||
            str_contains($payloadText, '同步失败')
        )) {
            return $this->exceptionDescriptor('business_sync_failure');
        }

        if ($log['successful'] === false) {
            return $this->exceptionDescriptor('gateway_error');
        }

        return $this->exceptionDescriptor('healthy');
    }

    /**
     * @return array{code:string,text:string,severity:string,suggested_action:string}
     */
    private function exceptionDescriptor(string $code): array
    {
        return match ($code) {
            'unauthorized' => [
                'code' => 'unauthorized',
                'text' => '未授权/无权限',
                'severity' => 'critical',
                'suggested_action' => '先检查渠道授权状态与门店绑定，再尝试刷新 token。',
            ],
            'token_expired' => [
                'code' => 'token_expired',
                'text' => 'Token 已失效',
                'severity' => 'critical',
                'suggested_action' => '先刷新 token，再重新验证最近失败核销。',
            ],
            'mapping_missing' => [
                'code' => 'mapping_missing',
                'text' => '缺少商品映射',
                'severity' => 'warning',
                'suggested_action' => '补齐 third_party_mapping 中的商品/门店映射后重新校验。',
            ],
            'wrong_store_writeoff' => [
                'code' => 'wrong_store_writeoff',
                'text' => '错门店核销',
                'severity' => 'warning',
                'suggested_action' => '核对 mapped_store_ids 与门店第三方绑定关系。',
            ],
            'repeated_writeoff' => [
                'code' => 'repeated_writeoff',
                'text' => '重复核销',
                'severity' => 'warning',
                'suggested_action' => '结合 verify_id / voucher_code 判断是否已成功核销，避免重复消费。',
            ],
            'product_mismatch' => [
                'code' => 'product_mismatch',
                'text' => '商品或券映射不匹配',
                'severity' => 'warning',
                'suggested_action' => '检查 external_product_id、external_sku_id 和 mapped_goods_codes。',
            ],
            'business_sync_failure' => [
                'code' => 'business_sync_failure',
                'text' => '第三方成功但业务侧未同步',
                'severity' => 'critical',
                'suggested_action' => '排查核销成功后的订单落库、权益核销与金额同步链路。',
            ],
            'gateway_error' => [
                'code' => 'gateway_error',
                'text' => '渠道返回异常',
                'severity' => 'info',
                'suggested_action' => '优先查看 raw_response、logid 和错误码，再决定是否重试。',
            ],
            default => [
                'code' => 'healthy',
                'text' => '正常',
                'severity' => 'info',
                'suggested_action' => '无需处理。',
            ],
        };
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function writeoffAmountSummary(array $filters): array
    {
        if (!Schema::hasTable('order_amount_snapshots') || !Schema::hasTable('orders')) {
            return [
                'writeoff_amount' => '0.00',
                'note' => '订单金额快照表不可用，暂无法汇总第三方券核销金额。',
            ];
        }

        $query = DB::table('order_amount_snapshots')
            ->join('orders', 'orders.order_no', '=', 'order_amount_snapshots.order_no');

        if (($filters['store_id'] ?? null) !== null) {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        $amount = $query->sum('order_amount_snapshots.benefit_writeoff_amount');

        return [
            'writeoff_amount' => number_format((float) $amount, 2, '.', ''),
            'note' => '核销金额来自订单金额快照 benefit_writeoff_amount，仅用于对账摘要展示。',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function payloadDigest(?array $payload): array
    {
        if (!is_array($payload) || $payload === []) {
            return [
                'has_token' => false,
                'payload_keys' => [],
            ];
        }

        return [
            'has_token' => $this->extractString($payload, ['access_token', 'token', 'refresh_token']) !== null,
            'payload_keys' => array_values(array_keys($payload)),
        ];
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function extractLogId(?array $payload): ?string
    {
        if (!is_array($payload)) {
            return null;
        }

        $direct = $this->extractString($payload, ['logid', 'log_id', 'request_id', 'trace_id']);
        if ($direct !== null) {
            return $direct;
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                $nested = $this->extractLogId($value);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param list<string> $keys
     */
    private function extractString(?array $payload, array $keys): ?string
    {
        if (!is_array($payload)) {
            return null;
        }

        foreach ($keys as $key) {
            $value = $payload[$key] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        return [
            'channel_type' => $this->nullableString($filters['channel_type'] ?? null),
            'store_id' => $this->nullableInt($filters['store_id'] ?? null),
            'binding_status' => $this->nullableString($filters['binding_status'] ?? null),
            'keyword' => $this->nullableString($filters['keyword'] ?? null),
            'successful' => $this->nullableBool($filters['successful'] ?? null),
            'action_type' => $this->nullableString($filters['action_type'] ?? null),
            'page' => $this->page($filters),
            'page_size' => $this->pageSize($filters),
        ];
    }

    private function page(array $filters): int
    {
        $page = (int) ($filters['page'] ?? 1);

        return $page > 0 ? $page : 1;
    }

    private function pageSize(array $filters): int
    {
        $pageSize = (int) ($filters['page_size'] ?? 20);
        if ($pageSize <= 0) {
            return 20;
        }

        return min($pageSize, 100);
    }

    /**
     * @param list<mixed> ...$valueGroups
     */
    private function maxDateTimeString(array ...$valueGroups): ?string
    {
        $values = [];
        foreach ($valueGroups as $group) {
            foreach ($group as $value) {
                if (is_string($value) && trim($value) !== '') {
                    $values[] = $value;
                }
            }
        }

        if ($values === []) {
            return null;
        }

        rsort($values);

        return $values[0];
    }

    /**
     * @return list<int>
     */
    private function numericList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $item): int => (int) $item,
            array_filter($value, static fn (mixed $item): bool => is_numeric($item))
        ));
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $item): string => trim((string) $item),
            array_filter($value, static fn (mixed $item): bool => trim((string) $item) !== '')
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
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
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }

    private function nullableBool(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['true', '1', 'yes', 'success'], true)) {
            return true;
        }

        if (in_array($normalized, ['false', '0', 'no', 'fail'], true)) {
            return false;
        }

        return null;
    }

    private function normalizeTokenStatus(string $tokenStatus, ?string $expiresAt): string
    {
        $normalized = strtolower(trim($tokenStatus));

        if (in_array($normalized, ['expired', 'invalid', 'revoked'], true)) {
            return 'expired';
        }

        if ($expiresAt !== null && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
            return 'expired';
        }

        if (in_array($normalized, ['active', 'ok', 'authorized', 'valid'], true)) {
            return 'active';
        }

        return 'unknown';
    }

    private function channelLabel(string $channel): string
    {
        return match ($channel) {
            'douyin_coupon', 'douyin' => '抖音',
            'meituan_coupon', 'meituan' => '美团',
            default => $channel,
        };
    }

    private function authorizationStatusText(string $status): string
    {
        return match ($status) {
            'authorized' => '已授权',
            'degraded' => '授权降级',
            'unauthorized' => '未授权',
            'unconfigured' => '未配置',
            default => '未知',
        };
    }

    private function tokenStatusText(string $status): string
    {
        return match ($status) {
            'active' => '有效',
            'expired' => '已失效',
            'missing' => '缺少 token',
            default => '未知',
        };
    }

    private function bindingStatusText(string $status): string
    {
        return match ($status) {
            'active' => '已启用',
            'paused' => '已暂停',
            'draft' => '草稿',
            'unbound' => '已解绑',
            default => $status,
        };
    }

    private function actionTypeText(string $actionType): string
    {
        return match (strtoupper($actionType)) {
            'VERIFY' => '验券校验',
            'CONSUME' => '核销',
            'QUERY' => '状态查询',
            default => $actionType,
        };
    }

    /**
     * @return list<string>
     */
    private function defaultChannels(): array
    {
        return ['douyin_coupon', 'meituan_coupon'];
    }
}
