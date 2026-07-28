<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Application\Services\PriceCalculator;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Application\Services\DepositRuleService;
use App\Modules\PricingCenter\Application\Services\PackagePriceService;
use App\Modules\PricingCenter\Application\Services\SpecialDayPriceService;
use App\Modules\PricingCenter\Application\Services\BusinessHourService;
use App\Modules\PricingCenter\Domain\Entities\BusinessHourWindow;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class PriceCalculatorTest extends TestCase
{
    public function test_calculator_handles_all_day_price_preview(): void
    {
        $calculator = $this->makeCalculator();
        $rule = new PriceRule(
            id: 1,
            ruleNo: 'RULE-ALL-DAY',
            scopeType: 'store',
            storeId: 10,
            businessType: 'billiards',
        );
        $segment = new PriceSegment(
            id: 11,
            priceRuleId: 1,
            startTime: '00:00:00',
            endTime: '00:00:00',
            durationSeconds: 86400,
            hourlyPrice: '30.00',
            pricePerSecondCent: '0.8333',
            depositAmount: '100.00',
            minimumChargeAmount: '0.00',
            waiverDurationMinutes: [60, 120],
        );
        $depositRule = new DepositRule(
            id: 91,
            scopeType: 'store',
            storeId: 10,
            depositAmount: '100.00',
            depositMode: 'required',
        );

        $result = $calculator->preview(
            startAt: new DateTimeImmutable('2026-06-05 10:00:00'),
            durationMinutes: 60,
            priceRules: [$rule],
            segments: [$segment],
            depositRules: [$depositRule],
            storeId: 10,
            businessType: 'billiards',
        );

        $this->assertSame('30.00', $result['final_amount']);
        $this->assertSame('100.00', $result['deposit']['deposit_amount']);
        $this->assertSame('30.00', $result['waiver_quotes'][60]);
        $this->assertSame(1, $result['version']);
    }

    public function test_calculator_handles_cross_day_price_preview(): void
    {
        $calculator = $this->makeCalculator();
        $rule = new PriceRule(
            id: 2,
            ruleNo: 'RULE-CROSS-DAY',
            scopeType: 'category',
            storeId: 10,
            categoryId: 88,
            businessType: 'chess_card',
        );
        $lateSegment = new PriceSegment(
            id: 21,
            priceRuleId: 2,
            startTime: '22:00:00',
            endTime: '00:00:00',
            durationSeconds: 7200,
            hourlyPrice: '40.00',
            pricePerSecondCent: '1.1111',
            sortOrder: 1,
        );
        $nightSegment = new PriceSegment(
            id: 22,
            priceRuleId: 2,
            startTime: '00:00:00',
            endTime: '02:00:00',
            durationSeconds: 7200,
            hourlyPrice: '20.00',
            pricePerSecondCent: '0.5556',
            sortOrder: 2,
        );

        $result = $calculator->preview(
            startAt: new DateTimeImmutable('2026-06-05 23:00:00'),
            durationMinutes: 120,
            priceRules: [$rule],
            segments: [$lateSegment, $nightSegment],
            storeId: 10,
            categoryId: 88,
            businessType: 'chess_card',
        );

        $this->assertSame('60.00', $result['final_amount']);
        $this->assertSame('category', $result['scope_type']);
    }

    public function test_calculator_applies_minimum_charge_floor(): void
    {
        $calculator = $this->makeCalculator();
        $rule = new PriceRule(
            id: 3,
            ruleNo: 'RULE-MIN-SPEND',
            scopeType: 'room',
            storeId: 10,
            categoryId: 88,
            roomId: 999,
            businessType: 'billiards',
            version: 2,
        );
        $segment = new PriceSegment(
            id: 31,
            priceRuleId: 3,
            startTime: '09:00:00',
            endTime: '18:00:00',
            durationSeconds: 32400,
            hourlyPrice: '12.00',
            pricePerSecondCent: '0.3333',
            minimumChargeAmount: '30.00',
            minimumChargeDurationSeconds: 3600,
        );

        $result = $calculator->preview(
            startAt: new DateTimeImmutable('2026-06-05 10:00:00'),
            durationMinutes: 30,
            priceRules: [$rule],
            segments: [$segment],
            storeId: 10,
            categoryId: 88,
            roomId: 999,
            businessType: 'billiards',
        );

        $this->assertSame('6.00', $result['base_amount']);
        $this->assertSame('30.00', $result['final_amount']);
        $this->assertSame(2, $result['version']);
    }

    public function test_calculator_outputs_waiver_duration_quotes_and_business_hour_check(): void
    {
        $calculator = $this->makeCalculator();
        $rule = new PriceRule(
            id: 4,
            ruleNo: 'RULE-WAIVER',
            scopeType: 'store',
            storeId: 12,
            businessType: 'billiards',
        );
        $segment = new PriceSegment(
            id: 41,
            priceRuleId: 4,
            startTime: '18:00:00',
            endTime: '02:00:00',
            durationSeconds: 28800,
            hourlyPrice: '24.00',
            pricePerSecondCent: '0.6667',
            depositAmount: '80.00',
            waiverDurationMinutes: [60, 180],
        );
        $morningSegment = new PriceSegment(
            id: 42,
            priceRuleId: 4,
            startTime: '02:00:00',
            endTime: '18:00:00',
            durationSeconds: 57600,
            hourlyPrice: '24.00',
            pricePerSecondCent: '0.6667',
            depositAmount: '80.00',
            sortOrder: 2,
        );
        $depositRule = new DepositRule(
            id: 92,
            scopeType: 'store',
            storeId: 12,
            depositAmount: '80.00',
            depositMode: 'required',
        );
        $businessHour = new BusinessHourWindow(
            storeId: 12,
            businessType: 'billiards',
            weekday: 5,
            enabled: true,
            startTime: '18:00:00',
            endTime: '02:00:00',
            crossDay: true,
        );

        $result = $calculator->preview(
            startAt: new DateTimeImmutable('2026-06-05 23:30:00'),
            durationMinutes: 90,
            priceRules: [$rule],
            segments: [$segment, $morningSegment],
            depositRules: [$depositRule],
            businessHours: [$businessHour],
            storeId: 12,
            businessType: 'billiards',
        );

        $this->assertTrue($result['business_hours_open']);
        $this->assertSame('24.00', $result['waiver_quotes'][60]);
        $this->assertSame('72.00', $result['waiver_quotes'][180]);
        $this->assertSame('80.00', $result['deposit']['deposit_amount']);
    }

    public function test_calculator_skips_segment_when_weekday_does_not_match(): void
    {
        $calculator = $this->makeCalculator();
        $rule = new PriceRule(
            id: 5,
            ruleNo: 'RULE-WEEKDAY',
            scopeType: 'store',
            storeId: 15,
            businessType: 'billiards',
        );
        $segment = new PriceSegment(
            id: 51,
            priceRuleId: 5,
            startTime: '09:00:00',
            endTime: '18:00:00',
            durationSeconds: 32400,
            hourlyPrice: '30.00',
            pricePerSecondCent: '0.8333',
            weekday: 1,
        );

        $active = $calculator->findActiveSegment(
            new DateTimeImmutable('2026-06-11 10:00:00'),
            [$segment]
        );

        $this->assertNull($active);
    }

    private function makeCalculator(): PriceCalculator
    {
        return new PriceCalculator(
            new PriceRuleService(),
            new DepositRuleService(),
            new PackagePriceService(),
            new SpecialDayPriceService(),
            new BusinessHourService(),
        );
    }
}
