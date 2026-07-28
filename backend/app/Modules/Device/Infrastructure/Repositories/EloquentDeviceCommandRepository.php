<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceCommand;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use DateTimeImmutable;

class EloquentDeviceCommandRepository implements DeviceCommandRepositoryInterface
{
    public function create(DeviceCommandRecordDto $command): DeviceCommandRecordDto
    {
        $model = DeviceCommand::query()->create([
            'command_no' => $command->commandNo,
            'command_type' => $command->commandType,
            'gateway_code' => $command->gatewayCode,
            'request_source' => $command->requestSource,
            'status' => $command->status->value,
            'idempotency_key' => $command->idempotencyKey,
            'device_id' => $command->deviceId,
            'gateway_id' => $command->gatewayId,
            'store_id' => $command->storeId,
            'room_id' => $command->roomId,
            'order_id' => $command->orderId,
            'order_no' => $command->orderNo,
            'business_payload_json' => $command->businessPayload,
            'command_payload_json' => $command->commandPayload,
            'failure_reason' => $command->failureReason,
        ]);

        return $this->toDto($model);
    }

    public function findByCommandNo(string $commandNo): ?DeviceCommandRecordDto
    {
        $model = DeviceCommand::query()
            ->where('command_no', $commandNo)
            ->first();

        if ($model === null) {
            return null;
        }

        return $this->toDto($model);
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?DeviceCommandRecordDto
    {
        if ($idempotencyKey === '') {
            return null;
        }

        $model = DeviceCommand::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($model === null) {
            return null;
        }

        return $this->toDto($model);
    }

    public function all(): array
    {
        return array_map(
            fn (DeviceCommand $model): DeviceCommandRecordDto => $this->toDto($model),
            DeviceCommand::query()->orderBy('id')->get()->all(),
        );
    }

    public function updateStatus(
        string $commandNo,
        DeviceCommandStatus $status,
        ?string $failureReason = null,
    ): ?DeviceCommandRecordDto {
        DeviceCommand::query()
            ->where('command_no', $commandNo)
            ->update([
                'status' => $status->value,
                'failure_reason' => $failureReason,
                'updated_at' => now(),
            ]);

        return $this->findByCommandNo($commandNo);
    }

    public function replaceCommandPayload(string $commandNo, array $commandPayload): ?DeviceCommandRecordDto
    {
        DeviceCommand::query()
            ->where('command_no', $commandNo)
            ->update([
                'command_payload_json' => $commandPayload,
                'updated_at' => now(),
            ]);

        return $this->findByCommandNo($commandNo);
    }

    private function toDto(DeviceCommand $model): DeviceCommandRecordDto
    {
        return new DeviceCommandRecordDto(
            id: $model->getAttribute('id'),
            commandNo: (string) $model->getAttribute('command_no'),
            commandType: (string) $model->getAttribute('command_type'),
            gatewayCode: (string) $model->getAttribute('gateway_code'),
            requestSource: (string) $model->getAttribute('request_source'),
            status: DeviceCommandStatus::from((string) $model->getAttribute('status')),
            idempotencyKey: $model->getAttribute('idempotency_key'),
            deviceId: $model->getAttribute('device_id'),
            gatewayId: $model->getAttribute('gateway_id'),
            storeId: $model->getAttribute('store_id'),
            roomId: $model->getAttribute('room_id'),
            orderId: $model->getAttribute('order_id'),
            orderNo: $model->getAttribute('order_no'),
            businessPayload: $model->getAttribute('business_payload_json') ?? [],
            commandPayload: $model->getAttribute('command_payload_json') ?? [],
            failureReason: $model->getAttribute('failure_reason'),
            createdAt: $model->getAttribute('created_at')?->toDateTimeImmutable(),
            updatedAt: $model->getAttribute('updated_at')?->toDateTimeImmutable(),
        );
    }
}
