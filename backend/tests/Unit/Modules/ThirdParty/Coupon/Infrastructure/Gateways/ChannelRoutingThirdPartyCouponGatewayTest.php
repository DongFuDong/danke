<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\ThirdParty\Coupon\Infrastructure\Gateways;

use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\ChannelRoutingThirdPartyCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\DouyinCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\FakeThirdPartyCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\MeituanCouponGateway;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ChannelRoutingThirdPartyCouponGatewayTest extends TestCase
{
    public function test_router_dispatches_to_meituan_gateway_by_channel_type(): void
    {
        $gateway = new ChannelRoutingThirdPartyCouponGateway([
            new MeituanCouponGateway(),
            new DouyinCouponGateway(),
            new FakeThirdPartyCouponGateway(),
        ]);

        $result = $gateway->consume(new ThirdPartyCouponRequestDto(
            channelType: 'meituan_coupon',
            requestNo: 'TPC-REQ-8101',
            voucherCode: 'MT-COUPON-8101',
            userId: 1,
            storeId: 2,
            verifyId: 'MT-VERIFY-8101',
        ));

        $this->assertSame('meituan_coupon', $result->channelType);
        $this->assertSame('CONSUMED', $result->status);
    }

    public function test_router_dispatches_to_douyin_gateway_by_channel_type(): void
    {
        $gateway = new ChannelRoutingThirdPartyCouponGateway([
            new MeituanCouponGateway(),
            new DouyinCouponGateway(),
            new FakeThirdPartyCouponGateway(),
        ]);

        $result = $gateway->query(new ThirdPartyCouponQueryRequestDto(
            channelType: 'douyin_coupon',
            requestNo: 'TPC-REQ-8102',
            voucherCode: 'DY-COUPON-8102',
            userId: 1,
            storeId: 2,
            verifyId: 'DY-VERIFY-8102',
        ));

        $this->assertSame('douyin_coupon', $result->channelType);
        $this->assertSame('QUERIED', $result->status);
    }

    public function test_router_rejects_unknown_channel_type(): void
    {
        $gateway = new ChannelRoutingThirdPartyCouponGateway([
            new MeituanCouponGateway(),
            new DouyinCouponGateway(),
        ]);

        $this->expectException(InvalidArgumentException::class);

        $gateway->verify(new ThirdPartyCouponRequestDto(
            channelType: 'unknown_coupon',
            requestNo: 'TPC-REQ-8103',
            voucherCode: 'UNKNOWN-8103',
            userId: 1,
            storeId: 2,
        ));
    }
}
