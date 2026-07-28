<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

use App\Modules\Billing\Domain\Contracts\RefundSceneStrategyInterface;

abstract class AbstractRefundSceneStrategy implements RefundSceneStrategyInterface
{
    public function describe(array $context = []): array
    {
        return [
            'scene' => $this->sceneCode(),
            'deduction_rule' => $this->deductionRule($context),
            'allocation_rule' => $this->allocationRule($context),
            'notes' => $this->notes($context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    abstract protected function deductionRule(array $context = []): array;

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    protected function allocationRule(array $context = []): array
    {
        return [
            'cash_first' => false,
            'principal_balance_first' => true,
            'gift_balance_after_principal' => true,
            'coupon_reversal_outside_cash' => true,
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return list<string>
     */
    protected function notes(array $context = []): array
    {
        return [
            'Refund scene skeleton is ready for later rule hardening.',
        ];
    }
}
