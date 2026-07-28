<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Support;

class AmountRoundingStrategy
{
    public function centsFromDecimal(string|float|int $amount): int
    {
        return (int) round(((float) $amount) * 100, 0, PHP_ROUND_HALF_UP);
    }

    public function decimalFromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public function roundCentValue(float $centValue): int
    {
        return (int) round($centValue, 0, PHP_ROUND_HALF_UP);
    }
}
