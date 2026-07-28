<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Enums;

enum WalletTransactionType: string
{
    case RECHARGE = 'recharge';
    case CONSUME = 'consume';
    case REFUND = 'refund';
    case MERCHANT_GIFT = 'merchant_gift';
    case MERCHANT_DEBIT = 'merchant_debit';

    public function direction(): WalletTransactionDirection
    {
        return match ($this) {
            self::RECHARGE, self::REFUND, self::MERCHANT_GIFT => WalletTransactionDirection::CREDIT,
            self::CONSUME, self::MERCHANT_DEBIT => WalletTransactionDirection::DEBIT,
        };
    }
}
