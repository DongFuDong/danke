<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use DateTimeImmutable;

class InMemoryDeviceCommandRepository implements DeviceCommandRepositoryInterface
{
    /**
     * @var array<string, DeviceCommandRecordDto>
     */
    private array $commands = [];

    private int $nextId = 1;

    public function create(DeviceCommandRecordDto $command): DeviceCommandRecordDto
    {
        $now = new DateTimeImmutable('now');

        $persisted = new DeviceCommandRecordDto(
            id: $command->id ?? $this->nextId++,
            commandNo: $command->commandNo,
            commandType: $command->commandType,
            gatewayCode: $command->gatewayCode,
            requestSource: $command->requestSource,
            status: $command->status,
            idempotencyKey: $command->idempotencyKey,
            deviceId: $command->deviceId,
            gatewayId: $command->gatewayId,
            storeId: $command->storeId,
            roomId: $command->roomId,
            orderId: $command->orderId,
            orderNo: $command->orderNo,
            businessPayload: $command->businessPayload,
            commandPayload: $command->commandPayload,
            failureReason: $command->failureReason,
            createdAt: $command->createdAt ?? $now,
            updatedAt: $command->updatedAt ?? $now,
        );

        $this->commands[$persisted->commandNo] = $persisted;

        return $persisted;
    }

    public function findByCommandNo(string $commandNo): ?DeviceCommandRecordDto
    {
        return $this->commands[$commandNo] ?? null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?DeviceCommandRecordDto
    {
        if ($idempotencyKey === '') {
            return null;
        }

        foreach ($this->commands as $command) {
            if ($command->idempotencyKey === $idempotencyKey) {
                return $command;
            }
        }

        return null;
    }

    public function updateStatus(
        string $commandNo,
        DeviceCommandStatus $status,
        ?string $failureReason = null,
    ): ?DeviceCommandRecordDto {
        $current = $this->findByCommandNo($commandNo);

        if ($current === null) {
            return null;
        }

        $updated = new DeviceCommandRecordDto(
            id: $current->id,
            commandNo: $current->commandNo,
            commandType: $current->commandType,
            gatewayCode: $current->gatewayCode,
            requestSource: $current->requestSource,
            status: $status,
            idempotencyKey: $current->idempotencyKey,
            deviceId: $current->deviceId,
            gatewayId: $current->gatewayId,
            storeId: $current->storeId,
            roomId: $current->roomId,
            orderId: $current->orderId,
            orderNo: $current->orderNo,
            businessPayload: $current->businessPayload,
            commandPayload: $current->commandPayload,
            failureReason: $failureReason,
            createdAt: $current->createdAt,
            updatedAt: new DateTimeImmutable('now'),
        );

        $this->commands[$commandNo] = $updated;

        return $updated;
    }

    public function replaceCommandPayload(string $commandNo, array $commandPayload): ?DeviceCommandRecordDto
    {
        $current = $this->findByCommandNo($commandNo);

        if ($current === null) {
            return null;
        }

        $updated = new DeviceCommandRecordDto(
            id: $current->id,
            commandNo: $current->commandNo,
            commandType: $current->commandType,
            gatewayCode: $current->gatewayCode,
            requestSource: $current->requestSource,
            status: $current->status,
            idempotencyKey: $current->idempotencyKey,
            deviceId: $current->deviceId,
            gatewayId: $current->gatewayId,
            storeId: $current->storeId,
            roomId: $current->roomId,
            orderId: $current->orderId,
            orderNo: $current->orderNo,
            businessPayload: $current->businessPayload,
            commandPayload: $commandPayload,
            failureReason: $current->failureReason,
            createdAt: $current->createdAt,
            updatedAt: new DateTimeImmutable('now'),
        );

        $this->commands[$commandNo] = $updated;

        return $updated;
    }

    /**
     * @return list<DeviceCommandRecordDto>
     */
    public function all(): array
    {
        return array_values($this->commands);
    }
}
