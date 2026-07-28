<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repositories;

use App\Modules\Billing\Domain\Contracts\PackagePriceRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;

class InMemoryPackagePriceRepository implements PackagePriceRepository
{
    /**
     * @param list<PackagePrice> $plans
     */
    public function __construct(
        private readonly array $plans = [],
    ) {
    }

    public function findActivePlans(BillingContext $context): array
    {
        return $this->plans;
    }
}
