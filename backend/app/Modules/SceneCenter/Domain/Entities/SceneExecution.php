<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Entities;

final readonly class SceneExecution
{
    /**
     * @param array<string, mixed> $contextJson
     */
    public function __construct(
        public ?int $id,
        public string $executionNo,
        public string $sceneCode,
        public ?int $sceneVersionId,
        public string $triggerEventCode,
        public string $subjectType,
        public ?string $subjectId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?int $bookingId = null,
        public string $actorType = 'system',
        public ?int $actorId = null,
        public string $status = 'PENDING',
        public array $contextJson = [],
        public ?string $failureSummary = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'execution_no' => $this->executionNo,
            'scene_code' => $this->sceneCode,
            'scene_version_id' => $this->sceneVersionId,
            'trigger_event_code' => $this->triggerEventCode,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'store_id' => $this->storeId,
            'room_id' => $this->roomId,
            'order_id' => $this->orderId,
            'booking_id' => $this->bookingId,
            'actor_type' => $this->actorType,
            'actor_id' => $this->actorId,
            'status' => $this->status,
            'context_json' => $this->contextJson,
            'failure_summary' => $this->failureSummary,
        ];
    }
}
