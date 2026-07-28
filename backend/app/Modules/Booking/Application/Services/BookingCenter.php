<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class BookingCenter
{
    public function __construct(
        private readonly BookingQueryService $bookingQueryService,
        private readonly TimeSlotService $timeSlotService,
        private readonly BookingOrderService $bookingOrderService,
        private readonly BookingPaymentService $bookingPaymentService,
        private readonly BookingRenewService $bookingRenewService,
        private readonly BookingRescheduleService $bookingRescheduleService,
        private readonly BookingShareService $bookingShareService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createReservation(array $payload): array
    {
        return [
            'module' => 'Booking',
            'action' => 'create_reservation',
            'status' => 'placeholder',
            'time_slot_hold' => $this->timeSlotService->holdSlots($payload),
            'payment' => $this->bookingPaymentService->createPaymentIntent($payload),
            'message' => 'BookingCenter skeleton orchestrates reservation creation without directly calling payment channels or device commands.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function cancelReservation(string $reservationNo, array $payload = []): array
    {
        return [
            'module' => 'Booking',
            'action' => 'cancel_reservation',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'release_result' => $this->timeSlotService->releaseSlots([
                'reservation_no' => $reservationNo,
                ...$payload,
            ]),
            'refund' => $this->bookingPaymentService->requestCancelRefund($reservationNo, $payload),
            'message' => 'BookingCenter cancellation skeleton only coordinates slot release and refund request delegation.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function startReservation(string $reservationNo, array $payload = []): array
    {
        return [
            'module' => 'Booking',
            'action' => 'start_reservation',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'order_transfer' => $this->bookingOrderService->transferInstantReservation($reservationNo, $payload),
            'message' => 'BookingCenter start skeleton delegates transfer-to-order to BookingOrderService and does not directly drive room state or devices.',
        ];
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function queryAvailableSlots(array $criteria): array
    {
        return [
            'module' => 'Booking',
            'action' => 'query_available_slots',
            'status' => 'placeholder',
            'detail' => $this->timeSlotService->queryAvailableSlots($criteria),
            'message' => 'BookingCenter exposes slot queries while TimeSlotService remains the only slot-truth service.',
        ];
    }

    public function overview(): array
    {
        return [
            'module' => 'Booking',
            'status' => 'placeholder',
            'query_service' => $this->bookingQueryService->overview(),
            'renew_service' => $this->bookingRenewService->overview(),
            'reschedule_service' => $this->bookingRescheduleService->overview(),
            'share_service' => $this->bookingShareService->overview(),
            'message' => 'BookingCenter skeleton is ready.',
        ];
    }
}
