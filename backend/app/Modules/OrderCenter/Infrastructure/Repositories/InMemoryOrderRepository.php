<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;

class InMemoryOrderRepository implements OrderRepository
{
    /**
     * @var array<string, OrderAggregate>
     */
    private array $orders = [];

    private int $nextId = 1;

    public function findByOrderNo(string $orderNo): ?OrderAggregate
    {
        return $this->orders[$orderNo] ?? null;
    }

    public function findByBookingLockNo(string $bookingLockNo): ?OrderAggregate
    {
        foreach ($this->orders as $order) {
            if ($order->bookingLockNo === $bookingLockNo) {
                return $order;
            }
        }

        return null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?OrderAggregate
    {
        foreach ($this->orders as $order) {
            if ($order->idempotencyKey === $idempotencyKey) {
                return $order;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<OrderAggregate>
     */
    public function search(array $filters = []): array
    {
        $items = array_values($this->orders);

        if (isset($filters['store_id'])) {
            $storeId = (int) $filters['store_id'];
            $items = array_values(array_filter(
                $items,
                static fn (OrderAggregate $order): bool => $order->storeId === $storeId
            ));
        }

        if (isset($filters['member_id'])) {
            $memberId = (int) $filters['member_id'];
            $items = array_values(array_filter(
                $items,
                static fn (OrderAggregate $order): bool => $order->memberId === $memberId
            ));
        }

        if (isset($filters['booking_lock_no'])) {
            $bookingLockNo = (string) $filters['booking_lock_no'];
            $items = array_values(array_filter(
                $items,
                static fn (OrderAggregate $order): bool => $order->bookingLockNo === $bookingLockNo
            ));
        }

        return $items;
    }

    public function save(OrderAggregate $order): OrderAggregate
    {
        $stored = new OrderAggregate(
            id: $order->id ?? $this->nextId++,
            orderNo: $order->orderNo,
            orderType: $order->orderType,
            status: $order->status,
            memberId: $order->memberId,
            merchantId: $order->merchantId,
            storeId: $order->storeId,
            roomId: $order->roomId,
            amountSnapshot: $order->amountSnapshot,
            items: $order->items,
            renewals: $order->renewals,
            createdAt: $order->createdAt,
            paidAt: $order->paidAt,
            completedAt: $order->completedAt,
            legacySourceTable: $order->legacySourceTable,
            legacySourceId: $order->legacySourceId,
            meta: $order->meta,
            bookingLockNo: $order->bookingLockNo,
            reservationNo: $order->reservationNo,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            idempotencyKey: $order->idempotencyKey,
        );

        $this->orders[$stored->orderNo] = $stored;

        return $stored;
    }
}
