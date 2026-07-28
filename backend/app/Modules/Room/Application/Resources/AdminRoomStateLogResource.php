<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Resources;

final class AdminRoomStateLogResource
{
    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function make(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'room_id' => (int) $row['room_id'],
            'store_id' => (int) $row['store_id'],
            'from_status' => (string) $row['from_status'],
            'to_status' => (string) $row['to_status'],
            'action' => (string) $row['action'],
            'action_type' => (string) $row['action_type'],
            'reason' => $row['reason'],
            'operator_type' => (string) $row['operator_type'],
            'operator_id' => $row['operator_id'] !== null ? (int) $row['operator_id'] : null,
            'source' => (string) $row['source'],
            'trace_id' => $row['trace_id'],
            'current_order_id' => $row['current_order_id'] !== null ? (int) $row['current_order_id'] : null,
            'state_version' => (int) $row['state_version'],
            'occurred_at' => $row['occurred_at'],
        ];
    }
}
