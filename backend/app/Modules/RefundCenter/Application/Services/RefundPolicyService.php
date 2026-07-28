<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\RefundApplicationDto;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;

class RefundPolicyService
{
    /**
     * @return array<string, mixed>
     */
    public function evaluate(RefundApplicationDto $dto): array
    {
        return [
            'service' => self::class,
            'status' => 'placeholder',
            'refund_no' => $dto->refundNo,
            'business_order_no' => $dto->businessOrderNo,
            'channel_type' => $dto->channelType->value,
            'requires_review' => $dto->channelType !== RefundChannelType::BALANCE,
            'allows_manual' => true,
            'message' => 'RefundPolicyService skeleton is ready for later rule filling.',
        ];
    }
}
