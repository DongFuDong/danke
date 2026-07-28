<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Objects;

use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;

final readonly class PriceRuleAggregate
{
    /**
     * @param list<PriceRule> $rules
     * @param list<PriceSegment> $segments
     * @param list<PackagePrice> $packagePrices
     * @param list<DepositRule> $depositRules
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public array $rules = [],
        public array $segments = [],
        public array $packagePrices = [],
        public array $depositRules = [],
        public array $metadata = [],
    ) {
    }
}
