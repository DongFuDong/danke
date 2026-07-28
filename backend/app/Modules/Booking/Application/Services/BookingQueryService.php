<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class BookingQueryService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listReservations(array $filters = []): array
    {
        return [
            'module' => 'Booking',
            'action' => 'list_reservations',
            'status' => 'placeholder',
            'filters' => $filters,
            'items' => [],
            'message' => 'Booking list query skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getReservationDetail(string $reservationNo): array
    {
        return [
            'module' => 'Booking',
            'action' => 'reservation_detail',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'message' => 'Booking detail query skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'service' => self::class,
            'responsibility' => 'Reservation detail, list and read-model aggregation only.',
        ];
    }
}
