<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use Illuminate\Support\Facades\DB;

class FranchiseeRevenueSharingService
{
    /**
     * @return array<string, mixed>
     */
    public function getConfig(int $franchiseeId, string $franchiseeName = '', ?int $legacyComId = null): array
    {
        $rule = $this->findRule($franchiseeId);

        if ($rule === null) {
            return $this->defaultConfig($franchiseeId, $franchiseeName, $legacyComId);
        }

        $version = $this->findCurrentVersion($rule);
        $payload = $this->transformRuleConfig($rule, $version, true);
        $payload['history'] = $this->listHistory($franchiseeId, 10);

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateConfig(
        int $franchiseeId,
        string $franchiseeName,
        ?int $legacyComId,
        ?int $agentFranchiseeId,
        array $payload
    ): array {
        $rule = $this->findRule($franchiseeId);
        $before = $rule !== null
            ? $this->transformRuleConfig($rule, $this->findCurrentVersion($rule), true)
            : null;

        $normalized = $this->normalizePayload($franchiseeId, $franchiseeName, $legacyComId, $payload);
        $now = now();

        DB::transaction(function () use (
            $franchiseeId,
            $franchiseeName,
            $legacyComId,
            $agentFranchiseeId,
            $payload,
            $normalized,
            $before,
            $rule,
            $now
        ): void {
            $ruleId = $rule['id'] ?? null;
            $ruleCode = $rule['rule_code'] ?? $normalized['rule_code'];

            if ($ruleId === null) {
                $ruleId = (int) DB::table('settlement_rules')->insertGetId([
                    'rule_code' => $ruleCode,
                    'rule_name' => $normalized['rule_name'],
                    'status' => 'active',
                    'rule_scope' => 'franchisee',
                    'franchisee_id' => $franchiseeId,
                    'agent_franchisee_id' => $agentFranchiseeId,
                    'current_version_id' => null,
                    'description' => $normalized['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('settlement_rules')
                    ->where('id', $ruleId)
                    ->update([
                        'rule_name' => $normalized['rule_name'],
                        'status' => 'active',
                        'agent_franchisee_id' => $agentFranchiseeId,
                        'description' => $normalized['description'],
                        'updated_at' => $now,
                    ]);
            }

            $versionNo = (int) DB::table('settlement_rule_versions')
                ->where('rule_id', $ruleId)
                ->max('version_no');
            $versionNo++;

            $versionTag = sprintf('%s-v%d', $ruleCode, $versionNo);

            $versionId = (int) DB::table('settlement_rule_versions')->insertGetId([
                'rule_id' => $ruleId,
                'rule_code' => $ruleCode,
                'version_no' => $versionNo,
                'version_tag' => $versionTag,
                'status' => 'frozen',
                'settlement_base_mode' => $normalized['settlement_base_mode'],
                'include_principal_balance_flag' => $normalized['include_principal_balance_flag'],
                'include_gift_balance_flag' => $normalized['include_gift_balance_flag'],
                'include_third_party_subsidy_flag' => $normalized['include_third_party_subsidy_flag'],
                'platform_rate' => $normalized['platform_rate'],
                'franchisee_rate' => $normalized['franchisee_rate'],
                'agent_rate' => $normalized['agent_rate'],
                'withdraw_fee_ratio' => $normalized['withdraw_fee_ratio'],
                'agent_withdraw_fee_ratio' => $normalized['agent_withdraw_fee_ratio'],
                'effective_range' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'frozen_payload' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'legacy_com_id' => $legacyComId,
                'legacy_staff_store_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('settlement_rules')
                ->where('id', $ruleId)
                ->update([
                    'current_version_id' => $versionId,
                    'updated_at' => $now,
                ]);

            $after = $normalized + [
                'rule_id' => $ruleId,
                'status' => 'active',
                'version_id' => $versionId,
                'version_no' => $versionNo,
                'version_tag' => $versionTag,
                'updated_at' => $now->toDateTimeString(),
                'history' => [],
            ];

            DB::table('settlement_rule_logs')->insert([
                'rule_id' => $ruleId,
                'rule_version_id' => $versionId,
                'rule_code' => $ruleCode,
                'action' => $before === null ? 'created' : 'updated',
                'operator_user_id' => isset($payload['operator_user_id']) && $payload['operator_user_id'] !== null
                    ? (int) $payload['operator_user_id']
                    : null,
                'before_snapshot' => $before !== null
                    ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    : null,
                'after_snapshot' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'remark' => $this->nullableString($payload['remark'] ?? null),
                'occurred_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return $this->getConfig($franchiseeId, $franchiseeName, $legacyComId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listHistory(int $franchiseeId, int $limit = 20): array
    {
        return DB::table('settlement_rule_logs')
            ->join('settlement_rules', 'settlement_rules.id', '=', 'settlement_rule_logs.rule_id')
            ->where('settlement_rules.franchisee_id', $franchiseeId)
            ->where('settlement_rules.rule_scope', 'franchisee')
            ->orderByDesc('settlement_rule_logs.occurred_at')
            ->orderByDesc('settlement_rule_logs.id')
            ->limit($limit)
            ->get([
                'settlement_rule_logs.id',
                'settlement_rule_logs.rule_id',
                'settlement_rule_logs.rule_version_id',
                'settlement_rule_logs.rule_code',
                'settlement_rule_logs.action',
                'settlement_rule_logs.operator_user_id',
                'settlement_rule_logs.before_snapshot',
                'settlement_rule_logs.after_snapshot',
                'settlement_rule_logs.remark',
                'settlement_rule_logs.occurred_at',
            ])
            ->map(function ($record): array {
                return [
                    'id' => (int) $record->id,
                    'rule_id' => $record->rule_id !== null ? (int) $record->rule_id : null,
                    'rule_version_id' => $record->rule_version_id !== null ? (int) $record->rule_version_id : null,
                    'rule_code' => (string) $record->rule_code,
                    'action' => (string) $record->action,
                    'operator_user_id' => $record->operator_user_id !== null ? (int) $record->operator_user_id : null,
                    'before_snapshot' => $this->decodeJson($record->before_snapshot),
                    'after_snapshot' => $this->decodeJson($record->after_snapshot),
                    'remark' => $record->remark !== null ? (string) $record->remark : null,
                    'occurred_at' => $record->occurred_at,
                ];
            })
            ->all();
    }

    /**
     * @param array<string, mixed>|null $rule
     * @param array<string, mixed>|null $version
     * @return array<string, mixed>
     */
    private function transformRuleConfig(?array $rule, ?array $version, bool $exists): array
    {
        return [
            'exists' => $exists,
            'rule_id' => $rule['id'] ?? null,
            'rule_code' => $rule['rule_code'] ?? null,
            'rule_name' => $rule['rule_name'] ?? null,
            'status' => $rule['status'] ?? 'draft',
            'description' => $rule['description'] ?? null,
            'version_id' => $version['id'] ?? null,
            'version_no' => $version['version_no'] ?? null,
            'version_tag' => $version['version_tag'] ?? null,
            'settlement_base_mode' => $version['settlement_base_mode'] ?? 'channel_paid_only',
            'include_principal_balance_flag' => (bool) ($version['include_principal_balance_flag'] ?? false),
            'include_gift_balance_flag' => (bool) ($version['include_gift_balance_flag'] ?? false),
            'include_third_party_subsidy_flag' => (bool) ($version['include_third_party_subsidy_flag'] ?? false),
            'platform_rate' => $this->decimal($version['platform_rate'] ?? 0),
            'franchisee_rate' => $this->decimal($version['franchisee_rate'] ?? 0),
            'agent_rate' => $this->decimal($version['agent_rate'] ?? 0),
            'withdraw_fee_ratio' => $this->decimal($version['withdraw_fee_ratio'] ?? 0),
            'agent_withdraw_fee_ratio' => $this->decimal($version['agent_withdraw_fee_ratio'] ?? 0),
            'updated_at' => $version['updated_at'] ?? $rule['updated_at'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(int $franchiseeId, string $franchiseeName, ?int $legacyComId, array $payload): array
    {
        return [
            'rule_code' => sprintf('franchisee-%d-revenue-sharing', $franchiseeId),
            'rule_name' => $this->nullableString($payload['rule_name'] ?? null)
                ?? trim($franchiseeName) . ' Revenue Sharing',
            'description' => $this->nullableString($payload['description'] ?? null),
            'settlement_base_mode' => $this->nullableString($payload['settlement_base_mode'] ?? null) ?? 'channel_paid_only',
            'include_principal_balance_flag' => (bool) ($payload['include_principal_balance_flag'] ?? false),
            'include_gift_balance_flag' => (bool) ($payload['include_gift_balance_flag'] ?? false),
            'include_third_party_subsidy_flag' => (bool) ($payload['include_third_party_subsidy_flag'] ?? false),
            'platform_rate' => $this->decimal($payload['platform_rate'] ?? 0),
            'franchisee_rate' => $this->decimal($payload['franchisee_rate'] ?? 0),
            'agent_rate' => $this->decimal($payload['agent_rate'] ?? 0),
            'withdraw_fee_ratio' => $this->decimal($payload['withdraw_fee_ratio'] ?? 0),
            'agent_withdraw_fee_ratio' => $this->decimal($payload['agent_withdraw_fee_ratio'] ?? 0),
            'legacy_com_id' => $legacyComId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultConfig(int $franchiseeId, string $franchiseeName, ?int $legacyComId): array
    {
        return [
            'exists' => false,
            'rule_id' => null,
            'rule_code' => sprintf('franchisee-%d-revenue-sharing', $franchiseeId),
            'rule_name' => (trim($franchiseeName) !== '' ? trim($franchiseeName) : ('Franchisee #' . $franchiseeId)) . ' Revenue Sharing',
            'status' => 'draft',
            'description' => null,
            'version_id' => null,
            'version_no' => null,
            'version_tag' => null,
            'settlement_base_mode' => 'channel_paid_only',
            'include_principal_balance_flag' => false,
            'include_gift_balance_flag' => false,
            'include_third_party_subsidy_flag' => false,
            'platform_rate' => $this->decimal(0),
            'franchisee_rate' => $this->decimal(0),
            'agent_rate' => $this->decimal(0),
            'withdraw_fee_ratio' => $this->decimal(0),
            'agent_withdraw_fee_ratio' => $this->decimal(0),
            'updated_at' => null,
            'history' => [],
            'legacy_com_id' => $legacyComId,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRule(int $franchiseeId): ?array
    {
        $record = DB::table('settlement_rules')
            ->where('franchisee_id', $franchiseeId)
            ->where('rule_scope', 'franchisee')
            ->orderByDesc('id')
            ->first();

        return $record !== null ? (array) $record : null;
    }

    /**
     * @param array<string, mixed> $rule
     * @return array<string, mixed>|null
     */
    private function findCurrentVersion(array $rule): ?array
    {
        $query = DB::table('settlement_rule_versions')
            ->where('rule_id', (int) $rule['id']);

        if (($rule['current_version_id'] ?? null) !== null) {
            $query->where('id', (int) $rule['current_version_id']);
        } else {
            $query->orderByDesc('version_no');
        }

        $record = $query->first();

        return $record !== null ? (array) $record : null;
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 4, '.', '');
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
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
