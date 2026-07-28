<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\AgentProfitSharingStrategyInterface;

class DefaultAgentProfitSharingStrategy implements AgentProfitSharingStrategyInterface
{
    public function allocate(array $context, array $ruleVersion): array
    {
        $base = (float) ($context['settlement_base_amount'] ?? 0);
        $rate = (float) ($ruleVersion['agent_rate'] ?? 0);

        return [
            'rate' => number_format($rate, 4, '.', ''),
            'amount' => number_format($base * $rate, 2, '.', ''),
        ];
    }
}
