<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateInterval;
use DateTimeImmutable;

class TimeSegmentPriceResolver
{
    /**
     * @param list<PriceSegment> $segments
     * @return array{segment: PriceSegment, start: DateTimeImmutable, end: DateTimeImmutable}|null
     */
    public function findActiveSegment(DateTimeImmutable $moment, array $segments): ?array
    {
        usort($segments, fn (PriceSegment $left, PriceSegment $right): int => $left->sortOrder <=> $right->sortOrder);

        foreach ($segments as $segment) {
            if (! $segment->enabled) {
                continue;
            }

            foreach ([$moment->sub(new DateInterval('P1D')), $moment] as $anchorDay) {
                if (! $this->matchesWeekday($segment, $anchorDay)) {
                    continue;
                }

                [$windowStart, $windowEnd] = $this->buildWindowOccurrence(
                    $anchorDay,
                    $segment->startTime,
                    $segment->endTime,
                    $segment->startTime > $segment->endTime
                );

                if ($segment->startTime === $segment->endTime) {
                    $windowEnd = $windowStart->add(new DateInterval('P1D'));
                }

                if ($moment >= $windowStart && $moment < $windowEnd) {
                    return [
                        'segment' => $segment,
                        'start' => $windowStart,
                        'end' => $windowEnd,
                    ];
                }
            }
        }

        return null;
    }

    private function matchesWeekday(PriceSegment $segment, DateTimeImmutable $anchorDay): bool
    {
        if ($segment->weekday === null) {
            return true;
        }

        return (int) $anchorDay->format('N') === $segment->weekday;
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    public function buildWindowOccurrence(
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
