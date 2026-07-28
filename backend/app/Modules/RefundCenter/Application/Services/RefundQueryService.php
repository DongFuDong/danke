<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\RefundQueryDto;
use App\Modules\RefundCenter\Repository\RefundOrderRepositoryInterface;

class RefundQueryService
{
    public function __construct(
        private readonly ?RefundOrderRepositoryInterface $refundOrderRepository = null,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function query(RefundQueryDto $dto): array
    {
        if ($this->refundOrderRepository === null) {
            return [[
                'service' => self::class,
                'status' => 'placeholder',
                'refund_no' => $dto->refundNo,
                'business_order_no' => $dto->businessOrderNo,
                'business_type' => $dto->businessType,
            ]];
        }

        return array_map(
            static fn ($order): array => [
                'refund_no' => $order->refundNo,
                'business_order_no' => $order->businessOrderNo,
                'business_type' => $order->businessType,
                'status' => $order->status->value,
                'requested_amount' => $order->requestedAmount,
                'approved_amount' => $order->approvedAmount,
                'succeeded_amount' => $order->succeededAmount,
            ],
            $this->refundOrderRepository->query($dto),
        );
    }
}
