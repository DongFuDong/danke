<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\CommandCorrelation as CommandCorrelationModel;
use App\Modules\Device\Domain\Contracts\CommandCorrelationRepositoryInterface;
use App\Modules\Device\Domain\Entities\CommandCorrelation;

class EloquentCommandCorrelationRepository implements CommandCorrelationRepositoryInterface
{
    public function save(CommandCorrelation $correlation): CommandCorrelation
    {
        $model = CommandCorrelationModel::query()->create([
            'command_no' => $correlation->commandNo,
            'device_id' => $correlation->deviceId,
            'message_id' => $correlation->messageId,
            'serial' => $correlation->serial,
            'vendor_request_no' => $correlation->vendorRequestNo,
            'device_sn' => $correlation->deviceSn,
            'recorded_at' => $correlation->recordedAt,
        ]);

        return $this->toEntity($model);
    }

    public function match(array $criteria): ?CommandCorrelation
    {
        $query = CommandCorrelationModel::query();
        $matched = false;

        foreach (['command_no', 'message_id', 'serial', 'vendor_request_no', 'device_sn'] as $field) {
            if (($criteria[$field] ?? null) === null) {
                continue;
            }

            $query->where($field, $criteria[$field]);
            $matched = true;
            break;
        }

        if (! $matched) {
            return null;
        }

        $model = $query->latest('recorded_at')->latest('id')->first();

        return $model?->exists ? $this->toEntity($model) : null;
    }

    public function all(): array
    {
        return array_map(
            fn (CommandCorrelationModel $model): CommandCorrelation => $this->toEntity($model),
            CommandCorrelationModel::query()->orderBy('id')->get()->all(),
        );
    }

    private function toEntity(CommandCorrelationModel $model): CommandCorrelation
    {
        return new CommandCorrelation(
            id: $model->getAttribute('id'),
            commandNo: (string) $model->getAttribute('command_no'),
            deviceId: $model->getAttribute('device_id'),
            messageId: $model->getAttribute('message_id'),
            serial: $model->getAttribute('serial'),
            vendorRequestNo: $model->getAttribute('vendor_request_no'),
            deviceSn: $model->getAttribute('device_sn'),
            recordedAt: $model->getAttribute('recorded_at')?->toDateTimeImmutable(),
        );
    }
}
