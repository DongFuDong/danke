<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class AfterSalePartialRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'after_sale_partial_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'after_sale_adjustment',
            'refund_scope' => 'partial_after_payment',
        ];
    }
}
