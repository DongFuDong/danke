<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class BookingRescheduleService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function previewReschedule(string $reservationNo, array $payload = []): array
    {
        return [
            'service' => self::class,
            'action' => 'preview_reschedule',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'payload' => $payload,
            'message' => 'Booking reschedule preview skeleton is ready.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function confirmReschedule(string $reservationNo, array $payload = []): array
    {
        return [
            'service' => self::class,
            'action' => 'confirm_reschedule',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'payload' => $payload,
            'message' => 'Booking reschedule skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'service' => self::class,
            'responsibility' => 'Reservation-state reschedule preview and commit only.',
        ];
    }
}
