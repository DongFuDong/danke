<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceAlert as DeviceAlertModel;
use App\Modules\Device\Domain\Contracts\DeviceAlertRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceAlert;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;

class EloquentDeviceAlertRepository implements DeviceAlertRepositoryInterface
{
    public function append(DeviceAlert $alert): DeviceAlert
    {
        $model = DeviceAlertModel::query()->create([
            'alert_type' => $alert->alertType->value,
            'alert_level' => $alert->alertLevel->value,
            'device_id' => $alert->deviceId,
            'command_no' => $alert->commandNo,
            'receipt_no' => $alert->receiptNo,
            'message' => $alert->message,
            'context_json' => $alert->context,
            'escalated' => $alert->escalated,
            'occurred_at' => $alert->occurredAt,
        ]);

        return $this->toEntity($model);
    }

    public function all(): array
    {
        return array_map(
            fn (DeviceAlertModel $model): DeviceAlert => $this->toEntity($model),
            DeviceAlertModel::query()->orderBy('id')->get()->all(),
        );
    }

    private function toEntity(DeviceAlertModel $model): DeviceAlert
    {
        return new DeviceAlert(
            id: $model->getAttribute('id'),
            alertType: DeviceAlertType::from((string) $model->getAttribute('alert_type')),
            alertLevel: DeviceAlertLevel::from((string) $model->getAttribute('alert_level')),
            deviceId: $model->getAttribute('device_id'),
            commandNo: $model->getAttribute('command_no'),
            receiptNo: $model->getAttribute('receipt_no'),
            message: (string) ($model->getAttribute('message') ?? ''),
            context: $model->getAttribute('context_json') ?? [],
            escalated: (bool) $model->getAttribute('escalated'),
            occurredAt: $model->getAttribute('occurred_at')?->toDateTimeImmutable(),
        );
    }
}
