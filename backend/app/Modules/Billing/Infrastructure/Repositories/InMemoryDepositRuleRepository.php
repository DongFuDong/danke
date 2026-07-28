<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repositories;

use App\Modules\Billing\Domain\Contracts\DepositRuleRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;

class InMemoryDepositRuleRepository implements DepositRuleRepository
{
    /**
     * @param list<DepositRule> $rules
     */
    public function __construct(
        private readonly array $rules = [],
    ) {
    }

    public function findApplicableRules(BillingContext $context): array
    {
        return $this->rules;
    }
}
