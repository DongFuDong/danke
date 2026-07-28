<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitOrderRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitOrderDto;

class InMemoryBenefitOrderRepository implements BenefitOrderRepositoryInterface
{
    /**
     * @var array<string, BenefitOrderDto>
     */
    private array $orders = [];

    private int $nextId = 1;

    public function findByBenefitOrderNo(string $benefitOrderNo): ?BenefitOrderDto
    {
        return $this->orders[$benefitOrderNo] ?? null;
    }

    public function create(BenefitOrderDto $order): BenefitOrderDto
    {
        $persisted = new BenefitOrderDto(
            id: $this->nextId++,
            benefitOrderNo: $order->benefitOrderNo,
            userId: $order->userId,
            benefitType: $order->benefitType,
            status: $order->status,
            templateId: $order->templateId,
            sourceType: $order->sourceType,
            sourceId: $order->sourceId,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            grantStatus: $order->grantStatus,
            paymentOrderNo: $order->paymentOrderNo,
            paymentTransactionNo: $order->paymentTransactionNo,
            outTradeNo: $order->outTradeNo,
            thirdChannelType: $order->thirdChannelType,
            thirdVoucherCode: $order->thirdVoucherCode,
            thirdVerifyId: $order->thirdVerifyId,
            grantedBenefitId: $order->grantedBenefitId,
            franchiseeId: $order->franchiseeId,
            storeId: $order->storeId,
            operatorType: $order->operatorType,
            operatorId: $order->operatorId,
            idempotencyKey: $order->idempotencyKey,
            paidAt: $order->paidAt,
            metadata: $order->metadata,
        );

        $this->orders[$persisted->benefitOrderNo] = $persisted;

        return $persisted;
    }

    /**
     * @return array<string, BenefitOrderDto>
     */
    public function all(): array
    {
        return $this->orders;
    }
}
