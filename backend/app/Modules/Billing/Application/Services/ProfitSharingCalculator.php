<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\AgentProfitSharingStrategyInterface;
use App\Modules\Billing\Domain\Contracts\PlatformCommissionStrategyInterface;
use App\Modules\Billing\Domain\Contracts\StoreRevenueStrategyInterface;

class ProfitSharingCalculator
{
    public function __construct(
        private readonly PlatformCommissionStrategyInterface $platformCommissionStrategy,
        private readonly AgentProfitSharingStrategyInterface $agentProfitSharingStrategy,
        private readonly StoreRevenueStrategyInterface $storeRevenueStrategy,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $ruleVersion
     * @return array<string, mixed>
     */
    public function calculate(array $context, array $ruleVersion): array
    {
        return [
            'platform' => $this->platformCommissionStrategy->allocate($context, $ruleVersion),
            'agent' => $this->agentProfitSharingStrategy->allocate($context, $ruleVersion),
            'store' => $this->storeRevenueStrategy->allocate($context, $ruleVersion),
        ];
    }
}
