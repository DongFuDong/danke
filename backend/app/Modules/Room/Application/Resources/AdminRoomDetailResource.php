<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Resources;

final class AdminRoomDetailResource
{
    /**
     * @param array<string, mixed> $room
     * @param list<array<string, mixed>> $tags
     * @param list<array<string, mixed>> $recentStateLogs
     * @return array<string, mixed>
     */
    public static function make(array $room, array $tags, array $recentStateLogs): array
    {
        return [
            'id' => (int) $room['id'],
            'store_id' => (int) $room['store_id'],
            'room_type' => [
                'id' => (int) $room['room_type_id'],
                'name' => $room['room_type_name'],
                'business_type' => $room['business_type'],
                'size_type' => $room['size_type'],
            ],
            'name' => (string) $room['name'],
            'code' => (string) $room['code'],
            'capacity' => (int) $room['capacity'],
            'status' => (string) $room['status'],
            'enabled_flag' => (bool) $room['enabled_flag'],
            'sort' => (int) $room['sort'],
            'legacy_carport_id' => $room['legacy_carport_id'] !== null ? (int) $room['legacy_carport_id'] : null,
            'display_meta' => $room['display_meta'],
            'decision_meta' => $room['decision_meta'],
            'tags' => $tags,
            'current_state' => [
                'status' => (string) $room['current_state'],
                'state_version' => (int) $room['state_version'],
                'current_order_id' => $room['current_order_id'] !== null ? (int) $room['current_order_id'] : null,
                'last_action' => $room['last_action'],
                'last_changed_at' => $room['last_changed_at'],
            ],
            'recent_state_logs' => array_map(
                static fn (array $log): array => AdminRoomStateLogResource::make($log),
                $recentStateLogs
            ),
        ];
    }
}
