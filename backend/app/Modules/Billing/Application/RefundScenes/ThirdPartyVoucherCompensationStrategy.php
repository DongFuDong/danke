<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class ThirdPartyVoucherCompensationStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'third_party_voucher_compensation';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'voucher_compensation',
            'refund_scope' => 'third_party_voucher_compensation',
        ];
    }
}
