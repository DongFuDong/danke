<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Contracts;

use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;

interface OrderRepository
{
    public function findByOrderNo(string $orderNo): ?OrderAggregate;

    public function findByBookingLockNo(string $bookingLockNo): ?OrderAggregate;

    public function findByIdempotencyKey(string $idempotencyKey): ?OrderAggregate;

    /**
     * @param array<string, mixed> $filters
     * @return list<OrderAggregate>
     */
    public function search(array $filters = []): array;

    public function save(OrderAggregate $order): OrderAggregate;
}
