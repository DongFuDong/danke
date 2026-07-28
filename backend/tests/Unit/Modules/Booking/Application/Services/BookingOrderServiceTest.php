<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Jobs\RetryBookingTransferJob;
use App\Modules\Booking\Application\Services\BookingOrderService;
use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Booking\Domain\Events\BookingTransferFailed;
use PHPUnit\Framework\TestCase;

class BookingOrderServiceTest extends TestCase
{
    public function test_transfer_failure_exposes_retry_job_and_failed_translation_event(): void
    {
        $service = new BookingOrderService();

        $result = $service->transferStartDueReservation('PB20260606003', [
            'should_fail' => true,
        ]);

        $this->assertSame('failed', $result['status']);
        $this->assertSame('FAILED', $result['transfer_status']);
        $this->assertSame(BookingTransferFailed::class, $result['translated_event']);
        $this->assertSame(RetryBookingTransferJob::class, $result['retry_job']);
        $this->assertSame(BookingStartDue::class, $result['booking_event_chain']['booking_side_event']);
    }

    public function test_instant_transfer_has_dedicated_idempotency_scope_for_start_now_scene(): void
    {
        $service = new BookingOrderService();

        $result = $service->transferInstantReservation('PB20260606004');

        $this->assertSame('instant', $result['transfer_type']);
        $this->assertSame(BookingIdempotencyKey::BOOKING_START_NOW, $result['idempotency_scope']);
        $this->assertSame('SUCCEEDED', $result['transfer_status']);
    }
}
