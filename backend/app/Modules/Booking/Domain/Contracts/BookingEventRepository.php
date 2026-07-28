<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Contracts;

use App\Modules\Booking\Domain\Entities\BookingEvent;

interface BookingEventRepository
{
    public function append(BookingEvent $event): BookingEvent;

    /**
     * @return list<BookingEvent>
     */
    public function listByReservationNo(string $reservationNo): array;
}
