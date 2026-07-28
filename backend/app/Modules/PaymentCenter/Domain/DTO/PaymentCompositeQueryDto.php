<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use InvalidArgumentException;

final readonly class PaymentCompositeQueryDto
{
    public function __construct(
        public ?string $paymentOrderNo = null,
        public ?string $businessNo = null,
        public ?PaymentScene $scene = null,
        public ?string $paymentGroupNo = null,
    ) {
        if (
            $this->paymentOrderNo === null
            && $this->businessNo === null
            && $this->scene === null
            && $this->paymentGroupNo === null
        ) {
            throw new InvalidArgumentException('At least one payment lookup field is required.');
        }
    }

    public function usesLegacyPaymentGroupNo(): bool
    {
        return $this->paymentGroupNo !== null
            && $this->paymentOrderNo === null
            && $this->businessNo === null;
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'payment_order_no' => $this->paymentOrderNo,
            'business_no' => $this->businessNo,
            'scene' => $this->scene?->value,
            'payment_group_no' => $this->paymentGroupNo,
        ];
    }
}
