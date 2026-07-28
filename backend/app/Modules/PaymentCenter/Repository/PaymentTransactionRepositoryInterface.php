<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Repository;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentTransaction;

interface PaymentTransactionRepositoryInterface
{
    public function findByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentTransaction;

    public function save(PaymentTransaction $transaction): PaymentTransaction;
}
