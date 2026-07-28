<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Strategies;

use App\Modules\Billing\Application\Services\BillingEngine;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;

interface BillingStrategyInterface
{
    public function scenario(): string;

    public function calculate(BillingContext $context, PriceRuleAggregate $aggregate, BillingEngine $engine): BillingResult;
}
