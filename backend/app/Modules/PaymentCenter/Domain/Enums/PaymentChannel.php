<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentChannel: string
{
    case HUIFU = 'huifu';
    case WECHAT = 'wechat';
    case FUYOU = 'fuyou';
    case BALANCE = 'balance';
    case CASH = 'cash';
    case DOUYIN_VOUCHER = 'douyin_voucher';
    case MEITUAN_VOUCHER = 'meituan_voucher';
    case BENEFIT_COUPON = 'benefit_coupon';

    public function isMoneyChannel(): bool
    {
        return match ($this) {
            self::HUIFU, self::WECHAT, self::FUYOU, self::BALANCE, self::CASH => true,
            default => false,
        };
    }

    public function isVoucherChannel(): bool
    {
        return ! $this->isMoneyChannel();
    }
}
