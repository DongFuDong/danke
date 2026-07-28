<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use DateTimeImmutable;

final readonly class DeviceLog
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public ?int $id,
        public int $deviceId,
        public string $logType,
        public string $message,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?string $orderNo = null,
        public ?int $alertWorkItemId = null,
        public ?int $mediaRecordId = null,
        public ?int $accessRecordId = null,
        public ?string $sourceType = null,
        public ?string $sourceId = null,
        public ?string $statusCode = null,
        public ?string $projectionKey = null,
        public array $payload = [],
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
            'order_id' => $this->orderId,
            'order_no' => $this->orderNo,
            'alert_work_item_id' => $this->alertWorkItemId,
            'media_record_id' => $this->mediaRecordId,
            'access_record_id' => $this->accessRecordId,
            'log_type' => $this->logType,
            'source_type' => $this->sourceType,
            'source_id' => $this->sourceId,
            'status_code' => $this->statusCode,
            'message' => $this->message,
            'projection_key' => $this->projectionKey,
            'payload' => $this->payload,
            'occurred_at' => $this->occurredAt?->format(DATE_ATOM),
        ];
    }
}
