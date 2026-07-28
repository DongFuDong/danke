<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\BusinessHourWindow;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use App\Modules\PricingCenter\Domain\Entities\SpecialDayPrice;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AdminPricingService
{
    public function __construct(
        private readonly PriceCalculator $priceCalculator,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        $query = DB::table('price_rules')
            ->whereNull('deleted_at');

        foreach (['store_id', 'category_id', 'room_id'] as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $query->where($key, (int) $filters[$key]);
            }
        }

        if (isset($filters['scope_type']) && $filters['scope_type'] !== '') {
            $query->where('scope_type', (string) $filters['scope_type']);
        }

        if (isset($filters['business_type']) && $filters['business_type'] !== '') {
            $query->where('business_type', (string) $filters['business_type']);
        }

        $items = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): array => $this->serializeRuleRow((array) $row, withChildren: false))
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
            'supported_scopes' => ['store', 'category', 'room'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $ruleId): array
    {
        $rule = $this->findRule($ruleId);

        return $this->serializeRuleRow($rule, withChildren: true);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $validation = $this->validateDraft($payload);
        if ($validation['status'] === 'failed') {
            throw new RuntimeException('价格规则冲突校验未通过，请先处理错误项。');
        }

        $ruleId = DB::transaction(function () use ($payload): int {
            $rule = $payload['price_rule'];
            $now = now();
            $ruleId = (int) DB::table('price_rules')->insertGetId([
                'rule_no' => $this->nullableString($rule['rule_no'] ?? null) ?? 'PR-' . (string) Str::ulid(),
                'scope_type' => (string) $rule['scope_type'],
                'store_id' => $this->nullableInt($rule['store_id'] ?? null),
                'category_id' => $this->nullableInt($rule['category_id'] ?? null),
                'room_id' => $this->nullableInt($rule['room_id'] ?? null),
                'business_type' => (string) ($rule['business_type'] ?? 'general'),
                'version' => (int) ($rule['version'] ?? 1),
                'effective_from' => $rule['effective_from'] ?? null,
                'effective_to' => $rule['effective_to'] ?? null,
                'enabled' => (bool) ($rule['enabled'] ?? true),
                'priority' => (int) ($rule['priority'] ?? 0),
                'meta' => $this->encodeJson($rule['meta'] ?? ['publish_status' => 'draft']),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            $this->replaceChildren($ruleId, $payload);

            return $ruleId;
        });

        return $this->show($ruleId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(int $ruleId, array $payload): array
    {
        $this->findRule($ruleId);
        $payload['ignore_rule_id'] = $ruleId;
        $validation = $this->validateDraft($payload);
        if ($validation['status'] === 'failed') {
            throw new RuntimeException('价格规则冲突校验未通过，请先处理错误项。');
        }

        DB::transaction(function () use ($ruleId, $payload): void {
            $rule = $payload['price_rule'];
            DB::table('price_rules')
                ->where('id', $ruleId)
                ->whereNull('deleted_at')
                ->update([
                    'rule_no' => $this->nullableString($rule['rule_no'] ?? null) ?? $this->findRule($ruleId)['rule_no'],
                    'scope_type' => (string) $rule['scope_type'],
                    'store_id' => $this->nullableInt($rule['store_id'] ?? null),
                    'category_id' => $this->nullableInt($rule['category_id'] ?? null),
                    'room_id' => $this->nullableInt($rule['room_id'] ?? null),
                    'business_type' => (string) ($rule['business_type'] ?? 'general'),
                    'version' => (int) ($rule['version'] ?? 1),
                    'effective_from' => $rule['effective_from'] ?? null,
                    'effective_to' => $rule['effective_to'] ?? null,
                    'enabled' => (bool) ($rule['enabled'] ?? true),
                    'priority' => (int) ($rule['priority'] ?? 0),
                    'meta' => $this->encodeJson($rule['meta'] ?? null),
                    'updated_at' => now(),
                ]);

            $this->replaceChildren($ruleId, $payload);
        });

        return $this->show($ruleId);
    }

    /**
     * @param array<string, mixed> $draft
     * @return array<string, mixed>
     */
    public function validateDraft(array $draft): array
    {
        $rule = $draft['price_rule'] ?? [];
        $segments = array_values($draft['segments'] ?? []);
        $issues = [];

        $scopeIssue = $this->validateScope($rule);
        if ($scopeIssue !== null) {
            $issues[] = $scopeIssue;
        }

        $windowIssue = $this->validateEffectiveWindow($rule);
        if ($windowIssue !== null) {
            $issues[] = $windowIssue;
        }

        foreach ($this->validateSegments($segments) as $issue) {
            $issues[] = $issue;
        }

        foreach ($this->findRuleConflicts($rule, $this->nullableInt($draft['ignore_rule_id'] ?? null)) as $issue) {
            $issues[] = $issue;
        }

        return [
            'status' => $issues === [] ? 'pass' : 'failed',
            'issues' => $issues,
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function preview(array $payload): array
    {
        $startAt = new DateTimeImmutable((string) $payload['start_at']);
        $storeId = (int) $payload['store_id'];
        $categoryId = $this->nullableInt($payload['category_id'] ?? null);
        $roomId = $this->nullableInt($payload['room_id'] ?? null);
        $businessType = (string) ($payload['business_type'] ?? 'general');

        $rules = $this->loadPriceRuleEntities();
        $segments = $this->loadSegmentEntities();
        $depositRules = $this->loadDepositRuleEntities();
        $packagePrices = $this->loadPackageEntities();
        $specialDays = $this->loadSpecialDayEntities();
        $businessHours = $this->loadBusinessHours($storeId, $businessType);

        $result = $this->priceCalculator->preview(
            startAt: $startAt,
            durationMinutes: (int) $payload['duration_minutes'],
            priceRules: $rules,
            segments: $segments,
            depositRules: $depositRules,
            packagePrices: $packagePrices,
            specialDayPrices: $specialDays,
            businessHours: $businessHours,
            selectedPackageId: $this->nullableInt($payload['selected_package_id'] ?? null),
            storeId: $storeId,
            categoryId: $categoryId,
            roomId: $roomId,
            businessType: $businessType,
        );

        return [
            'input' => $payload,
            'result' => $result,
            'calculated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function publish(int $ruleId): array
    {
        $rule = $this->findRule($ruleId);
        $meta = $this->decodeJson($rule['meta']) ?: [];
        $meta = is_array($meta) ? $meta : [];
        $meta['publish_status'] = 'published';
        $meta['published_at'] = now()->toDateTimeString();

        DB::table('price_rules')
            ->where('id', $ruleId)
            ->whereNull('deleted_at')
            ->update([
                'enabled' => 1,
                'meta' => $this->encodeJson($meta),
                'updated_at' => now(),
            ]);

        return $this->show($ruleId);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function replaceChildren(int $ruleId, array $payload): void
    {
        DB::table('price_rule_segments')->where('price_rule_id', $ruleId)->delete();
        DB::table('deposit_rules')->where('price_rule_id', $ruleId)->delete();
        DB::table('package_prices')->where('meta->price_rule_id', $ruleId)->delete();
        DB::table('special_day_prices')->where('meta->price_rule_id', $ruleId)->delete();

        $rule = $payload['price_rule'];
        $scope = $this->scopeColumns($rule);
        $now = now();

        $segmentRows = [];
        foreach (array_values($payload['segments'] ?? []) as $index => $segment) {
            $hourlyPrice = $this->money($segment['hourly_price'] ?? '0.00');
            $segmentRows[] = [
                'price_rule_id' => $ruleId,
                'legacy_wash_price_id' => null,
                'start_time' => (string) $segment['start_time'],
                'end_time' => (string) $segment['end_time'],
                'duration_seconds' => (int) ($segment['duration_seconds'] ?? 0),
                'hourly_price' => $hourlyPrice,
                'price_per_second_cent' => $this->money($segment['price_per_second_cent'] ?? (((float) $hourlyPrice * 100) / 3600), 4),
                'deposit_amount' => $this->money($segment['deposit_amount'] ?? '0.00'),
                'minimum_charge_amount' => $this->money($segment['minimum_charge_amount'] ?? '0.00'),
                'minimum_charge_duration_seconds' => (int) ($segment['minimum_charge_duration_seconds'] ?? 0),
                'waiver_duration_minutes' => $this->encodeJson($segment['waiver_duration_minutes'] ?? []),
                'sort_order' => (int) ($segment['sort_order'] ?? $index),
                'meta' => $this->encodeJson($segment['meta'] ?? ['enabled' => true]),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }
        if ($segmentRows !== []) {
            DB::table('price_rule_segments')->insert($segmentRows);
        }

        $depositRows = [];
        foreach (array_values($payload['deposit_rules'] ?? []) as $item) {
            $depositRows[] = [
                ...$scope,
                'price_rule_id' => $ruleId,
                'deposit_amount' => $this->money($item['deposit_amount'] ?? '0.00'),
                'deposit_mode' => (string) ($item['deposit_mode'] ?? 'required'),
                'waiver_duration_minutes' => $this->encodeJson($item['waiver_duration_minutes'] ?? []),
                'waiver_package_ids' => $this->encodeJson($item['waiver_package_ids'] ?? []),
                'waiver_member_card_ids' => $this->encodeJson($item['waiver_member_card_ids'] ?? []),
                'version' => (int) ($rule['version'] ?? 1),
                'effective_from' => $rule['effective_from'] ?? null,
                'effective_to' => $rule['effective_to'] ?? null,
                'enabled' => (bool) ($item['enabled'] ?? true),
                'meta' => $this->encodeJson(['business_type' => $rule['business_type'] ?? 'general']),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }
        if ($depositRows !== []) {
            DB::table('deposit_rules')->insert($depositRows);
        }

        $packageRows = [];
        foreach (array_values($payload['package_prices'] ?? []) as $index => $item) {
            $packageRows[] = [
                'legacy_store_price_id' => null,
                ...$scope,
                'business_type' => (string) ($rule['business_type'] ?? 'general'),
                'plan_name' => (string) $item['plan_name'],
                'duration_minutes' => (int) $item['duration_minutes'],
                'sale_price' => $this->money($item['sale_price'] ?? '0.00'),
                'enabled' => (bool) ($item['enabled'] ?? true),
                'sort_order' => (int) ($item['sort_order'] ?? $index),
                'version' => (int) ($rule['version'] ?? 1),
                'effective_from' => $rule['effective_from'] ?? null,
                'effective_to' => $rule['effective_to'] ?? null,
                'meta' => $this->encodeJson(['price_rule_id' => $ruleId]),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }
        if ($packageRows !== []) {
            DB::table('package_prices')->insert($packageRows);
        }

        $specialRows = [];
        foreach (array_values($payload['special_day_prices'] ?? []) as $item) {
            $specialRows[] = [
                'legacy_member_day_id' => null,
                ...$scope,
                'business_type' => (string) ($rule['business_type'] ?? 'general'),
                'rule_type' => (string) $item['rule_type'],
                'rule_value' => (string) $item['rule_value'],
                'override_base_duration_minutes' => $this->nullableInt($item['override_base_duration_minutes'] ?? null),
                'override_base_price' => isset($item['override_base_price']) ? $this->money($item['override_base_price']) : null,
                'override_over_price' => isset($item['override_over_price']) ? $this->money($item['override_over_price']) : null,
                'version' => (int) ($rule['version'] ?? 1),
                'effective_from' => $rule['effective_from'] ?? null,
                'effective_to' => $rule['effective_to'] ?? null,
                'enabled' => (bool) ($item['enabled'] ?? true),
                'meta' => $this->encodeJson(['price_rule_id' => $ruleId]),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }
        if ($specialRows !== []) {
            DB::table('special_day_prices')->insert($specialRows);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function findRule(int $ruleId): array
    {
        $row = DB::table('price_rules')->where('id', $ruleId)->whereNull('deleted_at')->first();
        if ($row === null) {
            abort(404, '价格规则不存在。');
        }

        return (array) $row;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function serializeRuleRow(array $row, bool $withChildren): array
    {
        $item = [
            'id' => (int) $row['id'],
            'rule_no' => (string) $row['rule_no'],
            'scope_type' => (string) $row['scope_type'],
            'store_id' => $this->nullableInt($row['store_id'] ?? null),
            'category_id' => $this->nullableInt($row['category_id'] ?? null),
            'room_id' => $this->nullableInt($row['room_id'] ?? null),
            'business_type' => (string) $row['business_type'],
            'version' => (int) $row['version'],
            'effective_from' => $row['effective_from'],
            'effective_to' => $row['effective_to'],
            'enabled' => (bool) $row['enabled'],
            'priority' => (int) $row['priority'],
            'meta' => $this->decodeJson($row['meta']),
            'updated_at' => $row['updated_at'],
        ];

        if (! $withChildren) {
            return $item;
        }

        return [
            ...$item,
            'segments' => $this->segments((int) $row['id']),
            'deposit_rules' => $this->depositRules((int) $row['id']),
            'package_prices' => $this->packagePrices((int) $row['id']),
            'special_day_prices' => $this->specialDayPrices((int) $row['id']),
            'validation' => $this->validateDraft([
                'price_rule' => $item,
                'segments' => $this->segments((int) $row['id']),
                'ignore_rule_id' => (int) $row['id'],
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function segments(int $ruleId): array
    {
        return DB::table('price_rule_segments')
            ->where('price_rule_id', $ruleId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'price_rule_id' => (int) $row->price_rule_id,
                'start_time' => (string) $row->start_time,
                'end_time' => (string) $row->end_time,
                'duration_seconds' => (int) $row->duration_seconds,
                'hourly_price' => (string) $row->hourly_price,
                'price_per_second_cent' => (string) $row->price_per_second_cent,
                'deposit_amount' => (string) $row->deposit_amount,
                'minimum_charge_amount' => (string) $row->minimum_charge_amount,
                'minimum_charge_duration_seconds' => (int) $row->minimum_charge_duration_seconds,
                'waiver_duration_minutes' => $this->decodeJson($row->waiver_duration_minutes) ?: [],
                'sort_order' => (int) $row->sort_order,
                'meta' => $this->decodeJson($row->meta),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function depositRules(int $ruleId): array
    {
        return DB::table('deposit_rules')
            ->where('price_rule_id', $ruleId)
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'deposit_amount' => (string) $row->deposit_amount,
                'deposit_mode' => (string) $row->deposit_mode,
                'waiver_duration_minutes' => $this->decodeJson($row->waiver_duration_minutes) ?: [],
                'waiver_package_ids' => $this->decodeJson($row->waiver_package_ids) ?: [],
                'enabled' => (bool) $row->enabled,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function packagePrices(int $ruleId): array
    {
        return DB::table('package_prices')
            ->where('meta->price_rule_id', $ruleId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'plan_name' => (string) $row->plan_name,
                'duration_minutes' => (int) $row->duration_minutes,
                'sale_price' => (string) $row->sale_price,
                'enabled' => (bool) $row->enabled,
                'sort_order' => (int) $row->sort_order,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function specialDayPrices(int $ruleId): array
    {
        return DB::table('special_day_prices')
            ->where('meta->price_rule_id', $ruleId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'rule_type' => (string) $row->rule_type,
                'rule_value' => (string) $row->rule_value,
                'override_base_duration_minutes' => $this->nullableInt($row->override_base_duration_minutes),
                'override_base_price' => $row->override_base_price !== null ? (string) $row->override_base_price : null,
                'override_over_price' => $row->override_over_price !== null ? (string) $row->override_over_price : null,
                'enabled' => (bool) $row->enabled,
            ])
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $rule
     * @return array<string, mixed>
     */
    private function scopeColumns(array $rule): array
    {
        return [
            'scope_type' => (string) $rule['scope_type'],
            'store_id' => $this->nullableInt($rule['store_id'] ?? null),
            'category_id' => $this->nullableInt($rule['category_id'] ?? null),
            'room_id' => $this->nullableInt($rule['room_id'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $rule
     * @return array<string, mixed>|null
     */
    private function validateScope(array $rule): ?array
    {
        $scopeType = (string) ($rule['scope_type'] ?? '');
        $required = match ($scopeType) {
            'store' => 'store_id',
            'category' => 'category_id',
            'room' => 'room_id',
            default => null,
        };

        if ($required === null || $this->nullableInt($rule[$required] ?? null) === null) {
            return [
                'code' => 'invalid_scope',
                'level' => 'error',
                'message' => '价格规则作用范围缺少必要 ID。',
            ];
        }

        return null;
    }

    /**
     * @param array<string, mixed> $rule
     * @return array<string, mixed>|null
     */
    private function validateEffectiveWindow(array $rule): ?array
    {
        if (($rule['effective_from'] ?? null) !== null
            && ($rule['effective_to'] ?? null) !== null
            && new DateTimeImmutable((string) $rule['effective_from']) >= new DateTimeImmutable((string) $rule['effective_to'])) {
            return [
                'code' => 'invalid_effective_window',
                'level' => 'error',
                'message' => '生效开始时间必须早于结束时间。',
            ];
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $segments
     * @return list<array<string, mixed>>
     */
    private function validateSegments(array $segments): array
    {
        $issues = [];
        if ($segments === []) {
            return [[
                'code' => 'missing_segments',
                'level' => 'error',
                'message' => '至少需要配置一条分时段价格。',
            ]];
        }

        $windows = [];
        foreach ($segments as $index => $segment) {
            $start = $this->secondsOfDay((string) ($segment['start_time'] ?? '00:00:00'));
            $end = $this->secondsOfDay((string) ($segment['end_time'] ?? '00:00:00'));
            if ($start === $end) {
                $start = 0;
                $end = 86400;
            } elseif ($end < $start) {
                $windows[] = [$start, 86400, $index];
                $start = 0;
            }
            $windows[] = [$start, $end, $index];
        }

        usort($windows, static fn (array $left, array $right): int => $left[0] <=> $right[0]);
        $cursor = 0;
        foreach ($windows as [$start, $end, $index]) {
            if ($start < $cursor) {
                $issues[] = [
                    'code' => 'segment_overlap',
                    'level' => 'error',
                    'message' => sprintf('第 %d 条分时段与其他时段重叠。', $index + 1),
                ];
            }
            if ($start > $cursor) {
                $issues[] = [
                    'code' => 'segment_gap',
                    'level' => 'warning',
                    'message' => sprintf('分时段价格存在 %s 到 %s 的未覆盖区间。', $this->timeOfDay($cursor), $this->timeOfDay($start)),
                ];
            }
            $cursor = max($cursor, $end);
        }

        if ($cursor < 86400) {
            $issues[] = [
                'code' => 'segment_gap',
                'level' => 'warning',
                'message' => sprintf('分时段价格存在 %s 到 24:00:00 的未覆盖区间。', $this->timeOfDay($cursor)),
            ];
        }

        return $issues;
    }

    /**
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function findRuleConflicts(array $rule, ?int $ignoreRuleId): array
    {
        $query = DB::table('price_rules')
            ->whereNull('deleted_at')
            ->where('enabled', 1)
            ->where('scope_type', (string) ($rule['scope_type'] ?? ''))
            ->where('business_type', (string) ($rule['business_type'] ?? 'general'));

        foreach (['store_id', 'category_id', 'room_id'] as $key) {
            $value = $this->nullableInt($rule[$key] ?? null);
            $value === null ? $query->whereNull($key) : $query->where($key, $value);
        }

        if ($ignoreRuleId !== null) {
            $query->where('id', '!=', $ignoreRuleId);
        }

        $from = $rule['effective_from'] ?? null;
        $to = $rule['effective_to'] ?? null;
        $query
            ->where(function ($builder) use ($from): void {
                if ($from !== null) {
                    $builder->whereNull('effective_to')->orWhere('effective_to', '>', $from);
                }
            })
            ->where(function ($builder) use ($to): void {
                if ($to !== null) {
                    $builder->whereNull('effective_from')->orWhere('effective_from', '<', $to);
                }
            });

        return $query->exists() ? [[
            'code' => 'effective_rule_conflict',
            'level' => 'error',
            'message' => '同一作用范围内存在生效时间重叠的价格规则。',
        ]] : [];
    }

    /**
     * @return list<PriceRule>
     */
    private function loadPriceRuleEntities(): array
    {
        return DB::table('price_rules')
            ->whereNull('deleted_at')
            ->where('enabled', 1)
            ->get()
            ->map(fn (object $row): PriceRule => new PriceRule(
                id: (int) $row->id,
                ruleNo: (string) $row->rule_no,
                scopeType: (string) $row->scope_type,
                storeId: $this->nullableInt($row->store_id),
                categoryId: $this->nullableInt($row->category_id),
                roomId: $this->nullableInt($row->room_id),
                businessType: (string) $row->business_type,
                version: (int) $row->version,
                effectiveFrom: $row->effective_from ? new DateTimeImmutable((string) $row->effective_from) : null,
                effectiveTo: $row->effective_to ? new DateTimeImmutable((string) $row->effective_to) : null,
                enabled: (bool) $row->enabled,
                priority: (int) $row->priority,
                meta: $this->decodeJson($row->meta),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<PriceSegment>
     */
    private function loadSegmentEntities(): array
    {
        return DB::table('price_rule_segments')
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): PriceSegment => new PriceSegment(
                id: (int) $row->id,
                priceRuleId: (int) $row->price_rule_id,
                startTime: (string) $row->start_time,
                endTime: (string) $row->end_time,
                durationSeconds: (int) $row->duration_seconds,
                hourlyPrice: (string) $row->hourly_price,
                pricePerSecondCent: (string) $row->price_per_second_cent,
                depositAmount: (string) $row->deposit_amount,
                minimumChargeAmount: (string) $row->minimum_charge_amount,
                minimumChargeDurationSeconds: (int) $row->minimum_charge_duration_seconds,
                waiverDurationMinutes: $this->decodeJson($row->waiver_duration_minutes) ?: [],
                sortOrder: (int) $row->sort_order,
                legacyWashPriceId: $this->nullableInt($row->legacy_wash_price_id),
                meta: $this->decodeJson($row->meta),
                enabled: (bool) (($this->decodeJson($row->meta)['enabled'] ?? true)),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<DepositRule>
     */
    private function loadDepositRuleEntities(): array
    {
        return DB::table('deposit_rules')
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): DepositRule => new DepositRule(
                id: (int) $row->id,
                scopeType: (string) $row->scope_type,
                storeId: $this->nullableInt($row->store_id),
                categoryId: $this->nullableInt($row->category_id),
                roomId: $this->nullableInt($row->room_id),
                priceRuleId: $this->nullableInt($row->price_rule_id),
                depositAmount: (string) $row->deposit_amount,
                depositMode: (string) $row->deposit_mode,
                waiverDurationMinutes: $this->decodeJson($row->waiver_duration_minutes) ?: [],
                waiverPackageIds: $this->decodeJson($row->waiver_package_ids) ?: [],
                waiverMemberCardIds: $this->decodeJson($row->waiver_member_card_ids) ?: [],
                version: (int) $row->version,
                effectiveFrom: $row->effective_from ? new DateTimeImmutable((string) $row->effective_from) : null,
                effectiveTo: $row->effective_to ? new DateTimeImmutable((string) $row->effective_to) : null,
                enabled: (bool) $row->enabled,
                meta: $this->decodeJson($row->meta),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<PackagePrice>
     */
    private function loadPackageEntities(): array
    {
        return DB::table('package_prices')
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): PackagePrice => new PackagePrice(
                id: (int) $row->id,
                scopeType: (string) $row->scope_type,
                storeId: $this->nullableInt($row->store_id),
                categoryId: $this->nullableInt($row->category_id),
                roomId: $this->nullableInt($row->room_id),
                businessType: (string) $row->business_type,
                planName: (string) $row->plan_name,
                durationMinutes: (int) $row->duration_minutes,
                salePrice: (string) $row->sale_price,
                enabled: (bool) $row->enabled,
                sortOrder: (int) $row->sort_order,
                version: (int) $row->version,
                effectiveFrom: $row->effective_from ? new DateTimeImmutable((string) $row->effective_from) : null,
                effectiveTo: $row->effective_to ? new DateTimeImmutable((string) $row->effective_to) : null,
                legacyStorePriceId: $this->nullableInt($row->legacy_store_price_id),
                meta: $this->decodeJson($row->meta),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<SpecialDayPrice>
     */
    private function loadSpecialDayEntities(): array
    {
        return DB::table('special_day_prices')
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): SpecialDayPrice => new SpecialDayPrice(
                id: (int) $row->id,
                scopeType: (string) $row->scope_type,
                storeId: $this->nullableInt($row->store_id),
                categoryId: $this->nullableInt($row->category_id),
                roomId: $this->nullableInt($row->room_id),
                businessType: (string) $row->business_type,
                ruleType: (string) $row->rule_type,
                ruleValue: (string) $row->rule_value,
                overrideBaseDurationMinutes: $this->nullableInt($row->override_base_duration_minutes),
                overrideBasePrice: $row->override_base_price !== null ? (string) $row->override_base_price : null,
                overrideOverPrice: $row->override_over_price !== null ? (string) $row->override_over_price : null,
                version: (int) $row->version,
                effectiveFrom: $row->effective_from ? new DateTimeImmutable((string) $row->effective_from) : null,
                effectiveTo: $row->effective_to ? new DateTimeImmutable((string) $row->effective_to) : null,
                enabled: (bool) $row->enabled,
                legacyMemberDayId: $this->nullableInt($row->legacy_member_day_id),
                meta: $this->decodeJson($row->meta),
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<BusinessHourWindow>
     */
    private function loadBusinessHours(int $storeId, string $businessType): array
    {
        return DB::table('store_business_hours')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (object $row): BusinessHourWindow => new BusinessHourWindow(
                storeId: (int) $row->store_id,
                businessType: (string) ($row->business_type ?: $businessType),
                weekday: $row->weekday !== null ? (int) $row->weekday : null,
                startTime: (string) ($row->start_time ?? '00:00:00'),
                endTime: (string) ($row->end_time ?? '00:00:00'),
                crossDay: (bool) $row->cross_day,
                enabled: (bool) $row->enabled,
            ))
            ->values()
            ->all();
    }

    private function secondsOfDay(string $time): int
    {
        [$hour, $minute, $second] = array_map('intval', explode(':', $time));
        return ($hour * 3600) + ($minute * 60) + $second;
    }

    private function timeOfDay(int $seconds): string
    {
        if ($seconds >= 86400) {
            return '24:00:00';
        }

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        return $text === '' ? null : $text;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function money(mixed $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, '.', '');
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}


