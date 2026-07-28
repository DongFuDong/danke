<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repositories;

use App\Modules\Billing\Domain\Contracts\PriceRuleRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;

class InMemoryPriceRuleRepository implements PriceRuleRepository
{
    /**
     * @param list<PriceRule> $rules
     * @param list<PriceSegment> $segments
     */
    public function __construct(
        private readonly array $rules = [],
        private readonly array $segments = [],
    ) {
    }

    public function findApplicableRules(BillingContext $context): array
    {
        return $this->rules;
    }

    public function findSegmentsForRules(array $ruleIds): array
    {
        if ($ruleIds === []) {
            return [];
        }

        return array_values(array_filter(
            $this->segments,
            static fn (PriceSegment $segment): bool => $segment->priceRuleId !== null
                && in_array($segment->priceRuleId, $ruleIds, true)
        ));
    }
}
