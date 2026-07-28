<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Assemblers\OrderAmountSnapshotAssembler;
use App\Modules\Billing\Application\Factories\AmountSnapshotFactory;
use App\Modules\Billing\Application\Services\BillingCenter;
use App\Modules\Billing\Application\Services\BillingEngine;
use App\Modules\Billing\Application\Services\BillingPrecisionPolicy;
use App\Modules\Billing\Application\Services\BillingRuleResolver;
use App\Modules\Billing\Application\Services\BillingTimelineBuilder;
use App\Modules\Billing\Application\Services\CrossDayTimeSliceExpander;
use App\Modules\Billing\Application\Services\EngineRefundAmountCalculator;
use App\Modules\Billing\Application\Services\TimeSegmentPriceResolver;
use App\Modules\Billing\Application\Strategies\BookingCreateBillingStrategy;
use App\Modules\Billing\Application\Strategies\BookingPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\OrderFinishSettlementStrategy;
use App\Modules\Billing\Application\Strategies\OrderRenewBillingStrategy;
use App\Modules\Billing\Application\Strategies\RefundPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\StartOrderBillingStrategy;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\BillingSnapshot;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryDepositRuleRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPackagePriceRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPriceRuleRepository;
use App\Modules\PricingCenter\Application\Services\DepositRuleService;
use App\Modules\PricingCenter\Application\Services\PackagePriceService;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class BillingCenterTest extends TestCase
{
    public function test_cross_day_timeline_is_billed_across_two_segments(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->roomRule(id: 1, roomId: 301)],
            segments: [
                $this->segment(id: 101, priceRuleId: 1, startTime: '22:00:00', endTime: '00:00:00', hourlyPrice: '40.00', pricePerSecondCent: '1.1111', sortOrder: 1),
                $this->segment(id: 102, priceRuleId: 1, startTime: '00:00:00', endTime: '02:00:00', hourlyPrice: '20.00', pricePerSecondCent: '0.5556', sortOrder: 2),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: BookingPreviewBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 23:00:00'),
                endAt: new DateTimeImmutable('2026-06-07 01:00:00'),
                storeId: 10,
                categoryId: 20,
                roomId: 301,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('60.00', $result->finalAmount);
        $this->assertCount(2, $result->breakdownItems);
    }

    public function test_all_day_segment_supports_full_day_window(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 2)],
            segments: [
                $this->segment(id: 201, priceRuleId: 2, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '30.00', pricePerSecondCent: '0.8333'),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: StartOrderBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 10:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 11:00:00'),
                storeId: 10,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('30.00', $result->finalAmount);
        $this->assertSame(60, $result->displayDurationMinutes);
    }

    public function test_second_level_billing_respects_price_per_second(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 3)],
            segments: [
                $this->segment(id: 301, priceRuleId: 3, startTime: '09:00:00', endTime: '10:00:00', hourlyPrice: '36.00', pricePerSecondCent: '1.0000'),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: BookingPreviewBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 09:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 09:01:30'),
                storeId: 10,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('0.90', $result->finalAmount);
        $this->assertSame(90, $result->billedDurationSeconds);
    }

    public function test_display_minutes_round_up_from_seconds(): void
    {
        $policy = new BillingPrecisionPolicy();

        $this->assertSame(2, $policy->displayMinutes(61));
        $this->assertSame(0, $policy->displayMinutes(0));
    }

    public function test_minimum_charge_floor_is_applied(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->roomRule(id: 4, roomId: 401)],
            segments: [
                $this->segment(
                    id: 401,
                    priceRuleId: 4,
                    startTime: '09:00:00',
                    endTime: '18:00:00',
                    hourlyPrice: '12.00',
                    pricePerSecondCent: '0.3333',
                    minimumChargeAmount: '30.00',
                    minimumChargeDurationSeconds: 3600,
                ),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: StartOrderBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 10:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 10:30:00'),
                storeId: 10,
                categoryId: 20,
                roomId: 401,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('6.00', $result->originalAmount);
        $this->assertSame('30.00', $result->finalAmount);
    }

    public function test_package_priority_wins_when_selected_package_exists(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 5)],
            segments: [
                $this->segment(id: 501, priceRuleId: 5, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '50.00', pricePerSecondCent: '1.3889'),
            ],
            packagePrices: [
                new PackagePrice(
                    id: 9001,
                    scopeType: 'store',
                    storeId: 10,
                    businessType: 'billiards',
                    planName: '2h package',
                    durationMinutes: 120,
                    salePrice: '68.00',
                ),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: BookingCreateBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 12:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 14:00:00'),
                storeId: 10,
                businessType: 'billiards',
                selectedPackageId: 9001,
            ),
            $aggregate,
        );

        $this->assertSame('68.00', $result->finalAmount);
        $this->assertSame(9001, $result->selectedPackageId);
        $this->assertTrue($result->metadata['package_priority_applied']);
    }

    public function test_package_block_segment_strategy_bills_by_fixed_block_price(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 51, billingStrategy: 'package_block')],
            segments: [
                $this->segment(
                    id: 5101,
                    priceRuleId: 51,
                    startTime: '18:00:00',
                    endTime: '23:00:00',
                    hourlyPrice: '0.00',
                    pricePerSecondCent: '0.0000',
                    priceType: 'package_block',
                    packagePrice: '68.00',
                    packageMinutes: 120,
                ),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: BookingPreviewBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 18:30:00'),
                endAt: new DateTimeImmutable('2026-06-06 20:30:00'),
                storeId: 10,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('68.00', $result->finalAmount);
        $this->assertSame('68.00', $result->originalAmount);
    }

    public function test_free_duration_has_priority_before_charge(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 6)],
            segments: [
                $this->segment(id: 601, priceRuleId: 6, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '30.00', pricePerSecondCent: '0.8333'),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: StartOrderBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 13:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 14:00:00'),
                storeId: 10,
                businessType: 'billiards',
                freeDurationSeconds: 3600,
            ),
            $aggregate,
        );

        $this->assertSame('0.00', $result->finalAmount);
        $this->assertSame(3600, $result->freeDurationSeconds);
    }

    public function test_room_rule_has_priority_over_category_rule(): void
    {
        $center = $this->makeCenter();
        $categoryRule = new PriceRule(
            id: 7,
            ruleNo: 'RULE-CATEGORY',
            scopeType: 'category',
            storeId: 10,
            categoryId: 20,
            roomId: null,
            businessType: 'billiards',
        );
        $roomRule = $this->roomRule(id: 8, roomId: 801);
        $aggregate = new PriceRuleAggregate(
            rules: [$categoryRule, $roomRule],
            segments: [
                $this->segment(id: 701, priceRuleId: 7, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '20.00', pricePerSecondCent: '0.5556'),
                $this->segment(id: 801, priceRuleId: 8, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '50.00', pricePerSecondCent: '1.3889'),
            ],
        );

        $result = $center->calculate(
            new BillingContext(
                scenario: BookingPreviewBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 15:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 16:00:00'),
                storeId: 10,
                categoryId: 20,
                roomId: 801,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $this->assertSame('room', $result->matchedRuleScope);
        $this->assertSame('RULE-ROOM-8', $result->matchedRuleNo);
        $this->assertSame('50.00', $result->finalAmount);
    }

    public function test_admin_start_returns_zero_amount(): void
    {
        $center = $this->makeCenter();

        $result = $center->calculate(
            new BillingContext(
                scenario: StartOrderBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 18:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 19:00:00'),
                adminStart: true,
            ),
            new PriceRuleAggregate(),
        );

        $this->assertSame('0.00', $result->finalAmount);
        $this->assertSame('waived_by_admin', $result->deposit['deposit_mode']);
    }

    public function test_finish_settlement_and_refund_preview_are_available(): void
    {
        $center = $this->makeCenter();
        $aggregate = new PriceRuleAggregate(
            rules: [$this->storeRule(id: 10)],
            segments: [
                $this->segment(id: 1001, priceRuleId: 10, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '24.00', pricePerSecondCent: '0.6667'),
            ],
        );

        $settlementResult = $center->calculate(
            new BillingContext(
                scenario: OrderFinishSettlementStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 20:00:00'),
                endAt: new DateTimeImmutable('2026-06-06 21:30:00'),
                storeId: 10,
                businessType: 'billiards',
            ),
            $aggregate,
        );

        $refundResult = $center->calculate(
            new BillingContext(
                scenario: RefundPreviewBillingStrategy::SCENARIO,
                startAt: new DateTimeImmutable('2026-06-06 21:30:00'),
                endAt: new DateTimeImmutable('2026-06-06 21:30:00'),
                requestedRefundAmount: '80.00',
                paidAmount: '100.00',
                alreadyRefundedAmount: '15.00',
            ),
            new PriceRuleAggregate(),
        );

        $this->assertSame('36.00', $settlementResult->finalAmount);
        $this->assertSame('80.00', $refundResult->refundPreviewAmount);
        $this->assertSame('85.00', $refundResult->metadata['max_refundable_amount']);
    }

    public function test_snapshot_assembler_outputs_order_amount_snapshot_payload(): void
    {
        $assembler = new OrderAmountSnapshotAssembler(new AmountSnapshotFactory());

        $snapshot = $assembler->assemble(new BillingSnapshot(
            snapshotType: 'main_order',
            billingResult: new BillingResult(
                scenario: 'start_order',
                originalAmount: '66.00',
                payableAmount: '66.00',
                finalAmount: '66.00',
                selectedDiscountAssets: [
                    ['asset_type' => 'coupon', 'asset_no' => 'CP-001'],
                ],
                discountBreakdown: [
                    ['asset_type' => 'coupon', 'deduct_amount' => '12.00'],
                ],
                breakdownItems: [],
                metadata: [
                    'free_duration_deduct_amount' => '15.00',
                    'coupon_deduct_amount' => '12.00',
                    'gift_balance_paid_amount' => '6.00',
                    'principal_balance_paid_amount' => '8.00',
                ],
            ),
            metadata: [
                'paid_amount' => '30.00',
                'summary_amount' => '66.00',
            ],
        ));

        $this->assertSame('main_order', $snapshot->snapshotType);
        $this->assertSame('66.00', $snapshot->finalAmount);
        $this->assertSame('30.00', $snapshot->paidAmount);
        $this->assertSame('15.00', $snapshot->freeDurationDeductAmount);
        $this->assertSame('12.00', $snapshot->couponDeductAmount);
        $this->assertSame('6.00', $snapshot->giftBalancePaidAmount);
        $this->assertSame('8.00', $snapshot->principalBalancePaidAmount);
    }

    public function test_billing_result_to_array_exposes_selected_discount_assets_and_breakdown(): void
    {
        $result = new BillingResult(
            scenario: 'start_order',
            originalAmount: '88.00',
            payableAmount: '60.00',
            finalAmount: '60.00',
            selectedDiscountAssets: [
                ['asset_type' => 'card', 'asset_no' => 'CARD-001'],
            ],
            discountBreakdown: [
                ['asset_type' => 'card', 'free_duration_seconds' => 3600],
            ],
        );

        $payload = $result->toArray();

        $this->assertSame('card', $payload['selected_discount_assets'][0]['asset_type']);
        $this->assertSame('CARD-001', $payload['selected_discount_assets'][0]['asset_no']);
        $this->assertSame('card', $payload['discount_breakdown'][0]['asset_type']);
    }

    public function test_engine_refund_amount_calculator_bridges_to_billing_center(): void
    {
        $calculator = new EngineRefundAmountCalculator($this->makeCenter());

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-1001',
            requestedAmount: '90.00',
            paidAmount: '100.00',
            alreadyRefundedAmount: '30.00',
        ));

        $this->assertSame('70.00', $result->approvedAmount);
        $this->assertSame('70.00', $result->maxRefundableAmount);
        $this->assertTrue($result->exceedsLimit);
    }

    private function makeCenter(): BillingCenter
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

        return new BillingCenter(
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
    }

    private function storeRule(int $id, string $billingStrategy = 'minute'): PriceRule
    {
        return new PriceRule(
            id: $id,
            ruleNo: 'RULE-STORE-' . $id,
            scopeType: 'store',
            storeId: 10,
            businessType: 'billiards',
            billingStrategy: $billingStrategy,
        );
    }

    private function roomRule(int $id, int $roomId): PriceRule
    {
        return new PriceRule(
            id: $id,
            ruleNo: 'RULE-ROOM-' . $id,
            scopeType: 'room',
            storeId: 10,
            categoryId: 20,
            roomId: $roomId,
            businessType: 'billiards',
        );
    }

    private function segment(
        int $id,
        int $priceRuleId,
        string $startTime,
        string $endTime,
        string $hourlyPrice,
        string $pricePerSecondCent,
        int $sortOrder = 0,
        string $minimumChargeAmount = '0.00',
        int $minimumChargeDurationSeconds = 0,
        ?int $weekday = null,
        string $priceType = 'minute',
        ?string $packagePrice = null,
        ?int $packageMinutes = null,
    ): PriceSegment {
        return new PriceSegment(
            id: $id,
            priceRuleId: $priceRuleId,
            startTime: $startTime,
            endTime: $endTime,
            durationSeconds: 0,
            hourlyPrice: $hourlyPrice,
            pricePerSecondCent: $pricePerSecondCent,
            minimumChargeAmount: $minimumChargeAmount,
            minimumChargeDurationSeconds: $minimumChargeDurationSeconds,
            sortOrder: $sortOrder,
            weekday: $weekday,
            priceType: $priceType,
            packagePrice: $packagePrice,
            packageMinutes: $packageMinutes,
        );
    }
}
