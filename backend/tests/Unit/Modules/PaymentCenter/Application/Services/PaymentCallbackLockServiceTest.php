<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Application\Services\PaymentCallbackLockService;
use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Shared\Support\Lock\LockService;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class PaymentCallbackLockServiceTest extends TestCase
{
    public function test_payment_lock_keys_cover_out_trade_no_and_channel_trade_no(): void
    {
        $service = new PaymentCallbackLockService(new LockService(new InMemoryLockStore()));

        $keys = $service->buildLockKeys($this->paymentCallback());

        $this->assertSame('payment:callback:wechat:ORDER-LOCK-1', $keys->primaryKey);
        $this->assertContains('payment:callback:channel_trade:wechat:WX-LOCK-1', $keys->candidates);
    }

    public function test_refund_lock_keys_cover_out_refund_no_and_channel_refund_no(): void
    {
        $service = new PaymentCallbackLockService(new LockService(new InMemoryLockStore()));

        $keys = $service->buildLockKeys($this->refundCallback());

        $this->assertSame('payment:callback:refund:wechat:RF-LOCK-1', $keys->primaryKey);
        $this->assertContains('payment:callback:channel_trade:wechat:WX-RF-LOCK-1', $keys->candidates);
    }

    private function paymentCallback(): ParsedPaymentCallbackDto
    {
        return new ParsedPaymentCallbackDto(
            callbackNo: 'CB-LOCK-1',
            channel: PaymentChannel::WECHAT,
            callbackType: PaymentCallbackType::PAYMENT,
            outTradeNo: 'ORDER-LOCK-1',
            outRefundNo: null,
            channelTradeNo: 'WX-LOCK-1',
            channelRefundNo: null,
            paymentOrderNo: 'PAY-LOCK-1',
            businessNo: 'ORDER-LOCK-1',
            scene: PaymentScene::ORDER_CREATE,
            status: PaymentStatus::PAID,
            requestedAmount: Money::fromDecimal('10.00'),
            settledAmount: Money::fromDecimal('10.00'),
            occurredAt: new DateTimeImmutable(),
            rawPayload: [],
            parsedPayload: [],
        );
    }

    private function refundCallback(): ParsedPaymentCallbackDto
    {
        return new ParsedPaymentCallbackDto(
            callbackNo: 'CB-LOCK-2',
            channel: PaymentChannel::WECHAT,
            callbackType: PaymentCallbackType::REFUND,
            outTradeNo: 'ORDER-LOCK-2',
            outRefundNo: 'RF-LOCK-1',
            channelTradeNo: null,
            channelRefundNo: 'WX-RF-LOCK-1',
            paymentOrderNo: 'PAY-LOCK-2',
            businessNo: 'ORDER-LOCK-2',
            scene: PaymentScene::BOOKING_CANCEL_REFUND,
            status: PaymentStatus::REFUNDED,
            requestedAmount: Money::fromDecimal('5.00'),
            settledAmount: Money::fromDecimal('5.00'),
            occurredAt: new DateTimeImmutable(),
            rawPayload: [],
            parsedPayload: [],
        );
    }
}
