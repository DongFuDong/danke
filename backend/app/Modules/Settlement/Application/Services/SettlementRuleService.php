<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

class SettlementRuleService
{
    /**
     * @var array<string, int>
     */
    private array $versionCounters = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $versions = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $logs = [];

    private int $nextVersionId = 1;

    /**
     * @param array<string, mixed> $ruleDraft
     * @return array<string, mixed>
     */
    public function freezeVersion(array $ruleDraft): array
    {
        $ruleCode = $this->readString($ruleDraft, 'rule_code') ?? 'default-settlement-rule';
        $nextVersionNo = ($this->versionCounters[$ruleCode] ?? 0) + 1;
        $this->versionCounters[$ruleCode] = $nextVersionNo;

        $snapshot = [
            'id' => $this->nextVersionId++,
            'rule_code' => $ruleCode,
            'rule_name' => $this->readString($ruleDraft, 'rule_name') ?? 'Default Settlement Rule',
            'version_no' => $nextVersionNo,
            'version_tag' => sprintf('%s-v%d', $ruleCode, $nextVersionNo),
            'status' => 'frozen',
            'settlement_base_mode' => $this->readString($ruleDraft, 'settlement_base_mode') ?? 'channel_paid_only',
            'include_principal_balance_flag' => (bool) ($ruleDraft['include_principal_balance_flag'] ?? false),
            'include_gift_balance_flag' => (bool) ($ruleDraft['include_gift_balance_flag'] ?? false),
            'include_third_party_subsidy_flag' => (bool) ($ruleDraft['include_third_party_subsidy_flag'] ?? false),
            'beneficiary_type' => $this->readString($ruleDraft, 'beneficiary_type') ?? 'franchisee',
            'platform_rate' => $this->normalizeAmount($ruleDraft['platform_rate'] ?? '0.00'),
            'franchisee_rate' => $this->normalizeAmount($ruleDraft['franchisee_rate'] ?? '0.00'),
            'agent_rate' => $this->normalizeAmount($ruleDraft['agent_rate'] ?? '0.00'),
            'withdraw_fee_ratio' => $this->normalizeAmount($ruleDraft['withdraw_fee_ratio'] ?? '0.00'),
            'effective_range' => is_array($ruleDraft['effective_range'] ?? null) ? $ruleDraft['effective_range'] : [],
            'frozen_payload' => $ruleDraft,
            'created_at' => $ruleDraft['created_at'] ?? date(DATE_ATOM),
        ];

        $this->versions[] = $snapshot;
        $this->logs[] = [
            'rule_code' => $ruleCode,
            'action' => 'freeze_version',
            'version_no' => $nextVersionNo,
            'after' => $snapshot,
            'occurred_at' => $snapshot['created_at'],
        ];

        return $snapshot;
    }

    /**
     * @param array<string, mixed> $legacyComRow
     * @param array<string, mixed>|null $legacyStaffStoreRow
     * @return array<string, mixed>
     */
    public function legacyMapping(array $legacyComRow, ?array $legacyStaffStoreRow = null): array
    {
        return [
            'legacy_tables' => ['hy_com', 'hy_staff_store'],
            'rule_code' => sprintf('legacy-com-%s', $legacyComRow['id'] ?? 'draft'),
            'franchisee_rate' => $this->normalizeAmount($legacyComRow['sell_ratio'] ?? '0.00'),
            'agent_rate' => $this->normalizeAmount(
                $legacyStaffStoreRow['rate']
                    ?? $legacyComRow['agent_sell_ratio']
                    ?? '0.00'
            ),
            'withdraw_fee_ratio' => $this->normalizeAmount($legacyComRow['withdraw_ratio'] ?? '0.00'),
            'agent_withdraw_fee_ratio' => $this->normalizeAmount($legacyComRow['agent_withdraw_ratio'] ?? '0.00'),
            'notes' => [
                'Settlement rule versions must freeze ratios per hit, not read mutable hy_com columns later.',
                'hy_staff_store.rate migrates into settlement_rule_versions.agent_rate only.',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function versions(): array
    {
        return $this->versions;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function logs(): array
    {
        return $this->logs;
    }

    private function normalizeAmount(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function readString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
