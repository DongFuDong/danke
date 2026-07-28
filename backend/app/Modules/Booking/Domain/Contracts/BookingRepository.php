<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Contracts;

use App\Modules\Booking\Domain\Entities\Booking;

interface BookingRepository
{
    public function findByReservationNo(string $reservationNo): ?Booking;

    /**
     * @param array<string, mixed> $filters
     * @return list<Booking>
     */
    public function search(array $filters = []): array;

    public function save(Booking $booking): Booking;
}
