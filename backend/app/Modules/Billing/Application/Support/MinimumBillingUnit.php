<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Support;

class MinimumBillingUnit
{
    public function apply(int $seconds, int $unitSeconds = 1): int
    {
        if ($seconds <= 0) {
            return 0;
        }

        $unitSeconds = max(1, $unitSeconds);

        return (int) (ceil($seconds / $unitSeconds) * $unitSeconds);
    }
}
