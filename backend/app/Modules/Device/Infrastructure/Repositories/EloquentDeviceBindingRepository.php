<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentDeviceBindingRepository implements DeviceBindingRepositoryInterface
{
    public function save(DeviceBinding $binding): DeviceBinding
    {
        $payload = [
            'device_id' => $binding->deviceId,
            'binding_type' => $binding->bindingType,
            'store_id' => $binding->storeId,
            'room_id' => $binding->roomId,
            'public_area_code' => $binding->publicAreaCode,
            'active_flag' => $binding->activeFlag ? 1 : 0,
            'bound_at' => ($binding->boundAt ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'unbound_at' => $binding->unboundAt?->format('Y-m-d H:i:s'),
            'metadata' => json_encode($binding->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ];

        if ($binding->id === null) {
            $payload['created_at'] = now();
            $id = (int) DB::table('device_binds')->insertGetId($payload);

            return $this->findById($id) ?? $binding;
        }

        DB::table('device_binds')
            ->where('id', $binding->id)
            ->update($payload);

        return $this->findById($binding->id) ?? $binding;
    }

    public function replaceForDevice(int $deviceId, array $bindings): array
    {
        DB::table('device_binds')
            ->where('device_id', $deviceId)
            ->delete();

        $persisted = [];
        foreach ($bindings as $binding) {
            $persisted[] = $this->save($binding);
        }

        return $persisted;
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_map(
            fn (object $row): DeviceBinding => $this->map($row),
            DB::table('device_binds')
                ->where('device_id', $deviceId)
                ->orderByDesc('active_flag')
                ->orderByDesc('id')
                ->get()
                ->all()
        );
    }

    public function all(): array
    {
        return array_map(
            fn (object $row): DeviceBinding => $this->map($row),
            DB::table('device_binds')->orderBy('id')->get()->all()
        );
    }

    public function findActiveRoomBindingByDeviceId(int $deviceId): ?DeviceBinding
    {
        $row = DB::table('device_binds')
            ->where('device_id', $deviceId)
            ->where('binding_type', 'room')
            ->where('active_flag', 1)
            ->whereNull('unbound_at')
            ->orderByDesc('id')
            ->first();

        return $row ? $this->map($row) : null;
    }

    public function findActiveRoomBindingByRoomId(int $roomId): ?DeviceBinding
    {
        $row = DB::table('device_binds')
            ->where('room_id', $roomId)
            ->where('binding_type', 'room')
            ->where('active_flag', 1)
            ->whereNull('unbound_at')
            ->orderByDesc('id')
            ->first();

        return $row ? $this->map($row) : null;
    }

    public function deactivateActiveRoomBindings(int $deviceId): void
    {
        DB::table('device_binds')
            ->where('device_id', $deviceId)
            ->where('binding_type', 'room')
            ->where('active_flag', 1)
            ->whereNull('unbound_at')
            ->update([
                'active_flag' => 0,
                'unbound_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @param list<int> $deviceIds
     * @return array<int, DeviceBinding>
     */
    public function findActiveRoomBindingsByDeviceIds(array $deviceIds): array
    {
        if ($deviceIds === []) {
            return [];
        }

        $rows = DB::table('device_binds')
            ->whereIn('device_id', $deviceIds)
            ->where('binding_type', 'room')
            ->where('active_flag', 1)
            ->whereNull('unbound_at')
            ->orderByDesc('id')
            ->get()
            ->all();

        $bindings = [];
        foreach ($rows as $row) {
            $binding = $this->map($row);
            if (! isset($bindings[$binding->deviceId])) {
                $bindings[$binding->deviceId] = $binding;
            }
        }

        return $bindings;
    }

    private function findById(int $id): ?DeviceBinding
    {
        $row = DB::table('device_binds')->where('id', $id)->first();

        return $row ? $this->map($row) : null;
    }

    private function map(object $row): DeviceBinding
    {
        return new DeviceBinding(
            id: (int) $row->id,
            deviceId: (int) $row->device_id,
            bindingType: (string) $row->binding_type,
            storeId: $row->store_id !== null ? (int) $row->store_id : null,
            roomId: $row->room_id !== null ? (int) $row->room_id : null,
            publicAreaCode: $row->public_area_code !== null ? (string) $row->public_area_code : null,
            metadata: is_string($row->metadata) ? json_decode($row->metadata, true, 512, JSON_THROW_ON_ERROR) : [],
            activeFlag: (bool) $row->active_flag,
            boundAt: $row->bound_at !== null ? new DateTimeImmutable((string) $row->bound_at) : null,
            unboundAt: $row->unbound_at !== null ? new DateTimeImmutable((string) $row->unbound_at) : null,
        );
    }
}
