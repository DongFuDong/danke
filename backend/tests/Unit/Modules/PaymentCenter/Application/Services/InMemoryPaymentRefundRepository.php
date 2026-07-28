<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Repository\PaymentRefundRepositoryInterface;

final class InMemoryPaymentRefundRepository implements PaymentRefundRepositoryInterface
{
    /**
     * @var array<string, PaymentRefund>
     */
    private array $refunds = [];

    public function __construct(PaymentRefund ...$refunds)
    {
        foreach ($refunds as $refund) {
            $this->save($refund);
        }
    }

    public function findByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentRefund
    {
        foreach ($this->refunds as $refund) {
            if ($dto->paymentOrderNo !== null && $refund->paymentOrderNo !== $dto->paymentOrderNo) {
                continue;
            }

            if ($dto->businessNo !== null && $refund->businessNo !== $dto->businessNo) {
                continue;
            }

            if ($dto->scene !== null && $refund->scene !== $dto->scene) {
                continue;
            }

            if ($dto->paymentGroupNo !== null && $refund->paymentRefundNo !== $dto->paymentGroupNo) {
                continue;
            }

            return $refund;
        }

        return null;
    }

    public function save(PaymentRefund $refund): PaymentRefund
    {
        $this->refunds[$refund->paymentRefundNo] = $refund;

        return $refund;
    }
}
