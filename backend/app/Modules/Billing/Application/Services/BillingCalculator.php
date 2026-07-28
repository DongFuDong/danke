<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Strategies\OrderFinishSettlementStrategy;
use App\Modules\Billing\Application\Strategies\StartOrderBillingStrategy;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;

class BillingCalculator
{
    public function __construct(
        private readonly BillingApplicationService $billingApplicationService,
        private readonly ?OrderAmountSnapshotPersistenceService $orderAmountSnapshotPersistenceService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{billing_result: array<string, mixed>, committed_snapshot: array<string, mixed>, order_amount_snapshot: array<string, mixed>}
     */
    public function previewForOrderCreate(array $payload, ?PriceRuleAggregate $aggregate = null): array
    {
        $quote = $this->billingApplicationService->previewBeforeOrderCreate($payload, $aggregate);
        $orderAmountSnapshot = $this->billingApplicationService->assembleOrderAmountSnapshot(
            [
                'snapshot_type' => 'main_order',
                'source_billing_snapshot_id' => $quote['committed_snapshot']['billing_snapshot_id'] ?? null,
                'source_billing_snapshot_db_id' => $quote['committed_snapshot']['billing_snapshot_db_id'] ?? null,
            ],
            $this->billingApplicationService->startOrderQuote(
                $payload + ['scenario' => StartOrderBillingStrategy::SCENARIO],
                $aggregate
            ),
        );
        $orderAmountSnapshot['billing_snapshot_db_id'] = $quote['committed_snapshot']['billing_snapshot_db_id'] ?? null;

        if (isset($payload['order_no']) && is_string($payload['order_no']) && $payload['order_no'] !== '') {
            $this->orderAmountSnapshotPersistenceService?->persist(
                orderNo: $payload['order_no'],
                snapshot: $orderAmountSnapshot,
                snapshotType: 'main_order',
                sourceBillingSnapshotId: $quote['committed_snapshot']['billing_snapshot_id'] ?? null,
                meta: ['stage' => 'order_create_preview'],
            );
        }

        return [
            'billing_result' => $quote['billing_result'],
            'committed_snapshot' => $quote['committed_snapshot'],
            'order_amount_snapshot' => $orderAmountSnapshot,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{billing_result: array<string, mixed>, committed_snapshot: array<string, mixed>, order_amount_snapshot: array<string, mixed>}
     */
    public function settlementForCompletedOrder(
        string $orderNo,
        array $payload,
        ?PriceRuleAggregate $aggregate = null,
    ): array {
        $result = $this->billingApplicationService->finishSettlementQuote(
            $payload + ['scenario' => OrderFinishSettlementStrategy::SCENARIO],
            $aggregate
        );
        $billingResult = $result->toArray();
        $snapshot = $this->billingApplicationService->captureSettlementSnapshot(
            scenario: OrderFinishSettlementStrategy::SCENARIO,
            billingResult: $billingResult,
            orderNo: $orderNo,
            payload: $payload,
        );
        $orderAmountSnapshot = $this->billingApplicationService->assembleOrderAmountSnapshot(
            [
                'snapshot_type' => 'main_order',
                'source_billing_snapshot_id' => $snapshot['billing_snapshot_id'] ?? null,
                'source_billing_snapshot_db_id' => $snapshot['billing_snapshot_db_id'] ?? null,
                'paid_amount' => $payload['paid_amount'] ?? $billingResult['final_amount'] ?? '0.00',
                'summary_amount' => $billingResult['final_amount'] ?? '0.00',
            ],
            $result
        );
        $orderAmountSnapshot['billing_snapshot_db_id'] = $snapshot['billing_snapshot_db_id'] ?? null;
        $this->orderAmountSnapshotPersistenceService?->persist(
            orderNo: $orderNo,
            snapshot: $orderAmountSnapshot,
            snapshotType: 'main_order',
            sourceBillingSnapshotId: $snapshot['billing_snapshot_id'] ?? null,
            meta: ['stage' => 'order_finish_settlement'],
        );

        return [
            'billing_result' => $billingResult,
            'committed_snapshot' => $snapshot,
            'order_amount_snapshot' => $orderAmountSnapshot,
        ];
    }
}
