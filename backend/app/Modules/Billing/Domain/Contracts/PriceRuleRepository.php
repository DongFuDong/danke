<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;

interface PriceRuleRepository
{
    /**
     * @return list<PriceRule>
     */
    public function findApplicableRules(BillingContext $context): array;

    /**
     * @param list<int> $ruleIds
     * @return list<PriceSegment>
     */
    public function findSegmentsForRules(array $ruleIds): array;
}
