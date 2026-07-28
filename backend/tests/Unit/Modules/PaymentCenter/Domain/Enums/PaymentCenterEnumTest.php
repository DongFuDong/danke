<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Domain\Enums;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use PHPUnit\Framework\TestCase;

class PaymentCenterEnumTest extends TestCase
{
    public function test_required_scenes_channels_and_status_transitions_are_available(): void
    {
        $this->assertSame('booking_create', PaymentScene::BOOKING_CREATE->value);
        $this->assertSame('booking_renew', PaymentScene::BOOKING_RENEW->value);
        $this->assertSame('booking_reschedule_diff', PaymentScene::BOOKING_RESCHEDULE_DIFF->value);
        $this->assertSame('order_create', PaymentScene::ORDER_CREATE->value);
        $this->assertSame('recharge', PaymentScene::RECHARGE->value);
        $this->assertSame('buy_card', PaymentScene::BUY_CARD->value);
        $this->assertSame('assist_pay', PaymentScene::ASSIST_PAY->value);
        $this->assertTrue(PaymentScene::BOOKING_CANCEL_REFUND->isRefundScene());

        $this->assertTrue(PaymentChannel::WECHAT->isMoneyChannel());
        $this->assertTrue(PaymentChannel::HUIFU->isMoneyChannel());
        $this->assertTrue(PaymentChannel::FUYOU->isMoneyChannel());
        $this->assertTrue(PaymentChannel::BALANCE->isMoneyChannel());
        $this->assertTrue(PaymentChannel::CASH->isMoneyChannel());
        $this->assertTrue(PaymentChannel::DOUYIN_VOUCHER->isVoucherChannel());
        $this->assertTrue(PaymentChannel::MEITUAN_VOUCHER->isVoucherChannel());
        $this->assertTrue(PaymentChannel::BENEFIT_COUPON->isVoucherChannel());

        $this->assertTrue(PaymentStatus::PENDING->canTransitionTo(PaymentStatus::PAID));
        $this->assertTrue(PaymentStatus::PAID->canTransitionTo(PaymentStatus::REFUNDING));
        $this->assertFalse(PaymentStatus::PAID->canTransitionTo(PaymentStatus::CREATED));
    }
}
