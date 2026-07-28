<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceCommandLog;
use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandLogDto;

class EloquentDeviceCommandLogRepository implements DeviceCommandLogRepositoryInterface
{
    public function append(DeviceCommandLogDto $log): void
    {
        DeviceCommandLog::query()->create([
            'command_id' => $log->commandId,
            'command_no' => $log->commandNo,
            'log_type' => $log->logType,
            'from_status' => $log->fromStatus,
            'to_status' => $log->toStatus,
            'message' => $log->message,
            'payload_json' => $log->payload,
        ]);
    }
}
