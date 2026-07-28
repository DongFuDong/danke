<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\CommandCorrelationRepositoryInterface;
use App\Modules\Device\Domain\Entities\CommandCorrelation;

class InMemoryCommandCorrelationRepository implements CommandCorrelationRepositoryInterface
{
    /**
     * @var array<int, CommandCorrelation>
     */
    private array $items = [];

    private int $nextId = 1;

    public function save(CommandCorrelation $correlation): CommandCorrelation
    {
        $persisted = new CommandCorrelation(
            id: $correlation->id ?? $this->nextId++,
            commandNo: $correlation->commandNo,
            deviceId: $correlation->deviceId,
            messageId: $correlation->messageId,
            serial: $correlation->serial,
            vendorRequestNo: $correlation->vendorRequestNo,
            deviceSn: $correlation->deviceSn,
            recordedAt: $correlation->recordedAt,
        );

        $this->items[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function match(array $criteria): ?CommandCorrelation
    {
        foreach ($this->items as $item) {
            if (($criteria['command_no'] ?? null) !== null && $item->commandNo === $criteria['command_no']) {
                return $item;
            }

            if (($criteria['message_id'] ?? null) !== null && $item->messageId === $criteria['message_id']) {
                return $item;
            }

            if (($criteria['serial'] ?? null) !== null && $item->serial === $criteria['serial']) {
                return $item;
            }

            if (($criteria['vendor_request_no'] ?? null) !== null && $item->vendorRequestNo === $criteria['vendor_request_no']) {
                return $item;
            }

            if (($criteria['device_sn'] ?? null) !== null && $item->deviceSn === $criteria['device_sn']) {
                return $item;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->items);
    }
}
