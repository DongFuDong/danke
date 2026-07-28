<?php

declare(strict_types=1);

namespace App\Modules\Discount\Domain\DTO;

final readonly class DiscountReservationDTO
{
    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $reservationNo,
        public string $businessNo,
        public string $status = 'reserved',
        public array $assets = [],
        public array $context = [],
    ) {
    }
}
