<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Services;

use App\Modules\Room\Application\Resources\AdminRoomDetailResource;
use App\Modules\Room\Application\Resources\AdminRoomStateLogResource;
use App\Modules\Room\Domain\DTO\AdminRoomStateChangeDto;
use App\Modules\Room\Domain\DTO\AdminRoomUpsertDto;
use App\Modules\Room\Domain\Exceptions\RoomAdminException;
use App\Modules\Room\Infrastructure\Repositories\DbRoomCrudRepository;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AdminRoomService
{
    private readonly DbRoomCrudRepository $roomCrudRepository;

    private readonly RoomRuntimeStateServiceFactory $roomRuntimeStateServiceFactory;

    public function __construct(
        ?DbRoomCrudRepository $roomCrudRepository = null,
        ?RoomRuntimeStateServiceFactory $roomRuntimeStateServiceFactory = null,
    ) {
        $this->roomCrudRepository = $roomCrudRepository ?? new DbRoomCrudRepository();
        $this->roomRuntimeStateServiceFactory = $roomRuntimeStateServiceFactory ?? new RoomRuntimeStateServiceFactory();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        return $this->roomCrudRepository->list($filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $roomId): array
    {
        $room = $this->roomCrudRepository->findDetail($roomId);
        if ($room === null) {
            throw RoomAdminException::roomNotFound($roomId);
        }

        $detail = AdminRoomDetailResource::make(
            $this->normalizeRoomRow($room),
            $this->roomCrudRepository->findTagsByRoomId($roomId),
            $this->roomCrudRepository->listStateLogs($roomId, 5),
        );

        return [
            ...$detail,
            'images' => $this->images($roomId),
            'future_reservation_summary' => $this->futureReservationSummary($roomId),
            'device_binding_summary' => $this->deviceBindings($roomId),
            'space_summary' => $this->spaceSummary($detail),
            'inspection_summary' => $this->inspection(['room_id' => $roomId]),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function roomTypes(array $filters = []): array
    {
        $query = DB::table('room_types')
            ->whereNull('deleted_at');

        if (isset($filters['store_id']) && $filters['store_id'] !== '') {
            $query->where('store_id', (int) $filters['store_id']);
        }

        $items = $query
            ->orderBy('store_id')
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'store_id' => (int) $row->store_id,
                'name' => (string) $row->name,
                'code' => $row->code,
                'business_type' => (string) $row->business_type,
                'size_type' => (string) $row->size_type,
                'description' => $row->description,
                'sort' => (int) $row->sort,
                'enabled_flag' => (bool) $row->enabled_flag,
                'display_meta' => $this->decodeJson($row->display_meta),
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => [
                'store_id' => isset($filters['store_id']) ? (int) $filters['store_id'] : null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function tags(array $filters = []): array
    {
        $query = DB::table('room_tags')
            ->whereNull('deleted_at');

        if (isset($filters['tag_group']) && $filters['tag_group'] !== '') {
            $query->where('tag_group', (string) $filters['tag_group']);
        }

        $items = $query
            ->orderBy('tag_group')
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'tag_group' => (string) $row->tag_group,
                'sort' => (int) $row->sort,
                'enabled_flag' => (bool) $row->enabled_flag,
                'display_meta' => $this->decodeJson($row->display_meta),
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function store(AdminRoomUpsertDto $dto): array
    {
        try {
            $roomId = DB::transaction(fn (): int => $this->roomCrudRepository->create($dto));
        } catch (InvalidArgumentException $exception) {
            throw $this->mapValidationException($exception);
        }

        return $this->show($roomId);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(int $roomId, AdminRoomUpsertDto $dto): array
    {
        try {
            DB::transaction(fn (): bool => (bool) $this->roomCrudRepository->update($roomId, $dto));
        } catch (InvalidArgumentException $exception) {
            throw $this->mapValidationException($exception);
        }

        return $this->show($roomId);
    }

    /**
     * @return array<string, mixed>
     */
    public function changeState(int $roomId, AdminRoomStateChangeDto $dto): array
    {
        $service = $this->roomRuntimeStateServiceFactory->make();

        $changed = DB::transaction(function () use ($service, $roomId, $dto): RoomStateChanged {
            return match ($dto->action) {
                'reservation_hold_activated' => $service->activateReservationHold(
                    roomId: $roomId,
                    currentOrderId: $dto->currentOrderId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'reservation_hold_released' => $service->releaseReservationHold(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'room_use_started' => $service->startUse(
                    roomId: $roomId,
                    currentOrderId: $dto->currentOrderId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'room_use_finished' => $service->finishUse(
                    roomId: $roomId,
                    currentOrderId: $dto->currentOrderId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'room_clean_started' => $service->startClean(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'room_clean_finished' => $service->finishClean(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    context: $this->stateContext($dto),
                ),
                'room_locked' => $service->lock(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                'room_unlocked' => $service->unlock(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                'room_marked_maintenance' => $service->markMaintenance(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                'room_maintenance_cleared' => $service->clearMaintenance(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                'room_disabled' => $service->disable(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                'room_enabled' => $service->enable(
                    roomId: $roomId,
                    expectedStateVersion: $dto->expectedStateVersion,
                    operatorType: $dto->operatorType,
                    operatorId: $dto->operatorId,
                    reason: $dto->reason,
                    context: $this->stateContext($dto),
                ),
                default => throw RoomAdminException::unsupportedStateAction($dto->action),
            };
        });

        return [
            'room_id' => $changed->roomId,
            'from_status' => $changed->fromStatus->value,
            'to_status' => $changed->toStatus->value,
            'action' => $changed->action,
            'action_type' => $changed->actionType->value,
            'operator_type' => $changed->operatorType,
            'operator_id' => $changed->operatorId,
            'source' => $changed->source,
            'trace_id' => $changed->traceId,
            'reason' => $changed->reason,
            'state_version' => $changed->stateVersion,
            'current_order_id' => $changed->currentOrderId,
            'occurred_at' => $changed->occurredAt?->format(DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stateLogs(int $roomId, int $limit = 20): array
    {
        $this->roomCrudRepository->assertRoomExists($roomId);

        return [
            'room_id' => $roomId,
            'items' => array_map(
                static fn (array $log): array => AdminRoomStateLogResource::make($log),
                $this->roomCrudRepository->listStateLogs($roomId, $limit)
            ),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function images(int $roomId): array
    {
        $this->roomCrudRepository->assertRoomExists($roomId);

        return DB::table('room_images')
            ->where('room_id', $roomId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'room_id' => (int) $row->room_id,
                'image_type' => (string) $row->image_type,
                'image_url' => (string) $row->image_url,
                'sort_order' => (int) $row->sort_order,
                'is_primary' => (bool) $row->is_primary,
                'meta' => $this->decodeJson($row->meta),
            ])
            ->values()
            ->all();
    }

    /**
     * @param list<array<string, mixed>> $images
     * @return list<array<string, mixed>>
     */
    public function updateImages(int $roomId, array $images): array
    {
        $this->roomCrudRepository->assertRoomExists($roomId);

        DB::transaction(function () use ($roomId, $images): void {
            DB::table('room_images')->where('room_id', $roomId)->delete();
            $now = now();
            $rows = [];

            foreach ($images as $index => $image) {
                $rows[] = [
                    'room_id' => $roomId,
                    'image_type' => (string) ($image['image_type'] ?? 'gallery'),
                    'image_url' => (string) $image['image_url'],
                    'sort_order' => (int) ($image['sort_order'] ?? $index),
                    'is_primary' => (bool) ($image['is_primary'] ?? false),
                    'meta' => isset($image['meta']) ? $this->encodeJson($image['meta']) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            if ($rows !== []) {
                DB::table('room_images')->insert($rows);
            }
        });

        return $this->images($roomId);
    }

    /**
     * @return array<string, mixed>
     */
    public function deviceBindings(int $roomId): array
    {
        $this->roomCrudRepository->assertRoomExists($roomId);

        $items = DB::table('device_binds')
            ->join('devices', 'devices.id', '=', 'device_binds.device_id')
            ->where('device_binds.room_id', $roomId)
            ->where('device_binds.active_flag', 1)
            ->select([
                'device_binds.id as binding_id',
                'device_binds.device_id',
                'device_binds.binding_type',
                'device_binds.store_id',
                'device_binds.room_id',
                'device_binds.public_area_code',
                'device_binds.bound_at',
                'device_binds.metadata as binding_metadata',
                'devices.device_no',
                'devices.name',
                'devices.device_kind',
                'devices.device_type',
                'devices.device_type_code',
                'devices.status',
                'devices.online_status',
            ])
            ->orderBy('devices.device_type_code')
            ->orderBy('devices.id')
            ->get()
            ->map(fn (object $row): array => [
                'binding_id' => (int) $row->binding_id,
                'device_id' => (int) $row->device_id,
                'binding_type' => (string) $row->binding_type,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'public_area_code' => $row->public_area_code,
                'bound_at' => $row->bound_at,
                'metadata' => $this->decodeJson($row->binding_metadata),
                'device_no' => (string) $row->device_no,
                'name' => (string) $row->name,
                'device_kind' => (string) $row->device_kind,
                'device_type' => (string) $row->device_type,
                'device_type_code' => (string) $row->device_type_code,
                'status' => (string) $row->status,
                'online_status' => (string) $row->online_status,
            ])
            ->values()
            ->all();

        return [
            'room_id' => $roomId,
            'total' => count($items),
            'online_count' => count(array_filter($items, static fn (array $item): bool => $item['online_status'] === 'online')),
            'offline_count' => count(array_filter($items, static fn (array $item): bool => $item['online_status'] === 'offline')),
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bindDevice(int $roomId, array $payload): array
    {
        $room = $this->roomCrudRepository->findDetail($roomId);
        if ($room === null) {
            throw RoomAdminException::roomNotFound($roomId);
        }

        $device = DB::table('devices')
            ->where('id', (int) $payload['device_id'])
            ->first();
        if ($device === null) {
            throw new InvalidArgumentException('Selected device does not exist.');
        }

        if ((int) $device->store_id !== (int) $room['store_id']) {
            throw new InvalidArgumentException('Device and room must belong to the same store.');
        }

        DB::transaction(function () use ($roomId, $room, $payload): void {
            $deviceId = (int) $payload['device_id'];
            DB::table('device_binds')
                ->where('device_id', $deviceId)
                ->where('binding_type', 'room')
                ->where('active_flag', 1)
                ->update([
                    'active_flag' => 0,
                    'unbound_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('device_binds')->insert([
                'device_id' => $deviceId,
                'binding_type' => 'room',
                'store_id' => (int) $room['store_id'],
                'room_id' => $roomId,
                'public_area_code' => null,
                'active_flag' => 1,
                'bound_at' => now(),
                'unbound_at' => null,
                'metadata' => $this->encodeJson($payload['metadata'] ?? []),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return $this->deviceBindings($roomId);
    }

    /**
     * @return array<string, mixed>
     */
    public function unbindDevice(int $roomId, int $deviceId): array
    {
        $this->roomCrudRepository->assertRoomExists($roomId);

        DB::table('device_binds')
            ->where('room_id', $roomId)
            ->where('device_id', $deviceId)
            ->where('binding_type', 'room')
            ->where('active_flag', 1)
            ->update([
                'active_flag' => 0,
                'unbound_at' => now(),
                'updated_at' => now(),
            ]);

        return $this->deviceBindings($roomId);
    }

    /**
     * @return array<string, mixed>
     */
    public function bindingCheck(int $roomId): array
    {
        $bindings = $this->deviceBindings($roomId);
        $items = [];

        if ($bindings['total'] === 0) {
            $items[] = [
                'code' => 'no_device_bound',
                'level' => 'warning',
                'message' => '当前房间未绑定设备。',
            ];
        }

        if ($bindings['offline_count'] > 0) {
            $items[] = [
                'code' => 'offline_device_bound',
                'level' => 'warning',
                'message' => '当前房间存在离线设备。',
            ];
        }

        return [
            'room_id' => $roomId,
            'status' => $items === [] ? 'pass' : 'warning',
            'items' => $items,
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function inspection(array $filters = []): array
    {
        $query = DB::table('rooms')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->leftJoin('device_binds', function ($join): void {
                $join->on('device_binds.room_id', '=', 'rooms.id')
                    ->where('device_binds.active_flag', '=', 1);
            })
            ->leftJoin('devices', 'devices.id', '=', 'device_binds.device_id')
            ->whereNull('rooms.deleted_at');

        if (isset($filters['store_id']) && $filters['store_id'] !== '') {
            $query->where('rooms.store_id', (int) $filters['store_id']);
        }

        if (isset($filters['room_id']) && $filters['room_id'] !== '') {
            $query->where('rooms.id', (int) $filters['room_id']);
        }

        $rows = $query
            ->groupBy('rooms.id', 'rooms.store_id', 'rooms.name', 'room_status_projections.current_state')
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.name',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                DB::raw('COUNT(device_binds.id) as device_count'),
                DB::raw("SUM(CASE WHEN devices.online_status = 'offline' THEN 1 ELSE 0 END) as offline_device_count"),
            ])
            ->orderByDesc('offline_device_count')
            ->orderBy('rooms.id')
            ->get();

        $items = $rows
            ->map(function (object $row): array {
                $issues = [];
                if ((int) $row->device_count === 0) {
                    $issues[] = 'no_device_bound';
                }
                if ((int) $row->offline_device_count > 0) {
                    $issues[] = 'offline_device_bound';
                }

                return [
                    'room_id' => (int) $row->id,
                    'store_id' => (int) $row->store_id,
                    'room_name' => (string) $row->name,
                    'current_state' => (string) $row->current_state,
                    'device_count' => (int) $row->device_count,
                    'offline_device_count' => (int) $row->offline_device_count,
                    'issue_codes' => $issues,
                    'level' => $issues === [] ? 'normal' : 'warning',
                ];
            })
            ->filter(static fn (array $item): bool => $item['issue_codes'] !== [] || isset($filters['room_id']))
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'checked_at' => now()->toDateTimeString(),
            'filters' => [
                'store_id' => isset($filters['store_id']) ? (int) $filters['store_id'] : null,
                'room_id' => isset($filters['room_id']) ? (int) $filters['room_id'] : null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $room
     * @return array<string, mixed>
     */
    private function normalizeRoomRow(array $room): array
    {
        $room['display_meta'] = is_string($room['display_meta'] ?? null)
            ? json_decode((string) $room['display_meta'], true, 512, JSON_THROW_ON_ERROR)
            : $room['display_meta'];
        $room['decision_meta'] = is_string($room['decision_meta'] ?? null)
            ? json_decode((string) $room['decision_meta'], true, 512, JSON_THROW_ON_ERROR)
            : $room['decision_meta'];

        return $room;
    }

    /**
     * @return array<string, mixed>
     */
    private function futureReservationSummary(int $roomId): array
    {
        $tables = ['reservations', 'bookings', 'orders'];
        foreach ($tables as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            $query = DB::table($table)
                ->where('room_id', $roomId);

            if (DB::getSchemaBuilder()->hasColumn($table, 'start_at')) {
                $query->where('start_at', '>=', now());
            } elseif (DB::getSchemaBuilder()->hasColumn($table, 'reserve_start_at')) {
                $query->where('reserve_start_at', '>=', now());
            } elseif (DB::getSchemaBuilder()->hasColumn($table, 'created_at')) {
                $query->where('created_at', '>=', now()->startOfDay());
            }

            if (DB::getSchemaBuilder()->hasColumn($table, 'status')) {
                $query->whereNotIn('status', ['cancelled', 'canceled', 'completed', 'finished', 'refunded']);
            }

            $count = (int) (clone $query)->count();
            $next = (clone $query)->orderBy('id')->first();

            return [
                'source_table' => $table,
                'future_count' => $count,
                'has_future_reservation' => $count > 0,
                'next_item' => $next ? (array) $next : null,
            ];
        }

        return [
            'source_table' => null,
            'future_count' => 0,
            'has_future_reservation' => false,
            'next_item' => null,
        ];
    }

    /**
     * @param array<string, mixed> $room
     * @return array<string, mixed>
     */
    private function spaceSummary(array $room): array
    {
        $displayMeta = is_array($room['display_meta'] ?? null) ? $room['display_meta'] : [];
        $decisionMeta = is_array($room['decision_meta'] ?? null) ? $room['decision_meta'] : [];

        return [
            'space_type' => (string) ($displayMeta['space_type'] ?? 'room'),
            'public_area_code' => $displayMeta['public_area_code'] ?? null,
            'floor' => $displayMeta['floor'] ?? null,
            'area_label' => $displayMeta['area_label'] ?? null,
            'is_public_area' => (bool) ($displayMeta['is_public_area'] ?? false),
            'reservation_notice' => $decisionMeta['reservation_notice'] ?? null,
        ];
    }

    private function mapValidationException(InvalidArgumentException $exception): InvalidArgumentException
    {
        return new InvalidArgumentException($exception->getMessage(), previous: $exception);
    }

    /**
     * @return array<string, mixed>
     */
    private function stateContext(AdminRoomStateChangeDto $dto): array
    {
        return $dto->traceId !== null
            ? ($dto->context + ['trace_id' => $dto->traceId])
            : $dto->context;
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}
