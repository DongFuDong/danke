<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class BookingApplicationService
{
    public function __construct(
        private readonly BookingCenter $bookingCenter,
    ) {
    }

    public function overview(): array
    {
        return $this->bookingCenter->overview();
    }
}
