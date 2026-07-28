<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class BookingRenewService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function previewRenewal(string $reservationNo, array $payload = []): array
    {
        return [
            'service' => self::class,
            'action' => 'preview_renewal',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'payload' => $payload,
            'message' => 'Booking renewal preview skeleton is ready.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createRenewal(string $reservationNo, array $payload = []): array
    {
        return [
            'service' => self::class,
            'action' => 'create_renewal',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'payload' => $payload,
            'message' => 'Booking renewal skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'service' => self::class,
            'responsibility' => 'Reservation-state renewal preview and create orchestration only.',
        ];
    }
}
