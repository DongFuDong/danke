<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Policies;

use DateInterval;
use DateTimeImmutable;

class CleaningBufferPolicy
{
    public function defaultBufferMinutes(): int
    {
        return 30;
    }

    /**
     * @param array<string, mixed> $storeConfig
     */
    public function resolveBufferMinutes(array $storeConfig = []): int
    {
        $configured = (int) ($storeConfig['default_cleaning_buffer_minutes'] ?? $this->defaultBufferMinutes());

        return $configured > 0 ? $configured : $this->defaultBufferMinutes();
    }

    /**
     * @param array<string, mixed> $storeConfig
     */
    public function buildCleaningWindow(
        DateTimeImmutable $occupiedEndAt,
        array $storeConfig = [],
    ): array {
        $bufferMinutes = $this->resolveBufferMinutes($storeConfig);

        return [
            'buffer_minutes' => $bufferMinutes,
            'buffer_start_at' => $occupiedEndAt->format(DATE_ATOM),
            'buffer_end_at' => $occupiedEndAt
                ->add(new DateInterval(sprintf('PT%dM', $bufferMinutes)))
                ->format(DATE_ATOM),
        ];
    }
}
