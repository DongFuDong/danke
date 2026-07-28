<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

interface AgentProfitSharingStrategyInterface
{
    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $ruleVersion
     * @return array<string, mixed>
     */
    public function allocate(array $context, array $ruleVersion): array;
}
