<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\Entities;

use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use PHPUnit\Framework\TestCase;

class RoomStatusProjectionTest extends TestCase
{
    public function test_projection_keeps_runtime_state_outside_room_master_data(): void
    {
        $projection = RoomStatusProjection::bootstrap(roomId: 1, storeId: 2);

        $event = new RoomStateChanged(
            roomId: 1,
            storeId: 2,
            fromStatus: RoomState::IDLE,
            toStatus: RoomState::IN_USE,
            action: 'room_use_started',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: 3001,
            stateVersion: 1,
            operatorType: 'system',
            operatorId: null,
            source: 'order',
            traceId: 'trace-order',
            reason: 'order started',
            context: ['order_no' => 'ORD-1']
        );

        $next = $projection->apply($event);

        $this->assertSame(RoomState::IN_USE, $next->currentState);
        $this->assertSame(3001, $next->currentOrderId);
        $this->assertSame('room_use_started', $next->lastAction);
        $this->assertSame('order', $next->source);
        $this->assertSame('IDLE', $next->meta['previous_status']);
        $this->assertSame('system', $next->meta['action_type']);
        $this->assertSame('trace-order', $next->meta['trace_id']);
    }
}
