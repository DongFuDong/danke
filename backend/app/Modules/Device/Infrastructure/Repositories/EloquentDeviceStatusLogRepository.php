<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Entities\DeviceStatusLog;
use Illuminate\Support\Facades\DB;

class EloquentDeviceStatusLogRepository
{
    public function save(DeviceStatusLog $log): DeviceStatusLog
    {
        $payload = [
            'device_id' => $log->deviceId,
            'store_id' => $log->storeId,
            'room_id' => $log->roomId,
            'online_status' => $log->onlineStatus->value,
            'source_type' => $log->sourceType,
            'event_code' => $log->eventCode,
            'message' => $log->message,
            'payload' => json_encode($log->payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'metadata' => json_encode($log->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'occurred_at' => ($log->occurredAt ?? now())->format('Y-m-d H:i:s'),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $id = (int) DB::table('device_status_logs')->insertGetId($payload);

        return new DeviceStatusLog(
            id: $id,
            deviceId: $log->deviceId,
            storeId: $log->storeId,
            roomId: $log->roomId,
            onlineStatus: $log->onlineStatus,
            sourceType: $log->sourceType,
            eventCode: $log->eventCode,
            message: $log->message,
            payload: $log->payload,
            metadata: $log->metadata,
            occurredAt: $log->occurredAt,
        );
    }
}
