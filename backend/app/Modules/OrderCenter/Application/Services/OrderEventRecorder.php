<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Services;

use App\Modules\OrderCenter\Domain\Contracts\OrderEventRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderEvent;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderEventRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderEventRepository;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

class OrderEventRecorder
{
    public function __construct(
        private ?OrderEventRepository $orderEventRepository = null,
    ) {
        $this->orderEventRepository ??= $this->resolveDefaultRepository();
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed>|null $meta
     */
    public function record(
        string $orderNo,
        string $eventName,
        ?array $payload = null,
        ?array $meta = null,
    ): OrderEvent {
        return $this->orderEventRepository->save(new OrderEvent(
            id: null,
            orderNo: $orderNo,
            eventName: $eventName,
            occurredAt: new DateTimeImmutable(),
            payload: $payload,
            meta: $meta,
            eventNo: 'OEV-' . strtoupper(Str::random(12)),
        ));
    }

    private function resolveDefaultRepository(): OrderEventRepository
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound('db')) {
            return new EloquentOrderEventRepository();
        }

        return new InMemoryOrderEventRepository();
    }
}
