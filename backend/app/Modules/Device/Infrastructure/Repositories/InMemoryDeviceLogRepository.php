<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceLogRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceLog;

class InMemoryDeviceLogRepository implements DeviceLogRepositoryInterface
{
    /**
     * @var array<int, DeviceLog>
     */
    private array $logs = [];

    private int $nextId = 1;

    public function append(DeviceLog $log): DeviceLog
    {
        $persisted = new DeviceLog(
            id: $log->id ?? $this->nextId++,
            deviceId: $log->deviceId,
            logType: $log->logType,
            message: $log->message,
            storeId: $log->storeId,
            roomId: $log->roomId,
            orderId: $log->orderId,
            orderNo: $log->orderNo,
            alertWorkItemId: $log->alertWorkItemId,
            mediaRecordId: $log->mediaRecordId,
            accessRecordId: $log->accessRecordId,
            sourceType: $log->sourceType,
            sourceId: $log->sourceId,
            statusCode: $log->statusCode,
            projectionKey: $log->projectionKey,
            payload: $log->payload,
            occurredAt: $log->occurredAt,
        );

        $this->logs[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_values(array_filter(
            $this->logs,
            static fn (DeviceLog $log): bool => $log->deviceId === $deviceId
        ));
    }

    public function existsByProjectionKey(string $projectionKey): bool
    {
        foreach ($this->logs as $log) {
            if ($log->projectionKey === $projectionKey) {
                return true;
            }
        }

        return false;
    }

    public function query(array $filters = []): array
    {
        return array_values(array_filter(
            $this->logs,
            static function (DeviceLog $log) use ($filters): bool {
                foreach ($filters as $field => $expected) {
                    if ($expected === null || $expected === '') {
                        continue;
                    }

                    $actual = match ($field) {
                        'device_id' => $log->deviceId,
                        'store_id' => $log->storeId,
                        'room_id' => $log->roomId,
                        'order_id' => $log->orderId,
                        'order_no' => $log->orderNo,
                        'log_type' => $log->logType,
                        'source_type' => $log->sourceType,
                        'status_code' => $log->statusCode,
                        'alert_work_item_id' => $log->alertWorkItemId,
                        'media_record_id' => $log->mediaRecordId,
                        default => null,
                    };

                    if ((string) $actual !== (string) $expected) {
                        return false;
                    }
                }

                return true;
            }
        ));
    }

    public function all(): array
    {
        return array_values($this->logs);
    }
}
