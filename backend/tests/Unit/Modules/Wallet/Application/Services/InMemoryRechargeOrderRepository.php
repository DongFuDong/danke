<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\RechargeOrderRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\RechargeOrderDto;

class InMemoryRechargeOrderRepository implements RechargeOrderRepositoryInterface
{
    /**
     * @var array<string, RechargeOrderDto>
     */
    private array $orders = [];

    private int $nextId = 1;

    public function create(RechargeOrderDto $order): RechargeOrderDto
    {
        $persisted = new RechargeOrderDto(
            id: $this->nextId++,
            rechargeOrderNo: $order->rechargeOrderNo,
            userId: $order->userId,
            franchiseeId: $order->franchiseeId,
            storeId: $order->storeId,
            payAmount: $order->payAmount,
            giftAmount: $order->giftAmount,
            creditedTotalAmount: $order->creditedTotalAmount,
            payableAmount: $order->payableAmount,
            status: $order->status,
            rechargePlanId: $order->rechargePlanId,
            paymentOrderNo: $order->paymentOrderNo,
            paymentTransactionNo: $order->paymentTransactionNo,
            outTradeNo: $order->outTradeNo,
            paidAt: $order->paidAt,
            walletTransactionId: $order->walletTransactionId,
            firstRechargeApplied: $order->firstRechargeApplied,
            legacyOrderRechargeId: $order->legacyOrderRechargeId,
        );

        $this->orders[$persisted->rechargeOrderNo] = $persisted;

        return $persisted;
    }

    public function findByRechargeOrderNo(string $rechargeOrderNo): ?RechargeOrderDto
    {
        return $this->orders[$rechargeOrderNo] ?? null;
    }

    public function update(RechargeOrderDto $order): RechargeOrderDto
    {
        $this->orders[$order->rechargeOrderNo] = $order;

        return $order;
    }
}
