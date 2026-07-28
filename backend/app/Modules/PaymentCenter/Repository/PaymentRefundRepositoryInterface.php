<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Repository;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;

interface PaymentRefundRepositoryInterface
{
    public function findByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentRefund;

    public function save(PaymentRefund $refund): PaymentRefund;
}
