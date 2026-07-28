<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Services\BillingRuleReadService;
use App\Modules\Billing\Application\Services\TimeSegmentPriceResolver;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPriceRuleRepository;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class BillingRuleReadServiceTest extends TestCase
{
    public function test_single_segment_rule_is_read_stably(): void
    {
        $service = $this->makeService(
            rules: [$this->storeRule(id: 1, strategy: 'minute')],
            segments: [
                $this->segment(id: 101, priceRuleId: 1, startTime: '09:00:00', endTime: '18:00:00', hourlyPrice: '36.00'),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-08 10:00:00',
            endAt: '2026-06-08 11:00:00',
            storeId: 10,
        ));

        $this->assertSame('RULE-STORE-1', $result['matched_rule']?->ruleNo);
        $this->assertCount(1, $result['matched_segments']);
        $this->assertSame(101, $result['active_segment']?->id);
        $this->assertSame('minute', $result['billing_strategy']);
    }

    public function test_multi_segment_rule_hits_correct_time_window(): void
    {
        $service = $this->makeService(
            rules: [$this->storeRule(id: 2, strategy: 'minute')],
            segments: [
                $this->segment(id: 201, priceRuleId: 2, startTime: '09:00:00', endTime: '12:00:00', hourlyPrice: '30.00', sortOrder: 1),
                $this->segment(id: 202, priceRuleId: 2, startTime: '12:00:00', endTime: '18:00:00', hourlyPrice: '48.00', sortOrder: 2),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-08 13:30:00',
            endAt: '2026-06-08 14:30:00',
            storeId: 10,
        ));

        $this->assertCount(2, $result['matched_segments']);
        $this->assertSame(202, $result['active_segment']?->id);
        $this->assertSame('12:00:00', $result['active_window']['start']->format('H:i:s'));
    }

    public function test_cross_day_segment_can_be_read_after_midnight(): void
    {
        $service = $this->makeService(
            rules: [$this->roomRule(id: 3, roomId: 301)],
            segments: [
                $this->segment(
                    id: 301,
                    priceRuleId: 3,
                    startTime: '22:00:00',
                    endTime: '02:00:00',
                    hourlyPrice: '40.00',
                    sortOrder: 1,
                    weekday: 1,
                ),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-09 01:00:00',
            endAt: '2026-06-09 02:00:00',
            storeId: 10,
            categoryId: 20,
            roomId: 301,
        ));

        $this->assertSame(301, $result['active_segment']?->id);
        $this->assertSame('2026-06-08 22:00:00', $result['active_window']['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-09 02:00:00', $result['active_window']['end']->format('Y-m-d H:i:s'));
    }

    public function test_weekday_filter_skips_non_matching_segment(): void
    {
        $service = $this->makeService(
            rules: [$this->storeRule(id: 4)],
            segments: [
                $this->segment(id: 401, priceRuleId: 4, startTime: '09:00:00', endTime: '18:00:00', hourlyPrice: '25.00', weekday: 2),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-11 10:00:00',
            endAt: '2026-06-11 11:00:00',
            storeId: 10,
        ));

        $this->assertNull($result['active_segment']);
        $this->assertSame('minute', $result['billing_strategy']);
    }

    public function test_room_rule_has_priority_over_category_and_store(): void
    {
        $service = $this->makeService(
            rules: [
                $this->storeRule(id: 5),
                $this->categoryRule(id: 6, categoryId: 20),
                $this->roomRule(id: 7, roomId: 701),
            ],
            segments: [
                $this->segment(id: 501, priceRuleId: 5, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '20.00'),
                $this->segment(id: 601, priceRuleId: 6, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '30.00'),
                $this->segment(id: 701, priceRuleId: 7, startTime: '00:00:00', endTime: '00:00:00', hourlyPrice: '50.00'),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-08 20:00:00',
            endAt: '2026-06-08 21:00:00',
            storeId: 10,
            categoryId: 20,
            roomId: 701,
        ));

        $this->assertSame('room', $result['matched_rule']?->scopeType);
        $this->assertSame('RULE-ROOM-7', $result['matched_rule']?->ruleNo);
        $this->assertSame(701, $result['active_segment']?->id);
    }

    public function test_package_block_strategy_is_read_with_segment_fields(): void
    {
        $service = $this->makeService(
            rules: [$this->storeRule(id: 8, strategy: 'package_block')],
            segments: [
                $this->segment(
                    id: 801,
                    priceRuleId: 8,
                    startTime: '18:00:00',
                    endTime: '23:00:00',
                    hourlyPrice: '0.00',
                    priceType: 'package_block',
                    packagePrice: '68.00',
                    packageMinutes: 120,
                ),
            ],
        );

        $result = $service->read($this->context(
            startAt: '2026-06-08 18:30:00',
            endAt: '2026-06-08 20:30:00',
            storeId: 10,
        ));

        $this->assertSame('package_block', $result['billing_strategy']);
        $this->assertSame('package_block', $result['active_segment']?->priceType);
        $this->assertSame('68.00', $result['active_segment']?->packagePrice);
        $this->assertSame(120, $result['active_segment']?->packageMinutes);
    }

    private function makeService(array $rules, array $segments): BillingRuleReadService
    {
        return new BillingRuleReadService(
            new InMemoryPriceRuleRepository($rules, $segments),
            new PriceRuleService(),
            new TimeSegmentPriceResolver(),
        );
    }

    private function context(
        string $startAt,
        string $endAt,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
    ): BillingContext {
        return new BillingContext(
            scenario: 'booking_preview',
            startAt: new DateTimeImmutable($startAt),
            endAt: new DateTimeImmutable($endAt),
            storeId: $storeId,
            categoryId: $categoryId,
            roomId: $roomId,
            businessType: 'billiards',
        );
    }

    private function storeRule(int $id, string $strategy = 'minute'): PriceRule
    {
        return new PriceRule(
            id: $id,
            ruleNo: 'RULE-STORE-' . $id,
            scopeType: 'store',
            storeId: 10,
            businessType: 'billiards',
            billingStrategy: $strategy,
        );
    }

    private function categoryRule(int $id, int $categoryId): PriceRule
    {
        return new PriceRule(
            id: $id,
            ruleNo: 'RULE-CATEGORY-' . $id,
            scopeType: 'category',
            storeId: 10,
            categoryId: $categoryId,
            businessType: 'billiards',
            billingStrategy: 'minute',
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
            billingStrategy: 'minute',
        );
    }

    private function segment(
        int $id,
        int $priceRuleId,
        string $startTime,
        string $endTime,
        string $hourlyPrice,
        int $sortOrder = 0,
        ?int $weekday = null,
        string $priceType = 'minute',
        ?string $packagePrice = null,
        ?int $packageMinutes = null,
    ): PriceSegment {
        $pricePerSecondCent = $hourlyPrice === '0.00'
            ? '0.0000'
            : number_format((((float) $hourlyPrice) * 100) / 3600, 4, '.', '');

        return new PriceSegment(
            id: $id,
            priceRuleId: $priceRuleId,
            startTime: $startTime,
            endTime: $endTime,
            durationSeconds: 0,
            hourlyPrice: $hourlyPrice,
            pricePerSecondCent: $pricePerSecondCent,
            sortOrder: $sortOrder,
            weekday: $weekday,
            enabled: true,
            priceType: $priceType,
            packagePrice: $packagePrice,
            packageMinutes: $packageMinutes,
        );
    }
}
