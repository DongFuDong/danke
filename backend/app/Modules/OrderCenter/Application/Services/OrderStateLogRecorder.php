<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Services;

use App\Modules\OrderCenter\Domain\Contracts\OrderStateLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderStateLogRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderStateLogRepository;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

class OrderStateLogRecorder
{
    public function __construct(
        private ?OrderStateLogRepository $orderStateLogRepository = null,
    ) {
        $this->orderStateLogRepository ??= $this->resolveDefaultRepository();
    }

    /**
     * @param array<string, mixed>|null $meta
     */
    public function record(
        string $orderNo,
        StateTransitionLogDto $transition,
        ?array $meta = null,
    ): OrderStateLog {
        return $this->orderStateLogRepository->save(new OrderStateLog(
            id: null,
            logNo: 'OSL-' . strtoupper(Str::random(12)),
            orderNo: $orderNo,
            stateMachine: $transition->machine,
            fromState: $transition->fromState,
            toState: $transition->toState,
            action: (string) ($transition->reason ?? 'unknown'),
            occurredAt: new DateTimeImmutable(),
            context: $transition->context,
            meta: $meta,
        ));
    }

    private function resolveDefaultRepository(): OrderStateLogRepository
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound('db')) {
            return new EloquentOrderStateLogRepository();
        }

        return new InMemoryOrderStateLogRepository();
    }
}
