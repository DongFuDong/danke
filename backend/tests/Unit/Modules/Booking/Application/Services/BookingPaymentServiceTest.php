<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\BookingPaymentService;
use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Booking\Domain\Events\BookingPaid;
use App\Modules\Booking\Domain\Events\BookingRefunded;
use App\Shared\Support\Idempotency\IdempotencyService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Idempotency\InMemoryIdempotencyRecordRepository;

class BookingPaymentServiceTest extends TestCase
{
    public function test_duplicate_payment_callback_uses_unified_idempotent_entry_and_translates_to_booking_paid(): void
    {
        $service = new BookingPaymentService(
            idempotencyService: new IdempotencyService(new InMemoryIdempotencyRecordRepository())
        );

        $payload = [
            'channel' => 'wechat',
            'out_trade_no' => 'PB20260606001',
            'channel_trade_no' => 'WX-BOOKING-1001',
            'amount' => '88.00',
        ];

        $first = $service->handlePaymentSucceeded('PB20260606001', $payload);
        $second = $service->handlePaymentSucceeded('PB20260606001', $payload);

        $this->assertSame(BookingIdempotencyKey::PAYMENT_CALLBACK, $first['idempotency_scope']);
        $this->assertSame(BookingPaid::class, $first['translated_event']);
        $this->assertTrue($first['idempotency']['was_executed']);
        $this->assertTrue($second['idempotency']['was_replayed']);
        $this->assertSame(
            BookingPaid::class,
            $second['idempotency']['response_body']['booking_side_event']
        );
    }

    public function test_refund_callback_uses_unified_entry_and_translates_to_booking_refunded(): void
    {
        $service = new BookingPaymentService(
            idempotencyService: new IdempotencyService(new InMemoryIdempotencyRecordRepository())
        );

        $payload = [
            'channel' => 'wechat',
            'out_trade_no' => 'PB20260606002',
            'channel_refund_no' => 'RF-BOOKING-1002',
            'refund_group_no' => 'RG-BOOKING-1002',
            'amount' => '20.00',
        ];

        $result = $service->handleRefundSucceeded('PB20260606002', $payload);

        $this->assertSame(BookingIdempotencyKey::REFUND_CALLBACK, $result['idempotency_scope']);
        $this->assertSame(BookingRefunded::class, $result['translated_event']);
        $this->assertTrue($result['idempotency']['was_executed']);
        $this->assertSame('SUCCEEDED', $result['gateway_status']);
    }
}
