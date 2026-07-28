<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentOrder;
use App\Modules\PaymentCenter\Repository\PaymentOrderRepositoryInterface;

final class InMemoryPaymentOrderRepository implements PaymentOrderRepositoryInterface
{
    /**
     * @var array<string, PaymentOrder>
     */
    private array $orders = [];

    public function __construct(PaymentOrder ...$orders)
    {
        foreach ($orders as $order) {
            $this->save($order);
        }
    }

    public function findByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentOrder
    {
        foreach ($this->orders as $order) {
            if ($dto->paymentOrderNo !== null && $order->paymentOrderNo !== $dto->paymentOrderNo) {
                continue;
            }

            if ($dto->businessNo !== null && $order->businessNo !== $dto->businessNo) {
                continue;
            }

            if ($dto->scene !== null && $order->scene !== $dto->scene) {
                continue;
            }

            if ($dto->paymentGroupNo !== null && $order->paymentGroupNo !== $dto->paymentGroupNo) {
                continue;
            }

            return $order;
        }

        return null;
    }

    public function save(PaymentOrder $order): PaymentOrder
    {
        $this->orders[$order->paymentOrderNo] = $order;

        return $order;
    }
}
