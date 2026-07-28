<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Strategies;

use App\Modules\Billing\Application\Services\BillingEngine;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;

class BookingPreviewBillingStrategy implements BillingStrategyInterface
{
    public const SCENARIO = 'booking_preview';

    public function scenario(): string
    {
        return self::SCENARIO;
    }

    public function calculate(BillingContext $context, PriceRuleAggregate $aggregate, BillingEngine $engine): BillingResult
    {
        return $engine->quote($context, $aggregate);
    }
}
