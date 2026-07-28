<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Mappers;

use App\Modules\RoomCenter\Domain\Enums\RoomState;

class LegacyRoomStateMapper
{
    /**
     * Legacy room runtime mapping notes:
     * - hy_carport.status = 0 -> IDLE
     * - hy_carport.status = 1 -> IN_USE
     * - hy_carport.status = 2 -> MAINTENANCE
     * - hy_carport.status = 3 -> DISABLED
     * - hy_carport.status = 4 -> LOCKED
     * - hy_carport.status = 5 -> CLEANING
     * - hy_carport.status = 6 -> WAIT_CLEAN
     * - hy_carport.state is only an auxiliary runtime flag in the old system and must not replace status semantics
     * - hy_carport.orders_id is preserved as current_order_id/current_order reference for projections
     * - WAIT_USE has no stable legacy status code, so it can only be inferred by explicit reservation workflows
     *
     * @param array<string, mixed> $legacyCarport
     * @return array{state: RoomState, current_order_id: ?int, legacy_status_code: ?int, legacy_state_code: ?int}
     */
    public function map(array $legacyCarport): array
    {
        $legacyStatus = $this->intOrNull($legacyCarport['status'] ?? null);
        $legacyState = $this->intOrNull($legacyCarport['state'] ?? null);
        $currentOrderId = $this->intOrNull($legacyCarport['orders_id'] ?? null);

        $state = match ($legacyStatus) {
            0 => RoomState::IDLE,
            1 => RoomState::IN_USE,
            2 => RoomState::MAINTENANCE,
            3 => RoomState::DISABLED,
            4 => RoomState::LOCKED,
            5 => RoomState::CLEANING,
            6 => RoomState::WAIT_CLEAN,
            default => $this->inferFromLegacyAuxiliaryState($legacyState, $currentOrderId),
        };

        return [
            'state' => $state,
            'current_order_id' => $currentOrderId,
            'legacy_status_code' => $legacyStatus,
            'legacy_state_code' => $legacyState,
        ];
    }

    private function inferFromLegacyAuxiliaryState(?int $legacyState, ?int $currentOrderId): RoomState
    {
        return match (true) {
            $legacyState === 1 && $currentOrderId !== null && $currentOrderId > 0 => RoomState::IN_USE,
            $legacyState === 2 => RoomState::WAIT_CLEAN,
            default => RoomState::IDLE,
        };
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
