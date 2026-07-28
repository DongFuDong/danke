<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;

interface DeviceCommandRepositoryInterface
{
    public function create(DeviceCommandRecordDto $command): DeviceCommandRecordDto;

    public function findByCommandNo(string $commandNo): ?DeviceCommandRecordDto;

    public function findByIdempotencyKey(string $idempotencyKey): ?DeviceCommandRecordDto;

    /**
     * @return list<DeviceCommandRecordDto>
     */
    public function all(): array;

    public function updateStatus(
        string $commandNo,
        DeviceCommandStatus $status,
        ?string $failureReason = null,
    ): ?DeviceCommandRecordDto;

    /**
     * @param array<string, mixed> $commandPayload
     */
    public function replaceCommandPayload(string $commandNo, array $commandPayload): ?DeviceCommandRecordDto;
}
