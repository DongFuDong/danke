<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;

class BillingTimelineBuilder
{
    public function __construct(
        private readonly CrossDayTimeSliceExpander $timeSliceExpander,
        private readonly TimeSegmentPriceResolver $segmentPriceResolver,
    ) {
    }

    /**
     * @param list<PriceSegment> $segments
     * @return list<array{segment: PriceSegment, start_at: \DateTimeImmutable, end_at: \DateTimeImmutable, duration_seconds: int}>
     */
    public function build(BillingContext $context, PriceRule $rule, array $segments): array
    {
        $ruleSegments = array_values(array_filter(
            $segments,
            static fn (PriceSegment $segment): bool => $segment->priceRuleId === $rule->id
        ));

        return $this->timeSliceExpander->expand(
            $context->startAt,
            $context->endAt,
            $ruleSegments,
            $this->segmentPriceResolver
        );
    }
}
