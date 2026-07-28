<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Resources;

final class AdminRoomListItemResource
{
    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function make(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'store_id' => (int) $row['store_id'],
            'room_type' => [
                'id' => (int) $row['room_type_id'],
                'name' => $row['room_type_name'],
                'business_type' => $row['business_type'],
                'size_type' => $row['size_type'],
            ],
            'name' => (string) $row['name'],
            'code' => (string) $row['code'],
            'capacity' => (int) $row['capacity'],
            'status' => (string) $row['status'],
            'enabled_flag' => (bool) $row['enabled_flag'],
            'sort' => (int) $row['sort'],
            'current_state' => [
                'status' => (string) $row['current_state'],
                'state_version' => (int) $row['state_version'],
                'last_action' => $row['last_action'],
                'last_changed_at' => $row['last_changed_at'],
            ],
        ];
    }
}
