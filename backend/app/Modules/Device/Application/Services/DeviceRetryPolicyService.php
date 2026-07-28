<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;

class DeviceRetryPolicyService
{
    public function timeoutSeconds(DeviceCommandRecordDto $command): int
    {
        return match ($command->commandType) {
            'OPEN_DOOR' => 15,
            'AIRCON_CONTROL' => 30,
            default => 20,
        };
    }

    public function maxRetries(DeviceCommandRecordDto $command): int
    {
        return match ($command->commandType) {
            'OPEN_DOOR' => 1,
            default => 2,
        };
    }

    public function shouldRetry(DeviceCommandRecordDto $command): bool
    {
        if (! in_array($command->status, [
            DeviceCommandStatus::TIMEOUT,
            DeviceCommandStatus::FAILED,
        ], true)) {
            return false;
        }

        $retryCount = (int) ($command->commandPayload['retry_count'] ?? 0);

        return $retryCount < $this->maxRetries($command);
    }
}
