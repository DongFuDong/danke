<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Events;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use DateTimeImmutable;

final readonly class RoomStateChanged
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public int $roomId,
        public int $storeId,
        public RoomState $fromStatus,
        public RoomState $toStatus,
        public string $action,
        public RoomStateActionType $actionType,
        public ?int $currentOrderId,
        public int $stateVersion,
        public string $operatorType = 'system',
        public ?int $operatorId = null,
        public string $source = 'room_state_service',
        public ?string $traceId = null,
        public ?string $reason = null,
        public ?DateTimeImmutable $occurredAt = null,
        public array $context = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'room_id' => $this->roomId,
            'store_id' => $this->storeId,
            'from_status' => $this->fromStatus->value,
            'to_status' => $this->toStatus->value,
            'action' => $this->action,
            'action_type' => $this->actionType->value,
            'current_order_id' => $this->currentOrderId,
            'state_version' => $this->stateVersion,
            'operator_type' => $this->operatorType,
            'operator_id' => $this->operatorId,
            'source' => $this->source,
            'trace_id' => $this->traceId,
            'reason' => $this->reason,
            'occurred_at' => $this->occurredAt?->format(DATE_ATOM),
            'context' => $this->context,
        ];
    }
}
