<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Domain\Events\BookingCreated;
use App\Modules\Booking\Domain\Events\BookingPaid;
use App\Modules\Booking\Domain\Events\BookingRefundRequested;
use App\Modules\Booking\Domain\Events\BookingRefunded;
use App\Modules\Booking\Domain\Events\BookingRenewPaid;
use App\Modules\Booking\Domain\Events\BookingTransferFailed;
use App\Modules\Booking\Domain\Events\BookingTransferred;
use App\Modules\Device\Domain\Events\DeviceCommandFailed;

class BookingTransferProjectionService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $projections = [];

    /**
     * @return array<string, mixed>
     */
    public function applyEvent(object $event): array
    {
        return match (true) {
            $event instanceof BookingCreated => $this->mergeProjection($event->reservationNo, [
                'payment_group_no' => $event->paymentGroupNo,
            ]),
            $event instanceof BookingPaid => $this->mergeProjection($event->reservationNo, [
                'payment_group_no' => $event->paymentGroupNo,
            ]),
            $event instanceof BookingRenewPaid => $this->mergeProjection($event->reservationNo, [
                'payment_group_no' => $event->paymentGroupNo,
            ]),
            $event instanceof BookingRefundRequested => $this->mergeProjection($event->reservationNo, [
                'refund_group_no' => $event->refundGroupNo,
            ]),
            $event instanceof BookingRefunded => $this->mergeProjection($event->reservationNo, [
                'refund_group_no' => $event->refundGroupNo,
            ]),
            $event instanceof BookingTransferred => $this->mergeProjection($event->reservationNo, [
                'transfer_status' => $event->transferStatus,
                'order_no' => $event->orderNo,
            ]),
            $event instanceof BookingTransferFailed => $this->mergeProjection($event->reservationNo, [
                'transfer_status' => 'FAILED',
                'transfer_failure_reason' => $event->failureReason,
            ]),
            $event instanceof DeviceCommandFailed => $this->mergeProjection((string) $event->reservationNo, [
                'device_status_summary' => 'FAILED',
                'device_failure_reason' => $event->failureReason,
            ]),
            default => [
                'event_class' => $event::class,
                'projection_status' => 'ignored',
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function markDeviceStatus(string $reservationNo, string $summary, array $context = []): array
    {
        return $this->mergeProjection($reservationNo, [
            'device_status_summary' => $summary,
            'device_context' => $context,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function projectionForAdmin(string $reservationNo): array
    {
        return $this->projections[$reservationNo] ?? $this->defaultProjection($reservationNo);
    }

    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private function mergeProjection(string $reservationNo, array $changes): array
    {
        $base = $this->projections[$reservationNo] ?? $this->defaultProjection($reservationNo);
        $projection = array_merge($base, array_filter(
            $changes,
            static fn (mixed $value): bool => $value !== null
        ));

        $projection['updated_from'] = array_keys($changes);
        $this->projections[$reservationNo] = $projection;

        return $projection;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultProjection(string $reservationNo): array
    {
        return [
            'reservation_no' => $reservationNo,
            'payment_group_no' => null,
            'refund_group_no' => null,
            'transfer_status' => 'PENDING',
            'device_status_summary' => 'PENDING',
            'order_no' => null,
        ];
    }
}
