<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\RefundQueryDto;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Repository\RefundOrderRepositoryInterface;

final class InMemoryRefundOrderRepository implements RefundOrderRepositoryInterface
{
    /**
     * @var array<string, RefundOrder>
     */
    private array $orders = [];

    public function __construct(RefundOrder ...$orders)
    {
        foreach ($orders as $order) {
            $this->save($order);
        }
    }

    public function findByRefundNo(string $refundNo): ?RefundOrder
    {
        return $this->orders[$refundNo] ?? null;
    }

    public function query(RefundQueryDto $dto): array
    {
        return array_values(array_filter($this->orders, static function (RefundOrder $order) use ($dto): bool {
            if ($dto->refundNo !== null && $order->refundNo !== $dto->refundNo) {
                return false;
            }

            if ($dto->businessOrderNo !== null && $order->businessOrderNo !== $dto->businessOrderNo) {
                return false;
            }

            if ($dto->businessType !== null && $order->businessType !== $dto->businessType) {
                return false;
            }

            if ($dto->status !== null && $order->status->value !== $dto->status) {
                return false;
            }

            if ($dto->channelType !== null && $order->channelType->value !== $dto->channelType) {
                return false;
            }

            return true;
        }));
    }

    public function save(RefundOrder $order): RefundOrder
    {
        $this->orders[$order->refundNo] = $order;

        return $order;
    }
}
