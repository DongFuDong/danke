<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Jobs\RetryDeviceOpenCommandJob;
use App\Modules\Booking\Application\Services\BookingDeviceCoordinator;
use App\Modules\Booking\Application\Services\BookingTransferProjectionService;
use App\Modules\Booking\Application\Services\FakeDeviceCommandService;
use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Device\Domain\Events\DeviceCommandFailed;
use App\Modules\Order\Domain\Events\OrderStarted;
use PHPUnit\Framework\TestCase;

class BookingDeviceCoordinatorTest extends TestCase
{
    public function test_device_failure_does_not_block_payment_side_success_persistence(): void
    {
        $projectionService = new BookingTransferProjectionService();
        $coordinator = new BookingDeviceCoordinator(
            deviceCommandService: new FakeDeviceCommandService(failStart: true),
            projectionService: $projectionService,
        );

        $result = $coordinator->requestStartDevices(new OrderStarted(
            orderNo: 'ORD-BOOKING-1001',
            context: [
                'reservation_no' => 'PB20260606005',
            ],
        ));

        $projection = $projectionService->projectionForAdmin('PB20260606005');

        $this->assertSame('FAILED', $result['status']);
        $this->assertTrue($result['non_blocking']);
        $this->assertTrue($result['device_failure_does_not_block_payment_persistence']);
        $this->assertSame(DeviceCommandFailed::class, $result['translated_event']);
        $this->assertSame(RetryDeviceOpenCommandJob::class, $result['retry_job']);
        $this->assertSame(BookingIdempotencyKey::DEVICE_OPEN, $result['idempotency_scope']);
        $this->assertSame('FAILED', $projection['device_status_summary']);
    }
}
