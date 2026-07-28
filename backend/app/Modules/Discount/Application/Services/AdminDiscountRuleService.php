<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Benefit\Application\Services\CardRuleValidator;
use App\Modules\Benefit\Domain\Enums\BenefitTemplateStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AdminDiscountRuleService
{
    public function __construct(
        private readonly CardRuleValidator $cardRuleValidator,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        $query = DB::table('benefit_templates as bt')
            ->leftJoin('stores as s', 's.id', '=', 'bt.legacy_card_id')
            ->select([
                'bt.id',
                'bt.template_no',
                'bt.benefit_type',
                'bt.name',
                'bt.status',
                'bt.stock_total',
                'bt.stock_used',
                'bt.claim_limit_per_user',
                'bt.rule_snapshot',
                'bt.valid_from',
                'bt.valid_until',
                'bt.legacy_card_id',
                'bt.created_at',
                'bt.updated_at',
                's.name as legacy_store_name',
            ]);

        if (($filters['benefit_type'] ?? '') !== '') {
            $query->where('bt.benefit_type', (string) $filters['benefit_type']);
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('bt.status', (string) $filters['status']);
        }

        if (($filters['keyword'] ?? '') !== '') {
            $keyword = '%'.trim((string) $filters['keyword']).'%';
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('bt.name', 'like', $keyword)
                    ->orWhere('bt.template_no', 'like', $keyword);
            });
        }

        if (($filters['store_id'] ?? '') !== '') {
            $storeId = (int) $filters['store_id'];
            $query->where(function ($builder) use ($storeId): void {
                $builder->where('bt.legacy_card_id', $storeId)
                    ->orWhereRaw('JSON_CONTAINS(bt.rule_snapshot, ?, "$.applicable_store_ids")', [json_encode($storeId)]);
            });
        }

        $items = $query
            ->orderByDesc('bt.updated_at')
            ->orderByDesc('bt.id')
            ->get()
            ->map(fn (object $record): array => $this->mapTemplateSummary($record))
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => [
                'benefit_type' => $filters['benefit_type'] ?? null,
                'status' => $filters['status'] ?? null,
                'keyword' => $filters['keyword'] ?? null,
                'store_id' => $filters['store_id'] ?? null,
            ],
            'supported_types' => array_map(
                static fn (BenefitType $type): string => $type->value,
                BenefitType::cases(),
            ),
            'supported_statuses' => array_map(
                static fn (BenefitTemplateStatus $status): string => $status->value,
                BenefitTemplateStatus::cases(),
            ),
            'rule_notes' => [
                'claim_window 限制领取时间',
                'reservation_window 限制可预约时段，不限制下单时间',
                '适用门店与适用房型需由规则中心统一配置',
            ],
        ];
    }

    public function show(int $templateId): array
    {
        $record = DB::table('benefit_templates')
            ->where('id', $templateId)
            ->first();

        if ($record === null) {
            throw new RuntimeException('未找到对应的卡券模板。');
        }

        $detail = $this->mapTemplateDetail($record);
        $detail['usage_logs'] = $this->usageLogs($templateId, 20)['items'];
        $detail['writeoff_logs'] = $this->writeoffLogs($templateId, 20)['items'];

        return $detail;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $normalized = $this->normalizePayload($payload);

        $id = (int) DB::table('benefit_templates')->insertGetId([
            'template_no' => $normalized['template_no'],
            'benefit_type' => $normalized['benefit_type'],
            'name' => $normalized['name'],
            'status' => $normalized['status'],
            'stock_total' => $normalized['stock_total'],
            'stock_used' => $normalized['stock_used'],
            'claim_limit_per_user' => $normalized['claim_limit_per_user'],
            'rule_snapshot' => json_encode($normalized['rule_snapshot'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'valid_from' => $normalized['valid_from'],
            'valid_until' => $normalized['valid_until'],
            'legacy_card_id' => $normalized['legacy_card_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->show($id);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(int $templateId, array $payload): array
    {
        $record = DB::table('benefit_templates')
            ->where('id', $templateId)
            ->first();

        if ($record === null) {
            throw new RuntimeException('未找到对应的卡券模板。');
        }

        $normalized = $this->normalizePayload($payload, $templateId);

        DB::table('benefit_templates')
            ->where('id', $templateId)
            ->update([
                'template_no' => $normalized['template_no'],
                'benefit_type' => $normalized['benefit_type'],
                'name' => $normalized['name'],
                'status' => $normalized['status'],
                'stock_total' => $normalized['stock_total'],
                'stock_used' => $normalized['stock_used'],
                'claim_limit_per_user' => $normalized['claim_limit_per_user'],
                'rule_snapshot' => json_encode($normalized['rule_snapshot'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'valid_from' => $normalized['valid_from'],
                'valid_until' => $normalized['valid_until'],
                'legacy_card_id' => $normalized['legacy_card_id'],
                'updated_at' => now(),
            ]);

        return $this->show($templateId);
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $templateSummary = DB::table('benefit_templates')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_total")
            ->selectRaw("SUM(CASE WHEN benefit_type = 'coupon' THEN 1 ELSE 0 END) as coupon_total")
            ->selectRaw("SUM(CASE WHEN benefit_type = 'member_card' OR benefit_type = 'time_card' THEN 1 ELSE 0 END) as stored_value_total")
            ->selectRaw("SUM(CASE WHEN benefit_type = 'third_party_coupon' THEN 1 ELSE 0 END) as third_party_total")
            ->first();

        $usageSummary = DB::table('benefit_usage_logs')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN action_type = 'use' THEN 1 ELSE 0 END) as writeoff_total")
            ->selectRaw("SUM(CASE WHEN action_type = 'grant' THEN 1 ELSE 0 END) as grant_total")
            ->first();

        $thirdPartySummary = DB::table('third_party_coupon_logs')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN successful = 1 THEN 1 ELSE 0 END) as success_total")
            ->selectRaw("SUM(CASE WHEN successful = 0 THEN 1 ELSE 0 END) as failed_total")
            ->first();

        return [
            'template_summary' => [
                'total' => (int) ($templateSummary->total ?? 0),
                'active_total' => (int) ($templateSummary->active_total ?? 0),
                'coupon_total' => (int) ($templateSummary->coupon_total ?? 0),
                'stored_value_total' => (int) ($templateSummary->stored_value_total ?? 0),
                'third_party_total' => (int) ($templateSummary->third_party_total ?? 0),
            ],
            'usage_summary' => [
                'total' => (int) ($usageSummary->total ?? 0),
                'writeoff_total' => (int) ($usageSummary->writeoff_total ?? 0),
                'grant_total' => (int) ($usageSummary->grant_total ?? 0),
            ],
            'third_party_summary' => [
                'total' => (int) ($thirdPartySummary->total ?? 0),
                'success_total' => (int) ($thirdPartySummary->success_total ?? 0),
                'failed_total' => (int) ($thirdPartySummary->failed_total ?? 0),
            ],
            'concept_notes' => [
                '卡券限制的是预约时段，不是下单时间。',
                '领取时间限制和可预约时间限制属于两套规则，应分别配置。',
                '第三方券模板需要同步维护商品映射与门店映射，便于核销追踪。',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function usageLogs(?int $templateId = null, int $limit = 50): array
    {
        $query = DB::table('benefit_usage_logs as logs')
            ->leftJoin('benefit_templates as bt', 'bt.id', '=', 'logs.template_id')
            ->select([
                'logs.id',
                'logs.usage_no',
                'logs.member_benefit_id',
                'logs.benefit_no',
                'logs.template_id',
                'logs.user_id',
                'logs.action_type',
                'logs.quantity',
                'logs.before_balance',
                'logs.after_balance',
                'logs.source_module',
                'logs.source_type',
                'logs.source_id',
                'logs.source_no',
                'logs.operator_type',
                'logs.operator_id',
                'logs.remark',
                'logs.occurred_at',
                'logs.created_at',
                'bt.template_no',
                'bt.name as template_name',
                'bt.benefit_type',
            ]);

        if ($templateId !== null) {
            $query->where('logs.template_id', $templateId);
        }

        $items = $query
            ->orderByDesc('logs.id')
            ->limit($limit)
            ->get()
            ->map(static fn (object $record): array => [
                'id' => (int) $record->id,
                'usage_no' => (string) $record->usage_no,
                'template_id' => $record->template_id !== null ? (int) $record->template_id : null,
                'template_no' => $record->template_no !== null ? (string) $record->template_no : null,
                'template_name' => $record->template_name !== null ? (string) $record->template_name : null,
                'benefit_type' => $record->benefit_type !== null ? (string) $record->benefit_type : null,
                'benefit_no' => (string) $record->benefit_no,
                'member_benefit_id' => (int) $record->member_benefit_id,
                'user_id' => (int) $record->user_id,
                'action_type' => (string) $record->action_type,
                'quantity' => (int) $record->quantity,
                'before_balance' => (int) $record->before_balance,
                'after_balance' => (int) $record->after_balance,
                'source_module' => (string) $record->source_module,
                'source_type' => (string) $record->source_type,
                'source_id' => $record->source_id,
                'source_no' => $record->source_no !== null ? (string) $record->source_no : null,
                'operator_type' => $record->operator_type !== null ? (string) $record->operator_type : null,
                'operator_id' => $record->operator_id !== null ? (int) $record->operator_id : null,
                'remark' => $record->remark !== null ? (string) $record->remark : null,
                'occurred_at' => $record->occurred_at !== null ? (string) $record->occurred_at : null,
                'created_at' => $record->created_at !== null ? (string) $record->created_at : null,
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function writeoffLogs(?int $templateId = null, int $limit = 50): array
    {
        $query = DB::table('third_party_coupon_logs as logs')
            ->leftJoin('stores as stores', 'stores.id', '=', 'logs.store_id')
            ->leftJoin('benefit_templates as bt', function ($join): void {
                $join->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(bt.rule_snapshot, '$.third_party_mapping.channel_type')) = logs.channel_type");
            })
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
                'logs.occurred_at',
                'logs.created_at',
                'stores.name as store_name',
                'bt.id as template_id',
                'bt.template_no',
                'bt.name as template_name',
            ]);

        if ($templateId !== null) {
            $template = DB::table('benefit_templates')->where('id', $templateId)->first();
            if ($template !== null) {
                $ruleSnapshot = $this->decodeJson($template->rule_snapshot);
                $mapping = is_array($ruleSnapshot['third_party_mapping'] ?? null) ? $ruleSnapshot['third_party_mapping'] : [];
                $channelType = trim((string) ($mapping['channel_type'] ?? ''));
                if ($channelType !== '') {
                    $query->where('logs.channel_type', $channelType);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $items = $query
            ->orderByDesc('logs.id')
            ->limit($limit)
            ->get()
            ->map(static fn (object $record): array => [
                'id' => (int) $record->id,
                'log_no' => (string) $record->log_no,
                'template_id' => $record->template_id !== null ? (int) $record->template_id : null,
                'template_no' => $record->template_no !== null ? (string) $record->template_no : null,
                'template_name' => $record->template_name !== null ? (string) $record->template_name : null,
                'channel_type' => (string) $record->channel_type,
                'action_type' => (string) $record->action_type,
                'request_no' => (string) $record->request_no,
                'voucher_code' => (string) $record->voucher_code,
                'verify_id' => $record->verify_id !== null ? (string) $record->verify_id : null,
                'user_id' => (int) $record->user_id,
                'store_id' => (int) $record->store_id,
                'store_name' => $record->store_name !== null ? (string) $record->store_name : null,
                'successful' => (bool) $record->successful,
                'status' => (string) $record->status,
                'message' => $record->message !== null ? (string) $record->message : null,
                'occurred_at' => $record->occurred_at !== null ? (string) $record->occurred_at : null,
                'created_at' => $record->created_at !== null ? (string) $record->created_at : null,
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function anomalies(array $filters = []): array
    {
        $items = [];

        $activeTemplates = DB::table('benefit_templates')
            ->where('status', BenefitTemplateStatus::ACTIVE->value)
            ->get();

        foreach ($activeTemplates as $record) {
            $snapshot = $this->decodeJson($record->rule_snapshot);
            $validation = $this->cardRuleValidator->validateTemplate($this->templateRecordToArray($record), $snapshot);

            foreach ($validation['issues'] as $issue) {
                if (($issue['level'] ?? 'info') === 'info') {
                    continue;
                }

                $items[] = [
                    'template_id' => (int) $record->id,
                    'template_no' => (string) $record->template_no,
                    'template_name' => (string) $record->name,
                    'benefit_type' => (string) $record->benefit_type,
                    'level' => (string) $issue['level'],
                    'code' => (string) $issue['code'],
                    'message' => (string) $issue['message'],
                    'source' => 'template_validation',
                ];
            }

            $reservationWindow = is_array($snapshot['reservation_window'] ?? null) ? $snapshot['reservation_window'] : [];
            if ($record->benefit_type === BenefitType::COUPON->value && $reservationWindow === []) {
                $items[] = [
                    'template_id' => (int) $record->id,
                    'template_no' => (string) $record->template_no,
                    'template_name' => (string) $record->name,
                    'benefit_type' => (string) $record->benefit_type,
                    'level' => 'critical',
                    'code' => 'reservation_window_required',
                    'message' => '优惠券模板缺少预约时段限制，无法准确表达“限制预约时段”。',
                    'source' => 'business_rule',
                ];
            }
        }

        $failedWriteoffs = DB::table('third_party_coupon_logs')
            ->select('channel_type', 'voucher_code', DB::raw('COUNT(*) as failed_count'))
            ->where('successful', false)
            ->groupBy('channel_type', 'voucher_code')
            ->havingRaw('COUNT(*) >= 3')
            ->limit(20)
            ->get();

        foreach ($failedWriteoffs as $failed) {
            $items[] = [
                'template_id' => null,
                'template_no' => null,
                'template_name' => null,
                'benefit_type' => 'third_party_coupon',
                'level' => 'warning',
                'code' => 'repeated_writeoff_failure',
                'message' => sprintf(
                    '第三方券 %s/%s 连续失败 %d 次，建议排查渠道映射与核销参数。',
                    (string) $failed->channel_type,
                    (string) $failed->voucher_code,
                    (int) $failed->failed_count,
                ),
                'source' => 'writeoff_logs',
            ];
        }

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param object $record
     * @return array<string, mixed>
     */
    private function mapTemplateSummary(object $record): array
    {
        $ruleSnapshot = $this->decodeJson($record->rule_snapshot);
        $validation = $this->cardRuleValidator->validateTemplate($this->templateRecordToArray($record), $ruleSnapshot);
        $thirdPartyMapping = is_array($ruleSnapshot['third_party_mapping'] ?? null) ? $ruleSnapshot['third_party_mapping'] : [];

        return [
            'id' => (int) $record->id,
            'template_no' => (string) $record->template_no,
            'benefit_type' => (string) $record->benefit_type,
            'name' => (string) $record->name,
            'status' => (string) $record->status,
            'stock_total' => (int) ($record->stock_total ?? 0),
            'stock_used' => (int) ($record->stock_used ?? 0),
            'claim_limit_per_user' => (int) ($record->claim_limit_per_user ?? 0),
            'valid_from' => $record->valid_from !== null ? (string) $record->valid_from : null,
            'valid_until' => $record->valid_until !== null ? (string) $record->valid_until : null,
            'legacy_card_id' => $record->legacy_card_id !== null ? (int) $record->legacy_card_id : null,
            'legacy_store_name' => $record->legacy_store_name !== null ? (string) $record->legacy_store_name : null,
            'rule_snapshot' => $ruleSnapshot,
            'claim_window' => $ruleSnapshot['claim_window'] ?? null,
            'reservation_window' => $ruleSnapshot['reservation_window'] ?? null,
            'applicable_store_ids' => $this->numericList($ruleSnapshot['applicable_store_ids'] ?? []),
            'applicable_room_type_ids' => $this->numericList($ruleSnapshot['applicable_room_type_ids'] ?? []),
            'third_party_mapping' => $thirdPartyMapping,
            'validation' => $validation,
            'updated_at' => $record->updated_at !== null ? (string) $record->updated_at : null,
        ];
    }

    /**
     * @param object $record
     * @return array<string, mixed>
     */
    private function mapTemplateDetail(object $record): array
    {
        $summary = $this->mapTemplateSummary($record);

        $storeBindings = DB::table('stores')
            ->whereIn('id', $summary['applicable_store_ids'])
            ->select(['id', 'name', 'status'])
            ->orderBy('name')
            ->get()
            ->map(static fn (object $item): array => [
                'id' => (int) $item->id,
                'name' => (string) $item->name,
                'status' => (string) $item->status,
            ])
            ->values()
            ->all();

        $roomTypeBindings = DB::table('room_types')
            ->whereIn('id', $summary['applicable_room_type_ids'])
            ->select(['id', 'store_id', 'name', 'business_type'])
            ->orderBy('name')
            ->get()
            ->map(static fn (object $item): array => [
                'id' => (int) $item->id,
                'store_id' => (int) $item->store_id,
                'name' => (string) $item->name,
                'business_type' => (string) $item->business_type,
            ])
            ->values()
            ->all();

        $thirdPartyStoreBindings = [];
        if (($summary['third_party_mapping']['channel_type'] ?? '') !== '') {
            $thirdPartyStoreBindings = DB::table('store_third_party_bindings')
                ->where('channel', (string) $summary['third_party_mapping']['channel_type'])
                ->select([
                    'id',
                    'store_id',
                    'channel',
                    'business_type',
                    'binding_status',
                    'external_store_id',
                    'external_shop_id',
                    'external_org_id',
                    'bound_at',
                    'updated_at',
                ])
                ->orderByDesc('updated_at')
                ->limit(50)
                ->get()
                ->map(static fn (object $binding): array => [
                    'id' => (int) $binding->id,
                    'store_id' => (int) $binding->store_id,
                    'channel' => (string) $binding->channel,
                    'business_type' => (string) $binding->business_type,
                    'binding_status' => (string) $binding->binding_status,
                    'external_store_id' => $binding->external_store_id,
                    'external_shop_id' => $binding->external_shop_id,
                    'external_org_id' => $binding->external_org_id,
                    'bound_at' => $binding->bound_at !== null ? (string) $binding->bound_at : null,
                    'updated_at' => $binding->updated_at !== null ? (string) $binding->updated_at : null,
                ])
                ->values()
                ->all();
        }

        $summary['bindings'] = [
            'stores' => $storeBindings,
            'room_types' => $roomTypeBindings,
            'third_party_stores' => $thirdPartyStoreBindings,
        ];

        return $summary;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(array $payload, ?int $templateId = null): array
    {
        $templateNo = trim((string) ($payload['template_no'] ?? ''));
        if ($templateNo === '') {
            $templateNo = 'BENEFIT-'.Str::upper((string) Str::ulid());
        }

        $benefitType = trim((string) ($payload['benefit_type'] ?? 'coupon'));
        if (!in_array($benefitType, array_map(static fn (BenefitType $type): string => $type->value, BenefitType::cases()), true)) {
            throw new RuntimeException('不支持的权益类型。');
        }

        $status = trim((string) ($payload['status'] ?? BenefitTemplateStatus::DRAFT->value));
        if (!in_array($status, array_map(static fn (BenefitTemplateStatus $item): string => $item->value, BenefitTemplateStatus::cases()), true)) {
            throw new RuntimeException('不支持的模板状态。');
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('模板名称不能为空。');
        }

        $duplicate = DB::table('benefit_templates')
            ->where('template_no', $templateNo);

        if ($templateId !== null) {
            $duplicate->where('id', '<>', $templateId);
        }

        if ($duplicate->exists()) {
            throw new RuntimeException('模板编号已存在，请更换后再保存。');
        }

        $ruleSnapshot = is_array($payload['rule_snapshot'] ?? null) ? $payload['rule_snapshot'] : [];
        $ruleSnapshot['claim_window'] = $this->normalizeWindow($ruleSnapshot['claim_window'] ?? null);
        $ruleSnapshot['reservation_window'] = $this->normalizeWindow($ruleSnapshot['reservation_window'] ?? null);
        $ruleSnapshot['applicable_store_ids'] = $this->numericList($ruleSnapshot['applicable_store_ids'] ?? []);
        $ruleSnapshot['applicable_room_type_ids'] = $this->numericList($ruleSnapshot['applicable_room_type_ids'] ?? []);
        $ruleSnapshot['usage_time_ranges'] = $this->normalizeTimeRangeList($ruleSnapshot['usage_time_ranges'] ?? []);
        $ruleSnapshot['claim_channels'] = $this->stringList($ruleSnapshot['claim_channels'] ?? []);
        $ruleSnapshot['writeoff_policy'] = is_array($ruleSnapshot['writeoff_policy'] ?? null) ? $ruleSnapshot['writeoff_policy'] : [];
        $ruleSnapshot['third_party_mapping'] = $this->normalizeThirdPartyMapping($ruleSnapshot['third_party_mapping'] ?? null);

        $templateSnapshot = [
            'benefit_type' => $benefitType,
            'status' => $status,
            'valid_from' => $payload['valid_from'] ?? null,
            'valid_until' => $payload['valid_until'] ?? null,
        ];
        $validation = $this->cardRuleValidator->validateTemplate($templateSnapshot, $ruleSnapshot);

        if ($validation['status'] === 'failed' && $status === BenefitTemplateStatus::ACTIVE->value) {
            throw new RuntimeException('当前模板存在规则校验错误，无法直接启用。');
        }

        return [
            'template_no' => $templateNo,
            'benefit_type' => $benefitType,
            'name' => $name,
            'status' => $status,
            'stock_total' => max(0, (int) ($payload['stock_total'] ?? 0)),
            'stock_used' => max(0, (int) ($payload['stock_used'] ?? 0)),
            'claim_limit_per_user' => max(0, (int) ($payload['claim_limit_per_user'] ?? 0)),
            'rule_snapshot' => $ruleSnapshot,
            'valid_from' => $this->nullableDateTime($payload['valid_from'] ?? null),
            'valid_until' => $this->nullableDateTime($payload['valid_until'] ?? null),
            'legacy_card_id' => ($payload['legacy_card_id'] ?? null) !== null && $payload['legacy_card_id'] !== ''
                ? (int) $payload['legacy_card_id']
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeWindow(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $dailyRanges = [];
        if (is_array($value['daily_ranges'] ?? null)) {
            foreach ($value['daily_ranges'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $start = trim((string) ($item['start'] ?? ''));
                $end = trim((string) ($item['end'] ?? ''));
                if ($start === '' || $end === '') {
                    continue;
                }

                $dailyRanges[] = [
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        return [
            'mode' => trim((string) ($value['mode'] ?? 'always')),
            'start_at' => $this->nullableDateTime($value['start_at'] ?? null),
            'end_at' => $this->nullableDateTime($value['end_at'] ?? null),
            'weekdays' => $this->numericList($value['weekdays'] ?? []),
            'daily_ranges' => $dailyRanges,
            'holiday_policy' => trim((string) ($value['holiday_policy'] ?? 'include')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeThirdPartyMapping(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return [
            'channel_type' => trim((string) ($value['channel_type'] ?? '')),
            'external_product_id' => trim((string) ($value['external_product_id'] ?? '')),
            'external_sku_id' => trim((string) ($value['external_sku_id'] ?? '')),
            'mapped_store_ids' => $this->numericList($value['mapped_store_ids'] ?? []),
            'mapped_goods_codes' => $this->stringList($value['mapped_goods_codes'] ?? []),
            'settlement_mode' => trim((string) ($value['settlement_mode'] ?? '')),
        ];
    }

    /**
     * @return list<array{start:string,end:string}>
     */
    private function normalizeTimeRangeList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ranges = [];
        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $start = trim((string) ($item['start'] ?? ''));
            $end = trim((string) ($item['end'] ?? ''));
            if ($start === '' || $end === '') {
                continue;
            }

            $ranges[] = ['start' => $start, 'end' => $end];
        }

        return $ranges;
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

    private function nullableDateTime(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));

        return $raw === '' ? null : $raw;
    }

    /**
     * @param object $record
     * @return array<string, mixed>
     */
    private function templateRecordToArray(object $record): array
    {
        return [
            'id' => $record->id ?? null,
            'template_no' => $record->template_no ?? null,
            'benefit_type' => $record->benefit_type ?? null,
            'name' => $record->name ?? null,
            'status' => $record->status ?? null,
            'valid_from' => $record->valid_from ?? null,
            'valid_until' => $record->valid_until ?? null,
        ];
    }
}
