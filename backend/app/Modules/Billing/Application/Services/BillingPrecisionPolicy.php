<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Support\AmountRoundingStrategy;
use App\Modules\Billing\Application\Support\MinimumBillingUnit;

class BillingPrecisionPolicy
{
    public function __construct(
        private readonly ?MinimumBillingUnit $minimumBillingUnit = null,
        private readonly ?AmountRoundingStrategy $amountRoundingStrategy = null,
    ) {
    }

    public function applyMinimumBillingUnit(int $seconds, int $unitSeconds): int
    {
        return $this->minimumBillingUnit()->apply($seconds, $unitSeconds);
    }

    public function displayMinutes(int $seconds): int
    {
        if ($seconds <= 0) {
            return 0;
        }

        return (int) ceil($seconds / 60);
    }

    public function normalizeMoney(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    public function centsFromDecimal(string|float|int $amount): int
    {
        return $this->amountRoundingStrategy()->centsFromDecimal($amount);
    }

    public function decimalFromCents(int $cents): string
    {
        return $this->amountRoundingStrategy()->decimalFromCents($cents);
    }

    /**
     * @param list<string|float|int> $amounts
     */
    public function sumMoney(array $amounts): string
    {
        $cents = 0;

        foreach ($amounts as $amount) {
            $cents += $this->centsFromDecimal($amount);
        }

        return $this->decimalFromCents($cents);
    }

    public function roundCentValue(float $centValue): int
    {
        return $this->amountRoundingStrategy()->roundCentValue($centValue);
    }

    private function minimumBillingUnit(): MinimumBillingUnit
    {
        return $this->minimumBillingUnit ?? new MinimumBillingUnit();
    }

    private function amountRoundingStrategy(): AmountRoundingStrategy
    {
        return $this->amountRoundingStrategy ?? new AmountRoundingStrategy();
    }
}
