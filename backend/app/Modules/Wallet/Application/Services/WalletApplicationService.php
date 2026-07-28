<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

class WalletApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Wallet',
            'status' => 'placeholder',
            'message' => 'Wallet module skeleton is ready.',
            'balance_mutation_rule' => 'Wallet balances must change through WalletTransactionService only.',
        ];
    }
}
