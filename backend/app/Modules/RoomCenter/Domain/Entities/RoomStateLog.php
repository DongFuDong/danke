<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use DateTimeImmutable;

final readonly class RoomStateLog
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public ?int $id,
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

    public static function fromEvent(RoomStateChanged $event): self
    {
        return new self(
            id: null,
            roomId: $event->roomId,
            storeId: $event->storeId,
            fromStatus: $event->fromStatus,
            toStatus: $event->toStatus,
            action: $event->action,
            actionType: $event->actionType,
            currentOrderId: $event->currentOrderId,
            stateVersion: $event->stateVersion,
            operatorType: $event->operatorType,
            operatorId: $event->operatorId,
            source: $event->source,
            traceId: $event->traceId,
            reason: $event->reason,
            occurredAt: $event->occurredAt,
            context: $event->context,
        );
    }
}
