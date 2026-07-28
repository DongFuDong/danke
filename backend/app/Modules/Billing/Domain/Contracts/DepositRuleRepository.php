<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;

interface DepositRuleRepository
{
    /**
     * @return list<DepositRule>
     */
    public function findApplicableRules(BillingContext $context): array;
}
