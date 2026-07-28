<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Contracts;

use DateTimeImmutable;

interface BusinessHourChecker
{
    /**
     * Placeholder contract for later StoreBusinessHourService integration.
     *
     * @param array<string, mixed> $context
     */
    public function isBookable(
        int $storeId,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        array $context = [],
    ): bool;
}
