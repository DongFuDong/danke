<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentCallbackLog;
use App\Modules\PaymentCenter\Repository\PaymentCallbackLogRepositoryInterface;

final class InMemoryPaymentCallbackLogRepository implements PaymentCallbackLogRepositoryInterface
{
    /**
     * @var list<PaymentCallbackLog>
     */
    public array $logs = [];

    public function findLatestByCompositeQuery(PaymentCompositeQueryDto $dto): ?PaymentCallbackLog
    {
        $matched = array_values(array_filter($this->logs, static function (PaymentCallbackLog $log) use ($dto): bool {
            if ($dto->paymentOrderNo !== null && $log->paymentOrderNo !== $dto->paymentOrderNo) {
                return false;
            }

            if ($dto->businessNo !== null && $log->businessNo !== $dto->businessNo) {
                return false;
            }

            if ($dto->scene !== null && $log->scene !== $dto->scene) {
                return false;
            }

            if ($dto->paymentGroupNo !== null && $log->paymentGroupNo !== $dto->paymentGroupNo) {
                return false;
            }

            return true;
        }));

        return $matched === [] ? null : $matched[array_key_last($matched)];
    }

    public function save(PaymentCallbackLog $log): PaymentCallbackLog
    {
        $this->logs[] = $log;

        return $log;
    }
}
