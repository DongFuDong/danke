<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\OnlineStatus;
use DateTimeImmutable;

final readonly class DeviceStatusLog
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public int $deviceId,
        public ?int $storeId,
        public ?int $roomId,
        public OnlineStatus $onlineStatus = OnlineStatus::UNKNOWN,
        public string $sourceType = 'manual',
        public string $eventCode = 'status_reported',
        public ?string $message = null,
        public array $payload = [],
        public array $metadata = [],
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'device_id' => $this->deviceId,
            'store_id' => $this->storeId,
            'room_id' => $this->roomId,
            'online_status' => $this->onlineStatus->value,
            'source_type' => $this->sourceType,
            'event_code' => $this->eventCode,
            'message' => $this->message,
            'payload' => $this->payload,
            'metadata' => $this->metadata,
            'occurred_at' => $this->occurredAt?->format(DATE_ATOM),
        ];
    }
}
