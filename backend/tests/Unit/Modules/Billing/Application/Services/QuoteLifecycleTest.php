<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Adapters\LegacyBillingSnapshotConverter;
use App\Modules\Billing\Application\Assemblers\OrderAmountSnapshotAssembler;
use App\Modules\Billing\Application\Factories\AmountSnapshotFactory;
use App\Modules\Billing\Application\Services\BillingAnomalyDetector;
use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Billing\Application\Services\BillingAuditExplanationService;
use App\Modules\Billing\Application\Services\BillingCenter;
use App\Modules\Billing\Application\Services\BillingEngine;
use App\Modules\Billing\Application\Services\BillingPrecisionPolicy;
use App\Modules\Billing\Application\Services\BillingReplayService;
use App\Modules\Billing\Application\Services\BillingRuleResolver;
use App\Modules\Billing\Application\Services\BillingSnapshotService;
use App\Modules\Billing\Application\Services\BillingTimelineBuilder;
use App\Modules\Billing\Application\Services\CrossDayTimeSliceExpander;
use App\Modules\Billing\Application\Services\OrderAmountSummaryProjector;
use App\Modules\Billing\Application\Services\QuoteService;
use App\Modules\Billing\Application\Services\TimeSegmentPriceResolver;
use App\Modules\Billing\Application\Strategies\BookingCreateBillingStrategy;
use App\Modules\Billing\Application\Strategies\BookingPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\OrderFinishSettlementStrategy;
use App\Modules\Billing\Application\Strategies\OrderRenewBillingStrategy;
use App\Modules\Billing\Application\Strategies\RefundPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\StartOrderBillingStrategy;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryDepositRuleRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPackagePriceRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPriceRuleRepository;
use App\Modules\PricingCenter\Application\Services\DepositRuleService;
use App\Modules\PricingCenter\Application\Services\PackagePriceService;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use PHPUnit\Framework\TestCase;

class QuoteLifecycleTest extends TestCase
{
    public function test_same_rule_repeat_preview_is_consistent(): void
    {
        $service = $this->makeApplicationService();
        $aggregate = $this->storeAggregate('RULE-STORE-1', '30.00', 1);
        $payload = $this->quotePayload();

        $first = $service->previewBeforeOrderCreate($payload, $aggregate);
        $second = $service->previewBeforeOrderCreate($payload, $aggregate);

        $this->assertSame($first['billing_result']['final_amount'], $second['billing_result']['final_amount']);
        $this->assertSame($first['version_fingerprint'], $second['version_fingerprint']);
    }

    public function test_quote_token_is_reused_when_not_expired_and_version_not_drifted(): void
    {
        $service = $this->makeApplicationService();
        $aggregate = $this->storeAggregate('RULE-STORE-1', '30.00', 1);

        $first = $service->previewBeforeOrderCreate($this->quotePayload(), $aggregate);
        $second = $service->previewBeforeOrderCreate(
            $this->quotePayload() + [
                'quote_token' => $first['quote_token'],
                'version_fingerprint' => $first['version_fingerprint'],
            ],
            $aggregate
        );

        $this->assertFalse($first['reused']);
        $this->assertTrue($second['reused']);
        $this->assertSame($first['quote_token'], $second['quote_token']);
    }

    public function test_price_change_uses_new_rule_for_new_orders(): void
    {
        $service = $this->makeApplicationService();

        $oldQuote = $service->previewBeforeOrderCreate($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));
        $newQuote = $service->previewBeforeOrderCreate($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '60.00', 2));

        $this->assertNotSame($oldQuote['version_fingerprint'], $newQuote['version_fingerprint']);
        $this->assertNotSame($oldQuote['billing_result']['final_amount'], $newQuote['billing_result']['final_amount']);
        $this->assertSame('30.00', $oldQuote['billing_result']['final_amount']);
        $this->assertSame('60.00', $newQuote['billing_result']['final_amount']);
    }

    public function test_old_order_keeps_committed_snapshot_truth(): void
    {
        $service = $this->makeApplicationService();
        $oldAggregate = $this->storeAggregate('RULE-STORE-1', '30.00', 1);
        $newAggregate = $this->storeAggregate('RULE-STORE-1', '60.00', 2);

        $quote = $service->previewBeforeOrderCreate($this->quotePayload(), $oldAggregate);
        $snapshotId = $quote['committed_snapshot']['billing_snapshot_id'];
        $replay = $service->replayBillingSnapshot($snapshotId, BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY, $newAggregate);

        $this->assertSame('30.00', $replay['replayed_result']['final_amount']);
        $this->assertSame([], $replay['diff']);
    }

    public function test_exact_replay_is_identical(): void
    {
        $service = $this->makeApplicationService();
        $quote = $service->previewBooking($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));

        $replay = $service->replayBillingSnapshot(
            $quote['committed_snapshot']['billing_snapshot_id'],
            BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY
        );

        $this->assertSame('replayed', $replay['status']);
        $this->assertSame(
            $quote['billing_result']['final_amount'],
            $replay['replayed_result']['final_amount']
        );
    }

    public function test_latest_rule_simulation_records_diff_without_changing_truth(): void
    {
        $service = $this->makeApplicationService();
        $quote = $service->previewBeforeOrderCreate($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));

        $simulation = $service->replayBillingSnapshot(
            $quote['committed_snapshot']['billing_snapshot_id'],
            BillingReplayService::MODE_LATEST_RULE_SIMULATION,
            $this->storeAggregate('RULE-STORE-1', '45.00', 2)
        );

        $this->assertSame('simulated', $simulation['status']);
        $this->assertTrue($simulation['truth_unchanged']);
        $this->assertTrue($simulation['diff']['final_amount']['changed']);
        $this->assertSame('30.00', $simulation['diff']['final_amount']['committed_snapshot']);
        $this->assertSame('45.00', $simulation['diff']['final_amount']['latest_rule_simulation']);
    }

    public function test_snapshot_projection_mismatch_generates_anomaly(): void
    {
        $service = $this->makeApplicationService();
        $quote = $service->previewBeforeOrderCreate($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));

        $anomaly = $service->detectBillingAnomaly(
            $quote['committed_snapshot']['billing_snapshot_id'],
            ['summary_amount' => '99.00']
        );

        $this->assertSame('anomaly_detected', $anomaly['status']);
        $this->assertSame(['summary_amount'], $anomaly['mismatches']);
    }

    public function test_report_reads_committed_snapshot_without_recalculating_price(): void
    {
        $service = $this->makeApplicationService();
        $quote = $service->previewRenewal($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));
        $snapshot = $service->getBillingSnapshot($quote['committed_snapshot']['billing_snapshot_id']);

        $summary = (new OrderAmountSummaryProjector())->project(
            (new AmountSnapshotFactory())->makeMainOrderSnapshot([
                'final_amount' => $snapshot['billing_result']['final_amount'],
                'paid_amount' => $snapshot['billing_result']['final_amount'],
                'summary_amount' => $snapshot['billing_result']['final_amount'],
            ])
        );

        $this->assertSame($quote['billing_result']['final_amount'], $summary['summary_amount']);
        $this->assertTrue($summary['supports_main_order_and_renewals']);
    }

    public function test_legacy_snapshot_converter_accepts_price_content_and_in_wash_price(): void
    {
        $service = $this->makeApplicationService();

        $converted = $service->convertLegacySnapshot([
            'price_content' => '{"base":"99.00"}',
            'in_wash_price' => '{"rule":"night"}',
        ]);

        $this->assertSame('price_content_in_wash_price', $converted['legacy_source']);
        $this->assertSame('99.00', $converted['snapshot_payload']['legacy_price_content']['base']);
        $this->assertSame('night', $converted['snapshot_payload']['legacy_in_wash_price']['rule']);
    }

    public function test_audit_explanation_contains_committed_snapshot_message(): void
    {
        $service = $this->makeApplicationService();
        $quote = $service->previewBooking($this->quotePayload(), $this->storeAggregate('RULE-STORE-1', '30.00', 1));

        $explanation = $service->explainBillingAudit(
            $quote['committed_snapshot']['billing_snapshot_id'],
            ['mode' => BillingReplayService::MODE_LATEST_RULE_SIMULATION]
        );

        $this->assertSame(BillingReplayService::MODE_LATEST_RULE_SIMULATION, $explanation['mode']);
        $this->assertStringContainsString('Committed snapshot remains the source of truth', implode(' ', $explanation['explanation_lines']));
    }

    private function makeApplicationService(): BillingApplicationService
    {
        $resolver = new BillingRuleResolver(
            new PriceRuleService(),
            new PackagePriceService(),
            new DepositRuleService(),
            new InMemoryPriceRuleRepository(),
            new InMemoryPackagePriceRepository(),
            new InMemoryDepositRuleRepository(),
        );
        $engine = new BillingEngine(
            $resolver,
            new BillingTimelineBuilder(
                new CrossDayTimeSliceExpander(),
                new TimeSegmentPriceResolver(),
            ),
            new BillingPrecisionPolicy(),
        );
        $center = new BillingCenter(
            $engine,
            $resolver,
            [
                new StartOrderBillingStrategy(),
                new BookingPreviewBillingStrategy(),
                new BookingCreateBillingStrategy(),
                new OrderRenewBillingStrategy(),
                new OrderFinishSettlementStrategy(),
                new RefundPreviewBillingStrategy(),
            ],
        );
        $snapshotAssembler = new OrderAmountSnapshotAssembler(new AmountSnapshotFactory());
        $snapshotService = new BillingSnapshotService();
        $quoteService = new QuoteService(
            new BillingApplicationService(
                billingCenter: $center,
                orderAmountSnapshotAssembler: $snapshotAssembler,
                quoteService: $this->createStub(QuoteService::class),
                billingSnapshotService: $snapshotService,
                billingReplayService: $this->createStub(BillingReplayService::class),
                billingAuditExplanationService: $this->createStub(BillingAuditExplanationService::class),
                billingAnomalyDetector: $this->createStub(BillingAnomalyDetector::class),
                legacyBillingSnapshotConverter: new LegacyBillingSnapshotConverter(),
            ),
            $snapshotService,
        );
        $replayService = new BillingReplayService($center, $snapshotService);
        $auditService = new BillingAuditExplanationService();
        $anomalyDetector = new BillingAnomalyDetector();

        return new BillingApplicationService(
            billingCenter: $center,
            orderAmountSnapshotAssembler: $snapshotAssembler,
            quoteService: $quoteService,
            billingSnapshotService: $snapshotService,
            billingReplayService: $replayService,
            billingAuditExplanationService: $auditService,
            billingAnomalyDetector: $anomalyDetector,
            legacyBillingSnapshotConverter: new LegacyBillingSnapshotConverter(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function quotePayload(): array
    {
        return [
            'store_id' => 10,
            'room_id' => 101,
            'business_type' => 'billiards',
            'start_at' => '2026-06-06 10:00:00',
            'end_at' => '2026-06-06 11:00:00',
        ];
    }

    private function storeAggregate(string $ruleNo, string $hourlyPrice, int $version): PriceRuleAggregate
    {
        return new PriceRuleAggregate(
            rules: [
                new PriceRule(
                    id: $version,
                    ruleNo: $ruleNo,
                    scopeType: 'store',
                    storeId: 10,
                    businessType: 'billiards',
                    version: $version,
                ),
            ],
            segments: [
                new PriceSegment(
                    id: $version,
                    priceRuleId: $version,
                    startTime: '00:00:00',
                    endTime: '00:00:00',
                    durationSeconds: 0,
                    hourlyPrice: $hourlyPrice,
                    pricePerSecondCent: number_format(((float) $hourlyPrice * 100) / 3600, 4, '.', ''),
                ),
            ],
            packagePrices: [
                new PackagePrice(
                    id: $version,
                    scopeType: 'store',
                    storeId: 10,
                    businessType: 'billiards',
                    planName: 'Default',
                    durationMinutes: 60,
                    salePrice: $hourlyPrice,
                    version: $version,
                ),
            ],
        );
    }
}
