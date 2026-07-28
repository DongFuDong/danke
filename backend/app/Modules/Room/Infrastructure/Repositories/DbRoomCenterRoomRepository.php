<?php

declare(strict_types=1);

namespace App\Modules\Room\Infrastructure\Repositories;

use App\Modules\RoomCenter\Domain\Contracts\RoomRepository;
use App\Modules\RoomCenter\Domain\Entities\Room;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DbRoomCenterRoomRepository implements RoomRepository
{
    public function findById(int $roomId): ?Room
    {
        $row = $this->baseQuery()
            ->where('rooms.id', $roomId)
            ->first();

        return $row ? $this->mapRoom($row) : null;
    }

    public function findByLegacyCarportId(int $legacyCarportId): ?Room
    {
        $row = $this->baseQuery()
            ->where('rooms.legacy_carport_id', $legacyCarportId)
            ->first();

        return $row ? $this->mapRoom($row) : null;
    }

    public function search(array $filters = []): array
    {
        $query = $this->baseQuery();

        if (isset($filters['store_id'])) {
            $query->where('rooms.store_id', (int) $filters['store_id']);
        }

        return $query
            ->orderBy('rooms.id')
            ->get()
            ->map(fn (object $row): Room => $this->mapRoom($row))
            ->all();
    }

    public function save(Room $room): Room
    {
        $payload = [
            'store_id' => $room->storeId,
            'room_type_id' => $room->roomTypeId,
            'name' => $room->name,
            'code' => $room->code,
            'capacity' => $room->capacity,
            'status' => $room->status,
            'sort' => $room->sort,
            'enabled_flag' => $room->enabledFlag ? 1 : 0,
            'legacy_carport_id' => $room->legacyCarportId,
            'display_meta' => $room->displayMeta !== null ? json_encode($room->displayMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'decision_meta' => $room->decisionMeta !== null ? json_encode($room->decisionMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'updated_at' => now(),
        ];

        if ($room->id === null) {
            $payload['created_at'] = now();
            $roomId = (int) DB::table('rooms')->insertGetId($payload);

            return $this->findById($roomId) ?? $room;
        }

        DB::table('rooms')->where('id', $room->id)->update($payload);

        return $this->findById($room->id) ?? $room;
    }

    private function mapRoom(object $row): Room
    {
        return new Room(
            id: (int) $row->id,
            storeId: (int) $row->store_id,
            roomTypeId: (int) $row->room_type_id,
            name: (string) $row->name,
            businessType: RoomType::from((string) ($row->business_type ?? RoomType::ENTERTAINMENT_SPACE->value)),
            status: (string) $row->status,
            legacyCarportId: $row->legacy_carport_id !== null ? (int) $row->legacy_carport_id : null,
            code: $row->code !== null ? (string) $row->code : null,
            capacity: (int) $row->capacity,
            sort: (int) $row->sort,
            enabledFlag: (bool) $row->enabled_flag,
            displayMeta: is_string($row->display_meta) ? json_decode($row->display_meta, true, 512, JSON_THROW_ON_ERROR) : null,
            decisionMeta: is_string($row->decision_meta) ? json_decode($row->decision_meta, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }

    private function baseQuery(): Builder
    {
        return DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->whereNull('rooms.deleted_at')
            ->where(function (Builder $query): void {
                $query->whereNull('room_types.deleted_at')
                    ->orWhereNull('room_types.id');
            })
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.name',
                'rooms.status',
                'rooms.legacy_carport_id',
                'rooms.code',
                'rooms.capacity',
                'rooms.sort',
                'rooms.enabled_flag',
                'rooms.display_meta',
                'rooms.decision_meta',
                'room_types.business_type',
            ]);
    }
}
