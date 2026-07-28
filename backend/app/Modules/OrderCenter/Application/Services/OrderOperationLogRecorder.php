<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Services;

use App\Modules\OrderCenter\Domain\Contracts\OrderOperationLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderOperationLog;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderOperationLogRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderOperationLogRepository;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

class OrderOperationLogRecorder
{
    public function __construct(
        private ?OrderOperationLogRepository $orderOperationLogRepository = null,
    ) {
        $this->orderOperationLogRepository ??= $this->resolveDefaultRepository();
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed>|null $meta
     */
    public function record(
        string $orderNo,
        string $operationType,
        string $operatorType,
        ?int $operatorId = null,
        ?array $payload = null,
        ?array $meta = null,
    ): OrderOperationLog {
        return $this->orderOperationLogRepository->save(new OrderOperationLog(
            id: null,
            operationNo: 'OOL-' . strtoupper(Str::random(12)),
            orderNo: $orderNo,
            operationType: $operationType,
            operatorType: $operatorType,
            operatorId: $operatorId,
            occurredAt: new DateTimeImmutable(),
            payload: $payload,
            meta: $meta,
        ));
    }

    private function resolveDefaultRepository(): OrderOperationLogRepository
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound('db')) {
            return new EloquentOrderOperationLogRepository();
        }

        return new InMemoryOrderOperationLogRepository();
    }
}
