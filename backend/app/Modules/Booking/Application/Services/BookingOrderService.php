<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Jobs\RetryBookingTransferJob;
use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Booking\Domain\Events\BookingTransferFailed;
use App\Modules\Booking\Domain\Events\BookingTransferred;
use App\Modules\Order\Domain\Events\OrderStarted;

class BookingOrderService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function transferToOrder(string $reservationNo, array $payload = []): array
    {
        $shouldFail = (bool) ($payload['should_fail'] ?? false);

        return [
            'service' => self::class,
            'action' => 'transfer_to_order',
            'status' => $shouldFail ? 'failed' : 'succeeded',
            'reservation_no' => $reservationNo,
            'payload' => $payload,
            'delegates_to' => 'OrderCenter',
            'transfer_status' => $shouldFail ? 'FAILED' : 'SUCCEEDED',
            'translated_event' => $shouldFail ? BookingTransferFailed::class : BookingTransferred::class,
            'retry_job' => $shouldFail ? RetryBookingTransferJob::class : null,
            'idempotency_scope' => BookingIdempotencyKey::BOOKING_TRANSFER,
            'message' => 'BookingOrderService only coordinates reservation-to-order transfer and does not create payment or device side effects directly.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function transferInstantReservation(string $reservationNo, array $payload = []): array
    {
        return array_merge(
            $this->transferToOrder($reservationNo, $payload),
            [
                'transfer_type' => 'instant',
                'idempotency_scope' => BookingIdempotencyKey::BOOKING_START_NOW,
                'booking_event_chain' => [
                    'booking_side_event' => BookingTransferred::class,
                    'order_side_event' => OrderStarted::class,
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function transferStartDueReservation(string $reservationNo, array $payload = []): array
    {
        return array_merge(
            $this->transferToOrder($reservationNo, $payload),
            [
                'transfer_type' => 'due',
                'booking_event_chain' => [
                    'booking_side_event' => BookingStartDue::class,
                    'transfer_result_event' => ((bool) ($payload['should_fail'] ?? false))
                        ? BookingTransferFailed::class
                        : BookingTransferred::class,
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function transferEarlyArrivalReservation(string $reservationNo, array $payload = []): array
    {
        return array_merge(
            $this->transferToOrder($reservationNo, $payload),
            [
                'transfer_type' => 'early_arrival',
                'idempotency_scope' => BookingIdempotencyKey::BOOKING_TRANSFER,
            ]
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function transferDueReservation(string $reservationNo, array $payload = []): array
    {
        return $this->transferStartDueReservation($reservationNo, $payload);
    }
}
