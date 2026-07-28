<?php

declare(strict_types=1);

namespace App\Modules\Room\Infrastructure\Repositories;

use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class DbRoomStatusProjectionRepository implements RoomStatusProjectionRepository
{
    public function findByRoomId(int $roomId): ?RoomStatusProjection
    {
        $row = DB::table('room_status_projections')->where('room_id', $roomId)->first();

        return $row ? $this->mapProjection($row) : null;
    }

    public function findForUpdate(int $roomId): ?RoomStatusProjection
    {
        $row = DB::table('room_status_projections')
            ->where('room_id', $roomId)
            ->lockForUpdate()
            ->first();

        return $row ? $this->mapProjection($row) : null;
    }

    public function save(RoomStatusProjection $projection): RoomStatusProjection
    {
        DB::table('room_status_projections')->updateOrInsert(
            ['room_id' => $projection->roomId],
            [
                'store_id' => $projection->storeId,
                'current_state' => $projection->currentState->value,
                'current_order_id' => $projection->currentOrderId,
                'state_version' => $projection->stateVersion,
                'last_action' => $projection->lastAction,
                'source' => $projection->source,
                'last_operator_type' => $projection->lastOperatorType,
                'last_operator_id' => $projection->lastOperatorId,
                'last_changed_at' => $projection->lastChangedAt?->format('Y-m-d H:i:s'),
                'meta' => $projection->meta !== null ? json_encode($projection->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return $this->findByRoomId($projection->roomId) ?? $projection;
    }

    public function search(array $filters = []): array
    {
        $query = DB::table('room_status_projections');

        if (isset($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (isset($filters['current_state'])) {
            $query->where('current_state', (string) $filters['current_state']);
        }

        return $query
            ->orderBy('room_id')
            ->get()
            ->map(fn (object $row): RoomStatusProjection => $this->mapProjection($row))
            ->all();
    }

    private function mapProjection(object $row): RoomStatusProjection
    {
        return new RoomStatusProjection(
            roomId: (int) $row->room_id,
            storeId: (int) $row->store_id,
            currentState: RoomState::from((string) $row->current_state),
            currentOrderId: $row->current_order_id !== null ? (int) $row->current_order_id : null,
            stateVersion: (int) $row->state_version,
            lastAction: $row->last_action !== null ? (string) $row->last_action : null,
            source: (string) ($row->source ?? 'room_state_projection'),
            lastOperatorType: $row->last_operator_type !== null ? (string) $row->last_operator_type : null,
            lastOperatorId: $row->last_operator_id !== null ? (int) $row->last_operator_id : null,
            lastChangedAt: $row->last_changed_at !== null ? new DateTimeImmutable((string) $row->last_changed_at) : null,
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }
}
