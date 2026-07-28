<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;

interface PackagePriceRepository
{
    /**
     * @return list<PackagePrice>
     */
    public function findActivePlans(BillingContext $context): array;
}
