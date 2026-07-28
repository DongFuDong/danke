<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Billing\Application\Services\MonetaryBreakdownAssembler;
use App\Modules\Billing\Application\Services\ProfitSharingCalculator;
use App\Modules\Billing\Application\Services\SettlementBasisCalculator;
use App\Modules\Billing\Application\Services\SettlementReversalGenerator;
use App\Modules\Settlement\Domain\Events\RefundSucceededForSettlement;

class SettlementCalculator
{
    public function __construct(
        private readonly ?SettlementBasisCalculator $settlementBasisCalculator = null,
        private readonly ?ProfitSharingCalculator $profitSharingCalculator = null,
        private readonly ?MonetaryBreakdownAssembler $monetaryBreakdownAssembler = null,
        private readonly ?SettlementReversalGenerator $settlementReversalGenerator = null,
    ) {
    }

    /**
     * @param array<string, mixed> $eventPayload
     * @param array<string, mixed> $ruleVersion
     * @return array<string, mixed>
     */
    public function calculateOrderCompletion(array $eventPayload, array $ruleVersion): array
    {
        $basis = $this->settlementBasisCalculator()
            ->calculate($eventPayload, $ruleVersion);
        $sharing = $this->profitSharingCalculator()
            ->calculate($basis, $ruleVersion);
        $grossAmount = $basis['settlement_base_amount'];
        $platformAmount = $sharing['platform']['amount'];
        $franchiseeAmount = $sharing['store']['amount'];
        $agentAmount = $sharing['agent']['amount'];

        return [
            'entry_no' => $this->readString($eventPayload, 'entry_no')
                ?? sprintf('STE-%s', $this->readString($eventPayload, 'order_no') ?? 'draft'),
            'entry_type' => 'order_completion',
            'status' => 'pending_posting',
            'rule_code' => $ruleVersion['rule_code'] ?? 'default-settlement-rule',
            'rule_version_id' => $ruleVersion['id'] ?? null,
            'rule_version_no' => $ruleVersion['version_no'] ?? null,
            'franchisee_id' => $eventPayload['franchisee_id'] ?? null,
            'agent_franchisee_id' => $eventPayload['agent_franchisee_id'] ?? null,
            'store_id' => $eventPayload['store_id'] ?? null,
            'order_no' => $eventPayload['order_no'] ?? null,
            'gross_amount' => $grossAmount,
            'platform_amount' => $platformAmount,
            'franchisee_amount' => $franchiseeAmount,
            'agent_amount' => $agentAmount,
            'source_module' => $eventPayload['source_module'] ?? 'order',
            'source_type' => $eventPayload['source_type'] ?? 'order_completed',
            'source_id' => $eventPayload['source_id'] ?? ($eventPayload['order_no'] ?? null),
            'monetary_breakdown' => $this->monetaryBreakdownAssembler()->assemble(
                surface: 'settlement_entry',
                deduction: $basis,
                allocation: $sharing,
                settlementImpact: ['entry_type' => 'order_completion'],
            ),
            'notes' => [
                'Settlement entries are append-only facts.',
                'Order modules must emit settlement events instead of mutating franchisee wallets directly.',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    public function buildRefundReversal(array $entry, string $refundAmount): array
    {
        return [
            'entry_no' => sprintf('%s-RVS', (string) ($entry['entry_no'] ?? 'STE-draft')),
            'entry_type' => 'refund_reversal',
            'status' => 'pending_reversal',
            'related_entry_no' => $entry['entry_no'] ?? null,
            'refund_amount' => $this->normalizeAmount($refundAmount),
            'rule_code' => $entry['rule_code'] ?? null,
            'rule_version_id' => $entry['rule_version_id'] ?? null,
            'rule_version_no' => $entry['rule_version_no'] ?? null,
            'source_module' => 'refund',
            'source_type' => 'refund_succeeded',
            'source_id' => $entry['source_id'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $settlementEntry
     * @return array<string, mixed>
     */
    public function buildRefundReversalFromEvent(RefundSucceededForSettlement $event, array $settlementEntry): array
    {
        return $this->settlementReversalGenerator()->generate($event, $settlementEntry);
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

    private function normalizeRatio(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function ratioAmount(int $grossCents, float $ratio): string
    {
        return number_format(($grossCents * $ratio) / 100, 2, '.', '');
    }

    private function settlementBasisCalculator(): SettlementBasisCalculator
    {
        return $this->settlementBasisCalculator ?? new SettlementBasisCalculator();
    }

    private function profitSharingCalculator(): ProfitSharingCalculator
    {
        return $this->profitSharingCalculator ?? new ProfitSharingCalculator(
            new \App\Modules\Billing\Application\Services\DefaultPlatformCommissionStrategy(),
            new \App\Modules\Billing\Application\Services\DefaultAgentProfitSharingStrategy(),
            new \App\Modules\Billing\Application\Services\DefaultStoreRevenueStrategy(),
        );
    }

    private function monetaryBreakdownAssembler(): MonetaryBreakdownAssembler
    {
        return $this->monetaryBreakdownAssembler ?? new MonetaryBreakdownAssembler();
    }

    private function settlementReversalGenerator(): SettlementReversalGenerator
    {
        return $this->settlementReversalGenerator ?? new SettlementReversalGenerator();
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
