<?php

declare(strict_types=1);

namespace App\Modules\Room\Infrastructure\Repositories;

use App\Modules\Room\Application\Resources\AdminRoomListItemResource;
use App\Modules\Room\Domain\DTO\AdminRoomUpsertDto;
use App\Modules\Room\Domain\DTO\ReservableRoomQueryDto;
use App\Modules\Room\Domain\Exceptions\RoomAdminException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DbRoomCrudRepository
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        $query = $this->baseRoomQuery();
        $this->applyRoomFilters($query, $filters);

        $items = $query
            ->orderBy('rooms.sort')
            ->orderBy('rooms.id')
            ->get()
            ->map(static fn (object $row): array => AdminRoomListItemResource::make((array) $row))
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => [
                'store_id' => isset($filters['store_id']) ? (int) $filters['store_id'] : null,
                'room_type_id' => isset($filters['room_type_id']) ? (int) $filters['room_type_id'] : null,
                'current_state' => isset($filters['current_state']) ? (string) $filters['current_state'] : null,
                'enabled_flag' => array_key_exists('enabled_flag', $filters) ? (bool) $filters['enabled_flag'] : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetail(int $roomId): ?array
    {
        $row = $this->baseRoomQuery()
            ->where('rooms.id', $roomId)
            ->first();

        return $row ? (array) $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findTagsByRoomId(int $roomId): array
    {
        return DB::table('room_tag_relations')
            ->join('room_tags', 'room_tags.id', '=', 'room_tag_relations.room_tag_id')
            ->where('room_tag_relations.room_id', $roomId)
            ->whereNull('room_tags.deleted_at')
            ->orderBy('room_tag_relations.sort')
            ->orderBy('room_tags.id')
            ->get([
                'room_tags.id',
                'room_tags.code',
                'room_tags.name',
                'room_tags.tag_group',
                'room_tags.enabled_flag',
                'room_tag_relations.sort as relation_sort',
            ])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'tag_group' => (string) $row->tag_group,
                'enabled_flag' => (bool) $row->enabled_flag,
                'sort' => (int) $row->relation_sort,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listStateLogs(int $roomId, int $limit = 20): array
    {
        return DB::table('room_state_logs')
            ->where('room_id', $roomId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'room_id' => (int) $row->room_id,
                'store_id' => (int) $row->store_id,
                'from_status' => (string) $row->from_status,
                'to_status' => (string) $row->to_status,
                'action' => (string) $row->action,
                'action_type' => (string) $row->action_type,
                'reason' => $row->reason,
                'operator_type' => (string) $row->operator_type,
                'operator_id' => $row->operator_id !== null ? (int) $row->operator_id : null,
                'source' => (string) $row->source,
                'trace_id' => $row->trace_id,
                'current_order_id' => $row->current_order_id !== null ? (int) $row->current_order_id : null,
                'state_version' => (int) $row->state_version,
                'occurred_at' => $row->occurred_at,
            ])
            ->all();
    }

    public function create(AdminRoomUpsertDto $dto): int
    {
        $this->assertRoomTypeExists($dto->roomTypeId);
        $this->assertTagIdsExist($dto->tagIds);
        $this->assertUniqueCode($dto->code);
        $this->assertUniqueStoreName($dto->storeId, $dto->name);

        $roomId = (int) DB::table('rooms')->insertGetId([
            'legacy_carport_id' => $dto->legacyCarportId,
            'store_id' => $dto->storeId,
            'room_type_id' => $dto->roomTypeId,
            'name' => $dto->name,
            'code' => $dto->code,
            'capacity' => $dto->capacity,
            'status' => $dto->status,
            'sort' => $dto->sort,
            'enabled_flag' => $dto->enabledFlag ? 1 : 0,
            'display_meta' => $dto->displayMeta !== null ? json_encode($dto->displayMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'decision_meta' => $dto->decisionMeta !== null ? json_encode($dto->decisionMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->syncTagRelations($roomId, $dto->tagIds);

        return $roomId;
    }

    public function update(int $roomId, AdminRoomUpsertDto $dto): void
    {
        $this->assertRoomExists($roomId);
        $this->assertRoomTypeExists($dto->roomTypeId);
        $this->assertTagIdsExist($dto->tagIds);
        $this->assertUniqueCode($dto->code, $roomId);
        $this->assertUniqueStoreName($dto->storeId, $dto->name, $roomId);

        DB::table('rooms')
            ->where('id', $roomId)
            ->update([
                'legacy_carport_id' => $dto->legacyCarportId,
                'store_id' => $dto->storeId,
                'room_type_id' => $dto->roomTypeId,
                'name' => $dto->name,
                'code' => $dto->code,
                'capacity' => $dto->capacity,
                'status' => $dto->status,
                'sort' => $dto->sort,
                'enabled_flag' => $dto->enabledFlag ? 1 : 0,
                'display_meta' => $dto->displayMeta !== null ? json_encode($dto->displayMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'decision_meta' => $dto->decisionMeta !== null ? json_encode($dto->decisionMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'updated_at' => now(),
            ]);

        $this->syncTagRelations($roomId, $dto->tagIds);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listReservableRooms(ReservableRoomQueryDto $dto): array
    {
        $query = $this->baseRoomQuery()
            ->where('rooms.store_id', $dto->storeId)
            ->where('rooms.enabled_flag', 1)
            ->whereIn(DB::raw("COALESCE(room_status_projections.current_state, 'IDLE')"), $dto->states);

        if ($dto->roomTypeId !== null) {
            $query->where('rooms.room_type_id', $dto->roomTypeId);
        }

        return $query
            ->orderBy('rooms.sort')
            ->orderBy('rooms.id')
            ->get()
            ->map(static fn (object $row): array => [
                'room_id' => (int) $row->id,
                'store_id' => (int) $row->store_id,
                'room_type_id' => (int) $row->room_type_id,
                'name' => (string) $row->name,
                'code' => (string) $row->code,
                'current_state' => (string) $row->current_state,
                'enabled_flag' => (bool) $row->enabled_flag,
            ])
            ->all();
    }

    public function assertRoomExists(int $roomId): void
    {
        $exists = DB::table('rooms')
            ->where('id', $roomId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            throw RoomAdminException::roomNotFound($roomId);
        }
    }

    private function syncTagRelations(int $roomId, array $tagIds): void
    {
        DB::table('room_tag_relations')->where('room_id', $roomId)->delete();

        if ($tagIds === []) {
            return;
        }

        $rows = [];

        foreach (array_values($tagIds) as $index => $tagId) {
            $rows[] = [
                'room_id' => $roomId,
                'room_tag_id' => (int) $tagId,
                'sort' => $index,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('room_tag_relations')->insert($rows);
    }

    private function assertRoomTypeExists(int $roomTypeId): void
    {
        $exists = DB::table('room_types')
            ->where('id', $roomTypeId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            throw new \InvalidArgumentException('Selected room type does not exist.');
        }
    }

    /**
     * @param list<int> $tagIds
     */
    private function assertTagIdsExist(array $tagIds): void
    {
        if ($tagIds === []) {
            return;
        }

        $count = DB::table('room_tags')
            ->whereIn('id', $tagIds)
            ->whereNull('deleted_at')
            ->count();

        if ($count !== count(array_unique($tagIds))) {
            throw new \InvalidArgumentException('Selected room tags are invalid.');
        }
    }

    private function assertUniqueCode(string $code, ?int $ignoreRoomId = null): void
    {
        $query = DB::table('rooms')
            ->where('code', $code)
            ->whereNull('deleted_at');

        if ($ignoreRoomId !== null) {
            $query->where('id', '!=', $ignoreRoomId);
        }

        if ($query->exists()) {
            throw new \InvalidArgumentException('Room code must be unique.');
        }
    }

    private function assertUniqueStoreName(int $storeId, string $name, ?int $ignoreRoomId = null): void
    {
        $query = DB::table('rooms')
            ->where('store_id', $storeId)
            ->where('name', $name)
            ->whereNull('deleted_at');

        if ($ignoreRoomId !== null) {
            $query->where('id', '!=', $ignoreRoomId);
        }

        if ($query->exists()) {
            throw new \InvalidArgumentException('Room name must be unique within the store.');
        }
    }

    private function baseRoomQuery(): Builder
    {
        return DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->whereNull('rooms.deleted_at')
            ->where(function (Builder $query): void {
                $query->whereNull('room_types.deleted_at')
                    ->orWhereNull('room_types.id');
            })
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.legacy_carport_id',
                'rooms.name',
                'rooms.code',
                'rooms.capacity',
                'rooms.status',
                'rooms.sort',
                'rooms.enabled_flag',
                'rooms.display_meta',
                'rooms.decision_meta',
                'room_types.name as room_type_name',
                'room_types.business_type',
                'room_types.size_type',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                DB::raw('COALESCE(room_status_projections.state_version, 0) as state_version'),
                'room_status_projections.current_order_id',
                'room_status_projections.last_action',
                'room_status_projections.last_changed_at',
            ]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyRoomFilters(Builder $query, array $filters): void
    {
        if (isset($filters['store_id']) && $filters['store_id'] !== '') {
            $query->where('rooms.store_id', (int) $filters['store_id']);
        }

        if (isset($filters['room_type_id']) && $filters['room_type_id'] !== '') {
            $query->where('rooms.room_type_id', (int) $filters['room_type_id']);
        }

        if (isset($filters['current_state']) && $filters['current_state'] !== '') {
            $query->where(DB::raw("COALESCE(room_status_projections.current_state, 'IDLE')"), (string) $filters['current_state']);
        }

        if (array_key_exists('enabled_flag', $filters) && $filters['enabled_flag'] !== '') {
            $query->where('rooms.enabled_flag', (bool) $filters['enabled_flag'] ? 1 : 0);
        }
    }
}
