<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class MemberCardRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'member_card_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'member_card_inventory_reversal',
            'refund_scope' => 'member_card_order',
        ];
    }
}
