<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Discount\Application\Services;

use App\Modules\Discount\Application\AssetAdapters\CardAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\CouponAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\GiftBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\PrincipalBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\ThirdPartyVoucherAssetAdapter;
use App\Modules\Discount\Application\Services\DiscountApplyService;
use App\Modules\Discount\Application\Services\DiscountCenter;
use App\Modules\Discount\Application\Services\DiscountEligibilityService;
use App\Modules\Discount\Application\Services\DiscountReservationService;
use App\Modules\Discount\Application\Services\DiscountRollbackService;
use PHPUnit\Framework\TestCase;

class DiscountCenterTest extends TestCase
{
    public function test_eligible_asset_is_accepted(): void
    {
        $center = $this->makeCenter();

        $result = $center->checkEligibility([
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '18.00'],
        ]);

        $this->assertCount(1, $result['eligible']);
        $this->assertCount(0, $result['rejected']);
        $this->assertSame('coupon', $result['eligible'][0]['asset_type']);
    }

    public function test_ineligible_asset_is_rejected(): void
    {
        $center = $this->makeCenter();

        $result = $center->checkEligibility([
            ['asset_type' => 'gift_balance', 'asset_no' => 'WB-001', 'gift_balance' => '0.00'],
        ]);

        $this->assertCount(0, $result['eligible']);
        $this->assertCount(1, $result['rejected']);
        $this->assertSame('not_eligible', $result['rejected'][0]['reason']);
    }

    public function test_stack_conflict_is_flagged_when_card_and_coupon_coexist(): void
    {
        $center = $this->makeCenter();

        $plan = $center->selectOptimalPlan([
            ['asset_type' => 'card', 'benefit_no' => 'CARD-001', 'remaining_minutes' => 120],
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '30.00'],
        ]);

        $this->assertTrue($plan->conflicted);
        $this->assertSame('conflict_detected', $plan->stackRuleCode);
    }

    public function test_best_coupon_selection_prefers_highest_deduct_amount_within_coupon_type(): void
    {
        $center = $this->makeCenter();

        $plan = $center->selectOptimalPlan([
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '10.00'],
            ['asset_type' => 'coupon', 'asset_no' => 'CP-002', 'deduct_amount' => '30.00'],
        ]);

        $this->assertSame('best-coupon', $plan->planCode);
        $this->assertSame('CP-002', $plan->selectedAssets[0]['asset_no']);
        $this->assertSame('30.00', $plan->couponDeductAmount);
    }

    public function test_free_duration_priority_beats_coupon_selection(): void
    {
        $center = $this->makeCenter();

        $plan = $center->selectOptimalPlan([
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '50.00'],
            ['asset_type' => 'card', 'benefit_no' => 'CARD-001', 'remaining_minutes' => 120],
        ]);

        $this->assertSame('best-card', $plan->planCode);
        $this->assertSame('120.00', $plan->freeDurationDeductAmount);
        $this->assertSame('0.00', $plan->couponDeductAmount);
    }

    public function test_gift_balance_priority_beats_coupon_when_no_card_exists(): void
    {
        $center = $this->makeCenter();

        $plan = $center->selectOptimalPlan([
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '40.00'],
            ['asset_type' => 'gift_balance', 'wallet_account_no' => 'WA-001', 'gift_balance' => '12.50'],
        ]);

        $this->assertSame('best-gift_balance', $plan->planCode);
        $this->assertSame('12.50', $plan->giftBalancePaidAmount);
        $this->assertSame('gift_balance', $plan->selectedAssets[0]['asset_type']);
    }

    public function test_unpaid_release_marks_assets_as_rolled_back(): void
    {
        $center = $this->makeCenter();

        $result = $center->release('ORD-1001', [
            ['asset_type' => 'coupon', 'asset_no' => 'CP-001', 'deduct_amount' => '20.00'],
        ]);

        $this->assertSame('rolled_back', $result->status);
        $this->assertSame('unpaid', $result->metadata['release_reason']);
        $this->assertSame('rolled_back', $result->releasedAssets[0]['rollback_status']);
    }

    public function test_refund_rollback_keeps_business_no_and_release_payload(): void
    {
        $center = $this->makeCenter();

        $result = $center->rollback('REFUND-1001', [
            ['asset_type' => 'third_party_voucher', 'voucher_code' => 'V-001', 'amount' => '28.00', 'successful' => true],
        ], [
            'reason' => 'refund',
        ]);

        $this->assertSame('rolled_back', $result->status);
        $this->assertSame('REFUND-1001', $result->businessNo);
        $this->assertSame('refund', $result->metadata['reason']);
    }

    public function test_duplicate_callback_rollback_is_idempotent(): void
    {
        $center = $this->makeCenter();

        $result = $center->rollback('CALLBACK-1001', [
            ['asset_type' => 'principal_balance', 'wallet_account_no' => 'WA-002', 'principal_balance' => '8.80'],
        ], [
            'already_released' => true,
            'callback_no' => 'CB-001',
        ]);

        $this->assertSame('idempotent', $result->status);
        $this->assertTrue($result->idempotent);
        $this->assertSame('CB-001', $result->metadata['callback_no']);
    }

    public function test_apply_result_carries_discount_breakdown_amounts(): void
    {
        $center = $this->makeCenter();

        $plan = $center->selectOptimalPlan([
            ['asset_type' => 'coupon', 'asset_no' => 'CP-009', 'deduct_amount' => '16.80'],
        ]);
        $result = $center->apply('ORD-APPLY-001', $plan, $plan->selectedAssets);

        $this->assertSame('applied', $result->status);
        $this->assertSame('16.80', $result->couponDeductAmount);
        $this->assertSame('CP-009', $result->appliedAssets[0]['asset_no']);
        $this->assertSame($plan->breakdown, $result->discountBreakdown);
    }

    private function makeCenter(): DiscountCenter
    {
        $adapters = [
            new CardAssetAdapter(),
            new CouponAssetAdapter(),
            new GiftBalanceAssetAdapter(),
            new PrincipalBalanceAssetAdapter(),
            new ThirdPartyVoucherAssetAdapter(),
        ];

        return new DiscountCenter(
            new DiscountEligibilityService($adapters),
            new DiscountReservationService($adapters),
            new DiscountApplyService($adapters),
            new DiscountRollbackService($adapters),
        );
    }
}
