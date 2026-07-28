<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Adapters\LegacyBillingSnapshotConverter;
use App\Modules\Billing\Application\Assemblers\OrderAmountSnapshotAssembler;
use App\Modules\Billing\Domain\DTO\QuoteRequestDTO;
use App\Modules\Billing\Application\Strategies\BookingCreateBillingStrategy;
use App\Modules\Billing\Application\Strategies\BookingPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\OrderFinishSettlementStrategy;
use App\Modules\Billing\Application\Strategies\OrderRenewBillingStrategy;
use App\Modules\Billing\Application\Strategies\RefundPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\StartOrderBillingStrategy;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use DateTimeImmutable;

class BillingApplicationService
{
    public function __construct(
        private readonly BillingCenter $billingCenter,
        private readonly OrderAmountSnapshotAssembler $orderAmountSnapshotAssembler,
        private ?QuoteService $quoteService,
        private readonly BillingSnapshotService $billingSnapshotService,
        private readonly BillingReplayService $billingReplayService,
        private readonly BillingAuditExplanationService $billingAuditExplanationService,
        private readonly BillingAnomalyDetector $billingAnomalyDetector,
        private readonly LegacyBillingSnapshotConverter $legacyBillingSnapshotConverter,
    ) {
    }

    public function overview(): array
    {
        return $this->billingCenter->overview();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function preview(array $payload, ?PriceRuleAggregate $aggregate = null): array
    {
        $context = $this->buildContext(
            $payload,
            (string) ($payload['scenario'] ?? BookingPreviewBillingStrategy::SCENARIO)
        );

        return $this->billingCenter->calculate($context, $aggregate)->toArray();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function previewBeforeOrderCreate(array $payload, ?PriceRuleAggregate $aggregate = null): array
    {
        return $this->quoteService()->preview(
            $this->buildQuoteRequest($payload, StartOrderBillingStrategy::SCENARIO),
            $aggregate,
        )->toArray();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function previewBooking(array $payload, ?PriceRuleAggregate $aggregate = null): array
    {
        return $this->quoteService()->preview(
            $this->buildQuoteRequest($payload, BookingPreviewBillingStrategy::SCENARIO),
            $aggregate,
        )->toArray();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function previewRenewal(array $payload, ?PriceRuleAggregate $aggregate = null): array
    {
        return $this->quoteService()->preview(
            $this->buildQuoteRequest($payload, OrderRenewBillingStrategy::SCENARIO),
            $aggregate,
        )->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function getBillingSnapshot(string $snapshotId): array
    {
        return $this->billingSnapshotService->find($snapshotId);
    }

    /**
     * @return array<string, mixed>
     */
    public function replayBillingSnapshot(
        string $snapshotId,
        string $mode = BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY,
        ?PriceRuleAggregate $aggregate = null,
    ): array {
        return $this->billingReplayService->replay($snapshotId, $mode, $aggregate);
    }

    /**
     * @param array<string, mixed> $projection
     * @return array<string, mixed>
     */
    public function detectBillingAnomaly(string $snapshotId, array $projection): array
    {
        return $this->billingAnomalyDetector->detect(
            $this->billingSnapshotService->find($snapshotId),
            $projection,
        );
    }

    /**
     * @param array<string, mixed> $replayResult
     * @return array<string, mixed>
     */
    public function explainBillingAudit(string $snapshotId, array $replayResult = []): array
    {
        return $this->billingAuditExplanationService->explain(
            $this->billingSnapshotService->find($snapshotId),
            $replayResult,
        )->toArray();
    }

    /**
     * @param array<string, mixed> $legacyPayload
     * @return array<string, mixed>
     */
    public function convertLegacySnapshot(array $legacyPayload): array
    {
        return $this->legacyBillingSnapshotConverter->convert($legacyPayload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function startOrderQuote(array $payload, ?PriceRuleAggregate $aggregate = null): BillingResult
    {
        return $this->billingCenter->calculate(
            $this->buildContext($payload, StartOrderBillingStrategy::SCENARIO),
            $aggregate
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function bookingCreateQuote(array $payload, ?PriceRuleAggregate $aggregate = null): BillingResult
    {
        return $this->billingCenter->calculate(
            $this->buildContext($payload, BookingCreateBillingStrategy::SCENARIO),
            $aggregate
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function renewQuote(array $payload, ?PriceRuleAggregate $aggregate = null): BillingResult
    {
        return $this->billingCenter->calculate(
            $this->buildContext($payload, OrderRenewBillingStrategy::SCENARIO),
            $aggregate
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function finishSettlementQuote(array $payload, ?PriceRuleAggregate $aggregate = null): BillingResult
    {
        return $this->billingCenter->calculate(
            $this->buildContext($payload, OrderFinishSettlementStrategy::SCENARIO),
            $aggregate
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function refundPreview(array $payload): BillingResult
    {
        return $this->billingCenter->calculate(
            $this->buildContext($payload, RefundPreviewBillingStrategy::SCENARIO)
        );
    }

    /**
     * @param array<string, mixed> $billingResult
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function captureSettlementSnapshot(
        string $scenario,
        array $billingResult,
        string $orderNo,
        array $payload = [],
    ): array {
        return $this->billingSnapshotService->captureSettlementSnapshot(
            scenario: $scenario,
            billingResult: $billingResult,
            orderNo: $orderNo,
            payload: $payload,
            versionFingerprint: isset($payload['version_fingerprint']) ? (string) $payload['version_fingerprint'] : null,
            sourceQuoteToken: isset($payload['quote_token']) ? (string) $payload['quote_token'] : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function assembleOrderAmountSnapshot(array $payload, BillingResult $result): array
    {
        $snapshot = $this->orderAmountSnapshotAssembler->fromResult(
            result: $result,
            snapshotType: (string) ($payload['snapshot_type'] ?? 'main_order'),
            metadata: $payload,
        );

        return [
            'snapshot_type' => $snapshot->snapshotType,
            'source_billing_snapshot_id' => $snapshot->sourceBillingSnapshotId,
            'original_amount' => $snapshot->originalAmount,
            'payable_amount' => $snapshot->payableAmount,
            'paid_amount' => $snapshot->paidAmount,
            'refund_amount' => $snapshot->refundAmount,
            'final_amount' => $snapshot->finalAmount,
            'summary_amount' => $snapshot->summaryAmount,
            'free_duration_deduct_amount' => $snapshot->freeDurationDeductAmount,
            'coupon_deduct_amount' => $snapshot->couponDeductAmount,
            'gift_balance_paid_amount' => $snapshot->giftBalancePaidAmount,
            'principal_balance_paid_amount' => $snapshot->principalBalancePaidAmount,
            'currency' => $snapshot->currency,
            'breakdown' => $snapshot->breakdown,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildContext(array $payload, string $scenario): BillingContext
    {
        $startAt = new DateTimeImmutable((string) ($payload['start_at'] ?? 'now'));
        $endAt = new DateTimeImmutable((string) ($payload['end_at'] ?? $startAt->format('Y-m-d H:i:s')));

        return new BillingContext(
            scenario: $scenario,
            startAt: $startAt,
            endAt: $endAt,
            storeId: isset($payload['store_id']) ? (int) $payload['store_id'] : null,
            categoryId: isset($payload['category_id']) ? (int) $payload['category_id'] : null,
            roomId: isset($payload['room_id']) ? (int) $payload['room_id'] : null,
            businessType: (string) ($payload['business_type'] ?? 'general'),
            selectedPackageId: isset($payload['selected_package_id']) ? (int) $payload['selected_package_id'] : null,
            freeDurationSeconds: (int) ($payload['free_duration_seconds'] ?? 0),
            waivedByMemberCard: (bool) ($payload['waived_by_member_card'] ?? false),
            adminStart: (bool) ($payload['admin_start'] ?? false),
            minimumBillingUnitSeconds: (int) ($payload['minimum_billing_unit_seconds'] ?? 1),
            roundingMode: (string) ($payload['rounding_mode'] ?? 'half_up'),
            displayUnit: (string) ($payload['display_unit'] ?? 'minute'),
            requestedRefundAmount: isset($payload['requested_refund_amount']) ? (string) $payload['requested_refund_amount'] : null,
            paidAmount: (string) ($payload['paid_amount'] ?? '0.00'),
            alreadyRefundedAmount: (string) ($payload['already_refunded_amount'] ?? '0.00'),
            currency: (string) ($payload['currency'] ?? 'CNY'),
            selectedDiscountAssets: array_values((array) ($payload['selected_discount_assets'] ?? [])),
            discountBreakdown: array_values((array) ($payload['discount_breakdown'] ?? [])),
            metadata: $payload,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildQuoteRequest(array $payload, string $scenario): QuoteRequestDTO
    {
        return new QuoteRequestDTO(
            scenario: (string) ($payload['scenario'] ?? $scenario),
            payload: $payload,
            quoteToken: isset($payload['quote_token']) ? (string) $payload['quote_token'] : null,
            versionFingerprint: isset($payload['version_fingerprint']) ? (string) $payload['version_fingerprint'] : null,
            selectedDiscountAssets: array_values((array) ($payload['selected_discount_assets'] ?? [])),
            discountBreakdown: array_values((array) ($payload['discount_breakdown'] ?? [])),
        );
    }

    private function quoteService(): QuoteService
    {
        return $this->quoteService ??= new QuoteService($this, $this->billingSnapshotService);
    }
}
