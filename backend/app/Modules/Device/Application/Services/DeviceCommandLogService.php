<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandLogDto;

class DeviceCommandLogService
{
    public function __construct(
        private readonly DeviceCommandLogRepositoryInterface $repository,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function append(
        string $commandNo,
        ?int $commandId,
        string $logType,
        ?string $fromStatus,
        string $toStatus,
        ?string $message = null,
        array $payload = [],
    ): void {
        $this->repository->append(new DeviceCommandLogDto(
            commandId: $commandId,
            commandNo: $commandNo,
            logType: $logType,
            fromStatus: $fromStatus,
            toStatus: $toStatus,
            message: $message,
            payload: $payload,
        ));
    }
}
