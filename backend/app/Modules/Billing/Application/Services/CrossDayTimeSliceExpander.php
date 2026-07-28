<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;
use RuntimeException;

class CrossDayTimeSliceExpander
{
    /**
     * @param list<PriceSegment> $segments
     * @return list<array{segment: PriceSegment, start_at: DateTimeImmutable, end_at: DateTimeImmutable, duration_seconds: int}>
     */
    public function expand(
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        array $segments,
        TimeSegmentPriceResolver $segmentPriceResolver,
    ): array {
        $timeline = [];
        $cursor = $startAt;

        while ($cursor < $endAt) {
            $activeSegment = $segmentPriceResolver->findActiveSegment($cursor, $segments);
            if ($activeSegment === null) {
                throw new RuntimeException('Missing active segment for requested billing window.');
            }

            $sliceEnd = $activeSegment['end'] < $endAt ? $activeSegment['end'] : $endAt;
            $sliceSeconds = max(0, $sliceEnd->getTimestamp() - $cursor->getTimestamp());

            if ($sliceSeconds === 0) {
                throw new RuntimeException('Billing timeline slice cannot be zero-length.');
            }

            $timeline[] = [
                'segment' => $activeSegment['segment'],
                'start_at' => $cursor,
                'end_at' => $sliceEnd,
                'duration_seconds' => $sliceSeconds,
            ];

            $cursor = $sliceEnd;
        }

        return $timeline;
    }
}
