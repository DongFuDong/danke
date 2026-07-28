<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\BookingCenter;
use App\Modules\Booking\Application\Services\BookingOrderService;
use App\Modules\Booking\Application\Services\BookingPaymentService;
use App\Modules\Booking\Application\Services\BookingQueryService;
use App\Modules\Booking\Application\Services\BookingRenewService;
use App\Modules\Booking\Application\Services\BookingRescheduleService;
use App\Modules\Booking\Application\Services\BookingShareService;
use App\Modules\Booking\Application\Services\TimeSlotService;
use PHPUnit\Framework\TestCase;

class BookingCenterTest extends TestCase
{
    private function makeService(): BookingCenter
    {
        return new BookingCenter(
            new BookingQueryService(),
            new TimeSlotService(),
            new BookingOrderService(),
            new BookingPaymentService(),
            new BookingRenewService(),
            new BookingRescheduleService(),
            new BookingShareService(),
        );
    }

    public function test_create_reservation_only_orchestrates_slot_hold_and_payment_delegation(): void
    {
        $service = $this->makeService();

        $result = $service->createReservation([
            'room_id' => 301,
            'start_at' => '2026-06-04T08:00:00+08:00',
            'end_at' => '2026-06-04T10:00:00+08:00',
        ]);

        $this->assertSame('create_reservation', $result['action']);
        $this->assertSame('hold_slots', $result['time_slot_hold']['action']);
        $this->assertSame('booking_locks', $result['time_slot_hold']['lock_table']);
        $this->assertSame('create_payment_intent', $result['payment']['action']);
        $this->assertSame('PaymentCenter', $result['payment']['delegates_to']);
        $this->assertStringContainsString(
            'without directly calling payment channels or device commands',
            $result['message']
        );
    }

    public function test_start_reservation_delegates_transfer_to_order_service(): void
    {
        $service = $this->makeService();

        $result = $service->startReservation('PB20260604001', [
            'operator' => 'user',
        ]);

        $this->assertSame('start_reservation', $result['action']);
        $this->assertSame('transfer_to_order', $result['order_transfer']['action']);
        $this->assertSame('OrderCenter', $result['order_transfer']['delegates_to']);
        $this->assertSame('instant', $result['order_transfer']['transfer_type']);
        $this->assertStringContainsString('does not directly drive room state or devices', $result['message']);
    }

    public function test_query_available_slots_keeps_pricing_outside_time_slot_service(): void
    {
        $service = $this->makeService();

        $result = $service->queryAvailableSlots([
            'room_id' => 301,
            'start_at' => '2026-06-04T08:00:00+08:00',
            'end_at' => '2026-06-04T10:00:00+08:00',
        ]);

        $this->assertSame('query_available_slots', $result['action']);
        $this->assertSame('query_available_slots', $result['detail']['action']);
        $this->assertSame('booking_locks', $result['detail']['slot_truth']);
        $this->assertSame('PricingCenter', $result['detail']['pricing_responsibility']);
        $this->assertStringContainsString('slot queries', $result['message']);
    }
}
