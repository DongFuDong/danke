<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\BookingTransferProjectionService;
use App\Modules\Booking\Domain\Events\BookingCreated;
use App\Modules\Booking\Domain\Events\BookingRefundRequested;
use App\Modules\Booking\Domain\Events\BookingTransferred;
use App\Modules\Device\Domain\Events\DeviceCommandFailed;
use PHPUnit\Framework\TestCase;

class BookingTransferProjectionServiceTest extends TestCase
{
    public function test_projection_aggregates_payment_refund_transfer_and_device_status_for_admin_query(): void
    {
        $service = new BookingTransferProjectionService();

        $service->applyEvent(new BookingCreated(
            reservationNo: 'PB20260606006',
            paymentGroupNo: 'PG-1006',
        ));
        $service->applyEvent(new BookingRefundRequested(
            reservationNo: 'PB20260606006',
            refundGroupNo: 'RG-1006',
        ));
        $service->applyEvent(new BookingTransferred(
            reservationNo: 'PB20260606006',
            orderNo: 'ORD-1006',
            transferStatus: 'SUCCEEDED',
        ));
        $service->applyEvent(new DeviceCommandFailed(
            commandNo: 'device_open:ORD-1006',
            reservationNo: 'PB20260606006',
            failureReason: 'mqtt timeout',
        ));

        $projection = $service->projectionForAdmin('PB20260606006');

        $this->assertSame('PG-1006', $projection['payment_group_no']);
        $this->assertSame('RG-1006', $projection['refund_group_no']);
        $this->assertSame('SUCCEEDED', $projection['transfer_status']);
        $this->assertSame('FAILED', $projection['device_status_summary']);
        $this->assertSame('ORD-1006', $projection['order_no']);
    }
}
