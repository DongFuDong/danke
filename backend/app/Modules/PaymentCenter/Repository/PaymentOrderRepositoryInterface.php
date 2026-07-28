<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Repository;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentOrder;

interface PaymentOrderRepositoryInterface
{
    public function findByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentOrder;

    public function save(PaymentOrder $order): PaymentOrder;
}
