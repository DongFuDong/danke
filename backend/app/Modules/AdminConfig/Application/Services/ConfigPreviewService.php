<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Services;

use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Settlement\Application\Services\SettlementCalculator;

class ConfigPreviewService
{
    public function __construct(
        private readonly BillingApplicationService $billingApplicationService,
        private readonly SettlementCalculator $settlementCalculator,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function preview(array $payload): array
    {
        $quotePayload = is_array($payload['quote_payload'] ?? null)
            ? $payload['quote_payload']
            : $payload;
        $quotePreview = $this->billingApplicationService->previewBeforeOrderCreate($quotePayload);
        $billingEnginePreview = $this->billingApplicationService->preview($quotePayload);

        $baselineRule = $this->normalizeSettlementRule((array) ($payload['baseline_settlement_rule'] ?? []));
        $candidateRule = $this->normalizeSettlementRule(
            (array) ($payload['candidate_settlement_rule'] ?? $baselineRule)
        );
        $settlementEvent = [
            'entry_no' => (string) ($payload['entry_no'] ?? 'CFG-PREVIEW'),
            'order_no' => (string) ($payload['order_no'] ?? 'CFG-PREVIEW'),
            'store_id' => $quotePayload['store_id'] ?? null,
            'franchisee_id' => $payload['franchisee_id'] ?? ($quotePayload['franchisee_id'] ?? null),
            'agent_franchisee_id' => $payload['agent_franchisee_id'] ?? null,
            'channel_paid_amount' => $quotePreview['billing_result']['final_amount']
                ?? $billingEnginePreview['final_amount']
                ?? '0.00',
            'principal_balance_paid_amount' => $quotePreview['billing_result']['principal_balance_paid_amount'] ?? '0.00',
            'gift_balance_paid_amount' => $quotePreview['billing_result']['gift_balance_paid_amount'] ?? '0.00',
            'third_party_subsidy_amount' => $payload['third_party_subsidy_amount'] ?? '0.00',
        ];

        $baselinePreview = $this->settlementCalculator->calculateOrderCompletion($settlementEvent, $baselineRule);
        $candidatePreview = $this->settlementCalculator->calculateOrderCompletion($settlementEvent, $candidateRule);

        return [
            'module' => 'AdminConfig',
            'surface' => 'config_preview',
            'status' => 'ready',
            'quote_preview' => $quotePreview,
            'billing_engine_preview' => $billingEnginePreview,
            'price_breakdown' => (array) ($quotePreview['price_breakdown'] ?? []),
            'settlement_preview' => [
                'baseline' => $baselinePreview,
                'candidate' => $candidatePreview,
                'diff_summary' => $this->buildDiffSummary($baselinePreview, $candidatePreview),
            ],
            'supports_quote_service' => true,
            'supports_billing_engine' => true,
            'supports_profit_sharing_preview' => true,
        ];
    }

    /**
     * @param array<string, mixed> $rule
     * @return array<string, mixed>
     */
    private function normalizeSettlementRule(array $rule): array
    {
        return [
            'id' => $rule['id'] ?? null,
            'rule_code' => (string) ($rule['rule_code'] ?? 'config-preview-settlement'),
            'version_no' => $rule['version_no'] ?? 1,
            'platform_rate' => $this->decimal($rule['platform_rate'] ?? '0.00'),
            'franchisee_rate' => $this->decimal($rule['franchisee_rate'] ?? '0.00'),
            'agent_rate' => $this->decimal($rule['agent_rate'] ?? '0.00'),
            'withdraw_fee_ratio' => $this->decimal($rule['withdraw_fee_ratio'] ?? '0.00'),
            'include_principal_balance_flag' => (bool) ($rule['include_principal_balance_flag'] ?? false),
            'include_gift_balance_flag' => (bool) ($rule['include_gift_balance_flag'] ?? false),
            'include_third_party_subsidy_flag' => (bool) ($rule['include_third_party_subsidy_flag'] ?? false),
            'settlement_base_mode' => (string) ($rule['settlement_base_mode'] ?? 'channel_paid_only'),
        ];
    }

    /**
     * @param array<string, mixed> $baseline
     * @param array<string, mixed> $candidate
     * @return array<string, mixed>
     */
    private function buildDiffSummary(array $baseline, array $candidate): array
    {
        $platformDelta = $this->delta($baseline['platform_amount'] ?? '0.00', $candidate['platform_amount'] ?? '0.00');
        $franchiseeDelta = $this->delta($baseline['franchisee_amount'] ?? '0.00', $candidate['franchisee_amount'] ?? '0.00');
        $agentDelta = $this->delta($baseline['agent_amount'] ?? '0.00', $candidate['agent_amount'] ?? '0.00');

        return [
            'platform_delta' => $platformDelta,
            'franchisee_delta' => $franchiseeDelta,
            'agent_delta' => $agentDelta,
            'changed_fields' => array_values(array_filter([
                $platformDelta !== '0.00' ? 'platform_amount' : null,
                $franchiseeDelta !== '0.00' ? 'franchisee_amount' : null,
                $agentDelta !== '0.00' ? 'agent_amount' : null,
            ])),
            'summary' => 'Preview can generate both price breakdown and profit sharing diff summary.',
        ];
    }

    private function delta(mixed $baseline, mixed $candidate): string
    {
        return number_format(((float) $candidate) - ((float) $baseline), 2, '.', '');
    }

    private function decimal(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }
}
