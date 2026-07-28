<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Application\Services\BenefitGrantService;
use App\Modules\Benefit\Application\Services\BenefitOrderService;
use App\Modules\Benefit\Application\Services\MemberBenefitService;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;
use PHPUnit\Framework\TestCase;

class BenefitGrantServiceTest extends TestCase
{
    public function test_third_party_coupon_consume_grants_member_benefit_through_benefit_center(): void
    {
        $memberBenefitRepository = new InMemoryMemberBenefitRepository();
        $benefitOrderRepository = new InMemoryBenefitOrderRepository();

        $service = new BenefitGrantService(
            new MemberBenefitService($memberBenefitRepository),
            new BenefitOrderService($benefitOrderRepository),
        );

        $benefit = $service->grantFromThirdPartyCoupon(new ThirdPartyCouponConsumed(
            channelType: 'meituan_coupon',
            voucherCode: 'MT-COUPON-7001',
            verifyId: 'MT-VERIFY-7001',
            userId: 7001,
            storeId: 8001,
            sourceRequestNo: 'TPC-REQ-7001',
            amount: '99.00',
            title: 'Meituan Annual Card',
            rawPayload: [
                'platform' => 'meituan',
                'raw' => 'payload',
            ],
        ));

        $this->assertNotNull($benefit->id);
        $this->assertSame(BenefitType::THIRD_PARTY_COUPON, $benefit->benefitType);
        $this->assertSame('third_party_verify', $benefit->sourceType);
        $this->assertSame('TPC-REQ-7001', $benefit->sourceNo);
        $this->assertSame('meituan_coupon', $benefit->thirdChannelType);
        $this->assertSame('MT-COUPON-7001', $benefit->thirdVoucherCode);
        $this->assertSame('MT-VERIFY-7001', $benefit->thirdVerifyId);
        $this->assertSame(1, count($benefitOrderRepository->all()));

        $orders = array_values($benefitOrderRepository->all());
        $this->assertSame('third_party_verify', $orders[0]->sourceType);
        $this->assertSame('success', $orders[0]->grantStatus);
        $this->assertSame($benefit->id, $orders[0]->grantedBenefitId);
    }

    public function test_duplicate_consume_event_does_not_create_second_member_benefit(): void
    {
        $memberBenefitRepository = new InMemoryMemberBenefitRepository();
        $benefitOrderRepository = new InMemoryBenefitOrderRepository();

        $service = new BenefitGrantService(
            new MemberBenefitService($memberBenefitRepository),
            new BenefitOrderService($benefitOrderRepository),
        );

        $event = new ThirdPartyCouponConsumed(
            channelType: 'douyin_coupon',
            voucherCode: 'DY-COUPON-7002',
            verifyId: 'DY-VERIFY-7002',
            userId: 7002,
            storeId: 8002,
            sourceRequestNo: 'TPC-REQ-7002',
            amount: '59.00',
            title: 'Douyin Trial Card',
            rawPayload: ['platform' => 'douyin'],
        );

        $first = $service->grantFromThirdPartyCoupon($event);
        $second = $service->grantFromThirdPartyCoupon($event);

        $this->assertSame($first->benefitNo, $second->benefitNo);
        $this->assertSame(1, count($benefitOrderRepository->all()));
    }
}
