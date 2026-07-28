<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceLog as DeviceLogModel;
use App\Modules\Device\Domain\Contracts\DeviceLogRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceLog;

class EloquentDeviceLogRepository implements DeviceLogRepositoryInterface
{
    public function append(DeviceLog $log): DeviceLog
    {
        $model = DeviceLogModel::query()->create([
            'device_id' => $log->deviceId,
            'store_id' => $log->storeId,
            'room_id' => $log->roomId,
            'order_id' => $log->orderId,
            'order_no' => $log->orderNo,
            'alert_work_item_id' => $log->alertWorkItemId,
            'media_record_id' => $log->mediaRecordId,
            'access_record_id' => $log->accessRecordId,
            'log_type' => $log->logType,
            'source_type' => $log->sourceType,
            'source_id' => $log->sourceId,
            'status_code' => $log->statusCode,
            'message' => $log->message,
            'projection_key' => $log->projectionKey,
            'payload_json' => $log->payload,
            'occurred_at' => $log->occurredAt,
        ]);

        return $this->toEntity($model);
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_map(
            fn (DeviceLogModel $model): DeviceLog => $this->toEntity($model),
            DeviceLogModel::query()->where('device_id', $deviceId)->orderByDesc('occurred_at')->get()->all(),
        );
    }

    public function existsByProjectionKey(string $projectionKey): bool
    {
        return DeviceLogModel::query()->where('projection_key', $projectionKey)->exists();
    }

    public function query(array $filters = []): array
    {
        $query = DeviceLogModel::query()->orderByDesc('occurred_at')->orderByDesc('id');

        foreach ([
            'device_id',
            'store_id',
            'room_id',
            'order_id',
            'order_no',
            'log_type',
            'source_type',
            'status_code',
            'alert_work_item_id',
            'media_record_id',
        ] as $field) {
            if (($filters[$field] ?? null) !== null && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        return array_map(
            fn (DeviceLogModel $model): DeviceLog => $this->toEntity($model),
            $query->limit((int) ($filters['limit'] ?? 100))->get()->all(),
        );
    }

    public function all(): array
    {
        return array_map(
            fn (DeviceLogModel $model): DeviceLog => $this->toEntity($model),
            DeviceLogModel::query()->orderBy('id')->get()->all(),
        );
    }

    private function toEntity(DeviceLogModel $model): DeviceLog
    {
        return new DeviceLog(
            id: (int) $model->getAttribute('id'),
            deviceId: (int) $model->getAttribute('device_id'),
            logType: (string) $model->getAttribute('log_type'),
            message: (string) ($model->getAttribute('message') ?? ''),
            storeId: $model->getAttribute('store_id'),
            roomId: $model->getAttribute('room_id'),
            orderId: $model->getAttribute('order_id'),
            orderNo: $model->getAttribute('order_no'),
            alertWorkItemId: $model->getAttribute('alert_work_item_id'),
            mediaRecordId: $model->getAttribute('media_record_id'),
            accessRecordId: $model->getAttribute('access_record_id'),
            sourceType: $model->getAttribute('source_type'),
            sourceId: $model->getAttribute('source_id'),
            statusCode: $model->getAttribute('status_code'),
            projectionKey: $model->getAttribute('projection_key'),
            payload: $model->getAttribute('payload_json') ?? [],
            occurredAt: $model->getAttribute('occurred_at')?->toDateTimeImmutable(),
        );
    }
}
