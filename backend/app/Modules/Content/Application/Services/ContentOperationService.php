<?php

declare(strict_types=1);

namespace App\Modules\Content\Application\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentOperationService
{
    /**
     * @var array<string, string>
     */
    private const CONTENT_TYPE_LABELS = [
        'banner' => '首页 Banner',
        'popup' => '弹窗广告',
        'announcement' => '公告文章',
        'faq' => '常见问题',
        'activity_topic' => '活动专题',
        'new_store_opening' => '新店开业页',
        'user_guide' => '使用指南',
    ];

    /**
     * @var array<string, string>
     */
    private const PLACEMENT_LABELS = [
        'home_banner' => '首页 Banner 位',
        'home_popup' => '首页弹窗位',
        'announcement_center' => '公告中心',
        'faq_center' => 'FAQ 中心',
        'activity_topic' => '活动专题页',
        'new_store_opening' => '新店开业页',
        'user_guide' => '使用指南页',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'draft' => '草稿',
        'scheduled' => '待发布',
        'published' => '已发布',
        'offline' => '已下线',
    ];

    /**
     * @var array<string, string>
     */
    private const SCOPE_LABELS = [
        'platform' => '全平台',
        'stores' => '指定门店',
    ];

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        if (! $this->hasContentItemsTable()) {
            return [
                'summary' => [
                    'total_items' => 0,
                    'published_count' => 0,
                    'scheduled_count' => 0,
                    'offline_count' => 0,
                    'recent_publish_count' => 0,
                ],
                'summary_by_status' => $this->emptySummaryBuckets(self::STATUS_LABELS),
                'summary_by_type' => $this->emptySummaryBuckets(self::CONTENT_TYPE_LABELS),
                'catalog' => $this->catalog(),
                'generated_at' => now()->toDateTimeString(),
            ];
        }

        $baseQuery = DB::table('content_items')->whereNull('deleted_at');

        if (($filters['content_type'] ?? null) !== null && $filters['content_type'] !== '') {
            $baseQuery->where('content_type', (string) $filters['content_type']);
        }

        $items = $baseQuery->get(['content_type', 'status', 'publish_at', 'offline_at']);

        $summaryByStatus = [];
        foreach (self::STATUS_LABELS as $status => $label) {
            $summaryByStatus[] = [
                'code' => $status,
                'label' => $label,
                'count' => $items->where('status', $status)->count(),
            ];
        }

        $summaryByType = [];
        foreach (self::CONTENT_TYPE_LABELS as $type => $label) {
            $summaryByType[] = [
                'code' => $type,
                'label' => $label,
                'count' => $items->where('content_type', $type)->count(),
            ];
        }

        $recentWindow = Carbon::now()->subDays(7);

        return [
            'summary' => [
                'total_items' => $items->count(),
                'published_count' => $items->where('status', 'published')->count(),
                'scheduled_count' => $items->where('status', 'scheduled')->count(),
                'offline_count' => $items->where('status', 'offline')->count(),
                'recent_publish_count' => $items
                    ->filter(fn (object $row): bool => $row->publish_at !== null && Carbon::parse((string) $row->publish_at)->gte($recentWindow))
                    ->count(),
            ],
            'summary_by_status' => $summaryByStatus,
            'summary_by_type' => $summaryByType,
            'catalog' => $this->catalog(),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 10)));

        if (! $this->hasContentItemsTable()) {
            return [
                'items' => [],
                'meta' => [
                    'current_page' => $page,
                    'page_size' => $pageSize,
                    'total' => 0,
                    'total_pages' => 0,
                ],
                'catalog' => $this->catalog(),
            ];
        }

        $query = DB::table('content_items')->whereNull('deleted_at');

        if (($filters['content_type'] ?? null) !== null && $filters['content_type'] !== '') {
            $query->where('content_type', (string) $filters['content_type']);
        }

        if (($filters['status'] ?? null) !== null && $filters['status'] !== '') {
            $query->where('status', (string) $filters['status']);
        }

        if (($filters['placement_code'] ?? null) !== null && $filters['placement_code'] !== '') {
            $query->where('placement_code', (string) $filters['placement_code']);
        }

        if (($filters['display_scope_type'] ?? null) !== null && $filters['display_scope_type'] !== '') {
            $query->where('display_scope_type', (string) $filters['display_scope_type']);
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('title', 'like', "%{$keyword}%")
                    ->orWhere('summary', 'like', "%{$keyword}%")
                    ->orWhere('body', 'like', "%{$keyword}%");
            });
        }

        $total = (clone $query)->count();

        $rows = $query
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->forPage($page, $pageSize)
            ->get();

        return [
            'items' => $rows->map(fn (object $row): array => $this->mapItem($row))->all(),
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $pageSize > 0 ? (int) ceil($total / $pageSize) : 1,
            ],
            'catalog' => $this->catalog(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function show(int $contentItemId): ?array
    {
        if (! $this->hasContentItemsTable()) {
            return null;
        }

        $row = DB::table('content_items')
            ->where('id', $contentItemId)
            ->whereNull('deleted_at')
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'item' => $this->mapItem($row, true),
            'operation_logs' => $this->operationLogs($contentItemId),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>
     */
    public function create(array $payload, array $operator = []): array
    {
        if (! $this->hasContentItemsTable()) {
            return [
                'item' => $this->placeholderItem($payload),
                'operation_logs' => [],
            ];
        }

        $now = now();
        $contentPayload = $this->normalizePayload($payload);
        $contentPayload['created_by'] = $this->nullablePositiveInt($operator['id'] ?? null);
        $contentPayload['updated_by'] = $this->nullablePositiveInt($operator['id'] ?? null);
        $contentPayload['created_at'] = $now;
        $contentPayload['updated_at'] = $now;

        $contentItemId = (int) DB::table('content_items')->insertGetId($contentPayload);
        $row = $this->requireItem($contentItemId);

        $this->logAction(
            $contentItemId,
            'created',
            null,
            (string) $row->status,
            null,
            $this->mapItem($row, true),
            $operator,
            'content item created'
        );

        return $this->show($contentItemId) ?? ['item' => $this->mapItem($row, true), 'operation_logs' => []];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>|null
     */
    public function update(int $contentItemId, array $payload, array $operator = []): ?array
    {
        if (! $this->hasContentItemsTable()) {
            return null;
        }

        $existing = $this->show($contentItemId);
        if ($existing === null) {
            return null;
        }

        $contentPayload = $this->normalizePayload($payload);
        $contentPayload['updated_by'] = $this->nullablePositiveInt($operator['id'] ?? null);
        $contentPayload['updated_at'] = now();

        DB::table('content_items')
            ->where('id', $contentItemId)
            ->update($contentPayload);

        $current = $this->requireItem($contentItemId);
        $currentPayload = $this->mapItem($current, true);

        $this->logAction(
            $contentItemId,
            'updated',
            (string) ($existing['item']['status'] ?? ''),
            (string) $current->status,
            $existing['item'],
            $currentPayload,
            $operator,
            'content item updated'
        );

        return [
            'item' => $currentPayload,
            'operation_logs' => $this->operationLogs($contentItemId),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>|null
     */
    public function publish(int $contentItemId, array $payload, array $operator = []): ?array
    {
        if (! $this->hasContentItemsTable()) {
            return null;
        }

        $existing = $this->show($contentItemId);
        if ($existing === null) {
            return null;
        }

        $mode = (string) ($payload['mode'] ?? 'publish');
        $remark = trim((string) ($payload['remark'] ?? ''));
        $current = $existing['item'];
        $publishAt = $this->nullableDateTimeString($payload['publish_at'] ?? $current['publish_at'] ?? null);
        $offlineAt = $this->nullableDateTimeString($payload['offline_at'] ?? $current['offline_at'] ?? null);

        $nextStatus = 'published';
        if ($mode === 'offline') {
            $nextStatus = 'offline';
            $offlineAt = $offlineAt ?? now()->toDateTimeString();
        } elseif ($publishAt !== null && Carbon::parse($publishAt)->isFuture()) {
            $nextStatus = 'scheduled';
        } else {
            $publishAt = $publishAt ?? now()->toDateTimeString();
        }

        DB::table('content_items')
            ->where('id', $contentItemId)
            ->update([
                'status' => $nextStatus,
                'publish_at' => $publishAt,
                'offline_at' => $offlineAt,
                'published_by' => $this->nullablePositiveInt($operator['id'] ?? null),
                'updated_by' => $this->nullablePositiveInt($operator['id'] ?? null),
                'updated_at' => now(),
            ]);

        $row = $this->requireItem($contentItemId);
        $currentPayload = $this->mapItem($row, true);

        $this->logAction(
            $contentItemId,
            $mode === 'offline' ? 'offlined' : 'published',
            (string) ($existing['item']['status'] ?? ''),
            $nextStatus,
            $existing['item'],
            $currentPayload,
            $operator,
            $remark !== '' ? $remark : ($mode === 'offline' ? 'content item offlined' : 'content item published')
        );

        return [
            'item' => $currentPayload,
            'operation_logs' => $this->operationLogs($contentItemId),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function operationLogs(int $contentItemId): array
    {
        if (! Schema::hasTable('content_operation_logs')) {
            return [];
        }

        return DB::table('content_operation_logs')
            ->where('content_item_id', $contentItemId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (object $row): array {
                return [
                    'id' => (int) $row->id,
                    'content_item_id' => (int) $row->content_item_id,
                    'action' => (string) $row->action,
                    'action_text' => $this->actionLabel((string) $row->action),
                    'before_status' => $row->before_status !== null ? (string) $row->before_status : null,
                    'before_status_text' => $row->before_status !== null ? $this->statusLabel((string) $row->before_status) : null,
                    'after_status' => $row->after_status !== null ? (string) $row->after_status : null,
                    'after_status_text' => $row->after_status !== null ? $this->statusLabel((string) $row->after_status) : null,
                    'operator_id' => $row->operator_id !== null ? (int) $row->operator_id : null,
                    'operator_name' => $row->operator_name !== null ? (string) $row->operator_name : null,
                    'operator_role' => $row->operator_role !== null ? (string) $row->operator_role : null,
                    'remark' => $row->remark !== null ? (string) $row->remark : null,
                    'before_payload' => $this->decodeJsonValue($row->before_payload),
                    'after_payload' => $this->decodeJsonValue($row->after_payload),
                    'occurred_at' => $this->nullableDateTimeString($row->occurred_at),
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function catalog(): array
    {
        return [
            'content_types' => $this->toOptionList(self::CONTENT_TYPE_LABELS),
            'placement_codes' => $this->toOptionList(self::PLACEMENT_LABELS),
            'statuses' => $this->toOptionList(self::STATUS_LABELS),
            'display_scope_types' => $this->toOptionList(self::SCOPE_LABELS),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapItem(object $row, bool $includeBody = false): array
    {
        $payload = $this->decodeJsonValue($row->payload);
        $tags = $this->decodeJsonValue($row->tags);
        $displayScopeStoreIds = $this->decodeJsonValue($row->display_scope_store_ids);

        $item = [
            'id' => (int) $row->id,
            'content_type' => (string) $row->content_type,
            'content_type_text' => $this->contentTypeLabel((string) $row->content_type),
            'placement_code' => (string) $row->placement_code,
            'placement_label' => $this->placementLabel((string) $row->placement_code),
            'title' => (string) $row->title,
            'slug' => $row->slug !== null ? (string) $row->slug : null,
            'summary' => $row->summary !== null ? (string) $row->summary : null,
            'cover_image_url' => $row->cover_image_url !== null ? (string) $row->cover_image_url : null,
            'link_url' => $row->link_url !== null ? (string) $row->link_url : null,
            'link_label' => $row->link_label !== null ? (string) $row->link_label : null,
            'status' => (string) $row->status,
            'status_text' => $this->statusLabel((string) $row->status),
            'sort_order' => (int) $row->sort_order,
            'display_scope_type' => (string) $row->display_scope_type,
            'display_scope_type_text' => $this->scopeLabel((string) $row->display_scope_type),
            'display_scope_store_ids' => is_array($displayScopeStoreIds) ? array_values($displayScopeStoreIds) : [],
            'tags' => is_array($tags) ? array_values($tags) : [],
            'payload' => is_array($payload) ? $payload : [],
            'publish_at' => $this->nullableDateTimeString($row->publish_at),
            'offline_at' => $this->nullableDateTimeString($row->offline_at),
            'created_by' => $row->created_by !== null ? (int) $row->created_by : null,
            'updated_by' => $row->updated_by !== null ? (int) $row->updated_by : null,
            'published_by' => $row->published_by !== null ? (int) $row->published_by : null,
            'created_at' => $this->nullableDateTimeString($row->created_at),
            'updated_at' => $this->nullableDateTimeString($row->updated_at),
        ];

        if ($includeBody) {
            $item['body'] = $row->body !== null ? (string) $row->body : null;
        }

        return $item;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(array $payload): array
    {
        return [
            'content_type' => (string) $payload['content_type'],
            'placement_code' => (string) $payload['placement_code'],
            'title' => (string) $payload['title'],
            'slug' => $this->nullableTrimmedString($payload['slug'] ?? null),
            'summary' => $this->nullableTrimmedString($payload['summary'] ?? null),
            'cover_image_url' => $this->nullableTrimmedString($payload['cover_image_url'] ?? null),
            'link_url' => $this->nullableTrimmedString($payload['link_url'] ?? null),
            'link_label' => $this->nullableTrimmedString($payload['link_label'] ?? null),
            'body' => $this->nullableTrimmedString($payload['body'] ?? null),
            'sort_order' => max(0, (int) ($payload['sort_order'] ?? 0)),
            'display_scope_type' => (string) ($payload['display_scope_type'] ?? 'platform'),
            'display_scope_store_ids' => $this->encodeJsonValue($payload['display_scope_store_ids'] ?? []),
            'tags' => $this->encodeJsonValue($payload['tags'] ?? []),
            'payload' => $this->encodeJsonValue($payload['payload'] ?? []),
            'publish_at' => $this->nullableDateTimeString($payload['publish_at'] ?? null),
            'offline_at' => $this->nullableDateTimeString($payload['offline_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed>|null $beforePayload
     * @param array<string, mixed>|null $afterPayload
     * @param array<string, mixed> $operator
     */
    private function logAction(
        int $contentItemId,
        string $action,
        ?string $beforeStatus,
        ?string $afterStatus,
        ?array $beforePayload,
        ?array $afterPayload,
        array $operator,
        ?string $remark = null
    ): void {
        DB::table('content_operation_logs')->insert([
            'content_item_id' => $contentItemId,
            'action' => $action,
            'before_status' => $beforeStatus,
            'after_status' => $afterStatus,
            'operator_id' => $this->nullablePositiveInt($operator['id'] ?? null),
            'operator_name' => $this->nullableTrimmedString($operator['display_name'] ?? $operator['username'] ?? null),
            'operator_role' => $this->nullableTrimmedString($operator['role_code'] ?? null),
            'remark' => $this->nullableTrimmedString($remark),
            'before_payload' => $this->encodeJsonValue($beforePayload),
            'after_payload' => $this->encodeJsonValue($afterPayload),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function requireItem(int $contentItemId): object
    {
        return DB::table('content_items')
            ->where('id', $contentItemId)
            ->whereNull('deleted_at')
            ->firstOrFail();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function toOptionList(array $mapping): array
    {
        $options = [];

        foreach ($mapping as $code => $label) {
            $options[] = [
                'code' => $code,
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{code:string,label:string,count:int}>
     */
    private function emptySummaryBuckets(array $mapping): array
    {
        $items = [];

        foreach ($mapping as $code => $label) {
            $items[] = [
                'code' => $code,
                'label' => $label,
                'count' => 0,
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function placeholderItem(array $payload): array
    {
        $contentType = (string) ($payload['content_type'] ?? 'banner');
        $placementCode = (string) ($payload['placement_code'] ?? 'home_banner');
        $displayScopeType = (string) ($payload['display_scope_type'] ?? 'platform');

        return [
            'id' => 0,
            'content_type' => $contentType,
            'content_type_text' => $this->contentTypeLabel($contentType),
            'placement_code' => $placementCode,
            'placement_label' => $this->placementLabel($placementCode),
            'title' => (string) ($payload['title'] ?? ''),
            'slug' => $this->nullableTrimmedString($payload['slug'] ?? null),
            'summary' => $this->nullableTrimmedString($payload['summary'] ?? null),
            'cover_image_url' => $this->nullableTrimmedString($payload['cover_image_url'] ?? null),
            'link_url' => $this->nullableTrimmedString($payload['link_url'] ?? null),
            'link_label' => $this->nullableTrimmedString($payload['link_label'] ?? null),
            'status' => 'draft',
            'status_text' => $this->statusLabel('draft'),
            'sort_order' => max(0, (int) ($payload['sort_order'] ?? 0)),
            'display_scope_type' => $displayScopeType,
            'display_scope_type_text' => $this->scopeLabel($displayScopeType),
            'display_scope_store_ids' => is_array($payload['display_scope_store_ids'] ?? null) ? $payload['display_scope_store_ids'] : [],
            'tags' => is_array($payload['tags'] ?? null) ? $payload['tags'] : [],
            'payload' => is_array($payload['payload'] ?? null) ? $payload['payload'] : [],
            'publish_at' => $this->nullableDateTimeString($payload['publish_at'] ?? null),
            'offline_at' => $this->nullableDateTimeString($payload['offline_at'] ?? null),
            'created_by' => null,
            'updated_by' => null,
            'published_by' => null,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
            'body' => $this->nullableTrimmedString($payload['body'] ?? null),
        ];
    }

    private function hasContentItemsTable(): bool
    {
        return Schema::hasTable('content_items');
    }

    private function contentTypeLabel(string $code): string
    {
        return self::CONTENT_TYPE_LABELS[$code] ?? $code;
    }

    private function placementLabel(string $code): string
    {
        return self::PLACEMENT_LABELS[$code] ?? $code;
    }

    private function statusLabel(string $code): string
    {
        return self::STATUS_LABELS[$code] ?? $code;
    }

    private function scopeLabel(string $code): string
    {
        return self::SCOPE_LABELS[$code] ?? $code;
    }

    private function actionLabel(string $code): string
    {
        return match ($code) {
            'created' => '创建',
            'updated' => '更新',
            'published' => '发布',
            'offlined' => '下线',
            default => $code,
        };
    }

    private function nullableTrimmedString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        $int = (int) $value;

        return $int > 0 ? $int : null;
    }

    private function nullableDateTimeString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toDateTimeString();
    }

    private function encodeJsonValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function decodeJsonValue(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        }

        return $value;
    }
}
