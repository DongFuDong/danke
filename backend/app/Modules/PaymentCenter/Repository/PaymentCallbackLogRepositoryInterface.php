<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Repository;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentCallbackLog;

interface PaymentCallbackLogRepositoryInterface
{
    public function findLatestByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentCallbackLog;

    public function save(PaymentCallbackLog $log): PaymentCallbackLog;
}
