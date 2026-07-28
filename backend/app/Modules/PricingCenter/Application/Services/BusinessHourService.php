<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\BusinessHourWindow;
use DateInterval;
use DateTimeImmutable;

class BusinessHourService
{
    /**
     * @param list<BusinessHourWindow> $windows
     */
    public function isWithinBusinessHours(
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        array $windows,
        string $businessType = 'general',
    ): bool {
        if ($windows === []) {
            return true;
        }

        foreach ($windows as $window) {
            if (! $window->enabled) {
                continue;
            }

            if ($window->businessType !== 'general' && $window->businessType !== $businessType) {
                continue;
            }

            foreach ([$startAt->sub(new DateInterval('P1D')), $startAt] as $anchorDay) {
                [$windowStart, $windowEnd] = $this->buildWindowOccurrence(
                    $anchorDay,
                    $window->startTime,
                    $window->endTime,
                    $window->crossDay
                );

                if ($window->weekday !== null && (int) $windowStart->format('w') !== $window->weekday) {
                    continue;
                }

                if ($startAt >= $windowStart && $endAt <= $windowEnd) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function buildWindowOccurrence(
        DateTimeImmutable $anchorDay,
        string $startTime,
        string $endTime,
        bool $crossDay,
    ): array {
        $day = $anchorDay->format('Y-m-d');
        $windowStart = new DateTimeImmutable(sprintf('%s %s', $day, $startTime));
        $windowEnd = new DateTimeImmutable(sprintf('%s %s', $day, $endTime));

        if ($startTime === $endTime) {
            $windowEnd = $windowStart->add(new DateInterval('P1D'));
        } elseif ($crossDay || $startTime > $endTime) {
            $windowEnd = $windowEnd->add(new DateInterval('P1D'));
        }

        return [$windowStart, $windowEnd];
    }
}
