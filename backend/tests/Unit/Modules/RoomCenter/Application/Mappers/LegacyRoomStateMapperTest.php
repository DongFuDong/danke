<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RoomCenter\Application\Mappers;

use App\Modules\RoomCenter\Application\Mappers\LegacyRoomStateMapper;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class LegacyRoomStateMapperTest extends TestCase
{
    #[DataProvider('legacyStatusProvider')]
    public function test_mapper_covers_legacy_status_codes_zero_to_six(int $legacyStatus, RoomState $expected): void
    {
        $mapper = new LegacyRoomStateMapper();

        $mapped = $mapper->map([
            'status' => $legacyStatus,
            'state' => 0,
            'orders_id' => $legacyStatus === 1 ? 123 : 0,
        ]);

        $this->assertSame($expected, $mapped['state']);
    }

    public function test_mapper_can_infer_runtime_state_from_auxiliary_fields_when_status_is_missing(): void
    {
        $mapper = new LegacyRoomStateMapper();

        $mapped = $mapper->map([
            'status' => null,
            'state' => 1,
            'orders_id' => 456,
        ]);

        $this->assertSame(RoomState::IN_USE, $mapped['state']);
        $this->assertSame(456, $mapped['current_order_id']);
    }

    /**
     * @return array<string, array{0: int, 1: RoomState}>
     */
    public static function legacyStatusProvider(): array
    {
        return [
            'idle' => [0, RoomState::IDLE],
            'in_use' => [1, RoomState::IN_USE],
            'maintenance' => [2, RoomState::MAINTENANCE],
            'renovation' => [3, RoomState::RENOVATION],
            'locked' => [4, RoomState::LOCKED],
            'cleaning' => [5, RoomState::CLEANING],
            'wait_clean' => [6, RoomState::WAIT_CLEAN],
        ];
    }
}
