<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class PriceRuleServiceTest extends TestCase
{
    public function test_service_prefers_room_scope_over_category_and_store_scope(): void
    {
        $service = new PriceRuleService();
        $at = new DateTimeImmutable('2026-06-05 20:00:00');

        $storeRule = new PriceRule(id: 1, ruleNo: 'STORE', scopeType: 'store', storeId: 10, businessType: 'billiards');
        $categoryRule = new PriceRule(id: 2, ruleNo: 'CATEGORY', scopeType: 'category', storeId: 10, categoryId: 8, businessType: 'billiards');
        $roomRule = new PriceRule(id: 3, ruleNo: 'ROOM', scopeType: 'room', storeId: 10, categoryId: 8, roomId: 99, businessType: 'billiards');

        $picked = $service->pickApplicableRule(
            [$storeRule, $categoryRule, $roomRule],
            $at,
            storeId: 10,
            categoryId: 8,
            roomId: 99,
            businessType: 'billiards',
        );

        $this->assertSame(3, $picked?->id);
    }

    public function test_service_supports_version_and_effective_window_selection(): void
    {
        $service = new PriceRuleService();
        $at = new DateTimeImmutable('2026-06-05 20:00:00');

        $oldRule = new PriceRule(
            id: 11,
            ruleNo: 'STORE-V',
            scopeType: 'store',
            storeId: 10,
            businessType: 'billiards',
            version: 1,
            effectiveFrom: new DateTimeImmutable('2026-01-01 00:00:00'),
        );
        $newRule = new PriceRule(
            id: 12,
            ruleNo: 'STORE-V',
            scopeType: 'store',
            storeId: 10,
            businessType: 'billiards',
            version: 2,
            effectiveFrom: new DateTimeImmutable('2026-06-01 00:00:00'),
        );

        $picked = $service->pickApplicableRule(
            [$oldRule, $newRule],
            $at,
            storeId: 10,
            businessType: 'billiards',
        );

        $this->assertSame(12, $picked?->id);
        $this->assertSame(2, $picked?->version);
    }
}
