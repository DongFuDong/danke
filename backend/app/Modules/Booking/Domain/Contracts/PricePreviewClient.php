<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Contracts;

interface PricePreviewClient
{
    /**
     * Placeholder contract for later PricingCenter integration.
     *
     * @param list<array<string, mixed>> $slots
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function previewSlots(
        int $storeId,
        int $roomId,
        array $slots,
        array $context = [],
    ): array;
}
