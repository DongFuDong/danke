<?php

declare(strict_types=1);

namespace App\Modules\Room\Infrastructure\Repositories;

use App\Modules\RoomCenter\Domain\Contracts\RoomStateLogRepository;
use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class DbRoomStateLogRepository implements RoomStateLogRepository
{
    public function append(RoomStateLog $log): RoomStateLog
    {
        $id = (int) DB::table('room_state_logs')->insertGetId([
            'room_id' => $log->roomId,
            'store_id' => $log->storeId,
            'from_status' => $log->fromStatus->value,
            'to_status' => $log->toStatus->value,
            'action' => $log->action,
            'action_type' => $log->actionType->value,
            'reason' => $log->reason,
            'current_order_id' => $log->currentOrderId,
            'state_version' => $log->stateVersion,
            'operator_type' => $log->operatorType,
            'operator_id' => $log->operatorId,
            'source' => $log->source,
            'trace_id' => $log->traceId,
            'context' => ! empty($log->context) ? json_encode($log->context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'occurred_at' => $log->occurredAt?->format('Y-m-d H:i:s') ?? now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $record = DB::table('room_state_logs')->where('id', $id)->first();

        return $record ? $this->mapLog($record) : $log;
    }

    public function listByRoomId(int $roomId): array
    {
        return DB::table('room_state_logs')
            ->where('room_id', $roomId)
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): RoomStateLog => $this->mapLog($row))
            ->all();
    }

    private function mapLog(object $row): RoomStateLog
    {
        return new RoomStateLog(
            id: (int) $row->id,
            roomId: (int) $row->room_id,
            storeId: (int) $row->store_id,
            fromStatus: RoomState::from((string) $row->from_status),
            toStatus: RoomState::from((string) $row->to_status),
            action: (string) $row->action,
            actionType: RoomStateActionType::from((string) $row->action_type),
            currentOrderId: $row->current_order_id !== null ? (int) $row->current_order_id : null,
            stateVersion: (int) $row->state_version,
            operatorType: (string) $row->operator_type,
            operatorId: $row->operator_id !== null ? (int) $row->operator_id : null,
            source: (string) $row->source,
            traceId: $row->trace_id !== null ? (string) $row->trace_id : null,
            reason: $row->reason !== null ? (string) $row->reason : null,
            occurredAt: $row->occurred_at !== null ? new DateTimeImmutable((string) $row->occurred_at) : null,
            context: is_string($row->context) ? json_decode($row->context, true, 512, JSON_THROW_ON_ERROR) : [],
        );
    }
}
