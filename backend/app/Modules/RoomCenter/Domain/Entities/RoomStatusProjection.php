<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use DateTimeImmutable;

final readonly class RoomStatusProjection
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public int $roomId,
        public int $storeId,
        public RoomState $currentState,
        public ?int $currentOrderId = null,
        public int $stateVersion = 0,
        public ?string $lastAction = null,
        public string $source = 'room_state_projection',
        public ?string $lastOperatorType = null,
        public ?int $lastOperatorId = null,
        public ?DateTimeImmutable $lastChangedAt = null,
        public ?array $meta = null,
    ) {
    }

    public static function bootstrap(int $roomId, int $storeId): self
    {
        return new self(
            roomId: $roomId,
            storeId: $storeId,
            currentState: RoomState::IDLE,
        );
    }

    public function apply(RoomStateChanged $event): self
    {
        return new self(
            roomId: $this->roomId,
            storeId: $this->storeId,
            currentState: $event->toStatus,
            currentOrderId: $event->currentOrderId,
            stateVersion: $event->stateVersion,
            lastAction: $event->action,
            source: $event->source,
            lastOperatorType: $event->operatorType,
            lastOperatorId: $event->operatorId,
            lastChangedAt: $event->occurredAt,
            meta: [
                'previous_status' => $event->fromStatus->value,
                'action_type' => $event->actionType->value,
                'trace_id' => $event->traceId,
                'context' => $event->context,
            ],
        );
    }
}
