<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\Entities;

use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use PHPUnit\Framework\TestCase;

class RoomStateLogTest extends TestCase
{
    public function test_log_can_be_created_from_state_changed_event(): void
    {
        $event = new RoomStateChanged(
            roomId: 10,
            storeId: 20,
            fromStatus: RoomState::IDLE,
            toStatus: RoomState::WAIT_USE,
            action: 'reservation_hold_activated',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: null,
            stateVersion: 1,
            operatorType: 'system',
            operatorId: null,
            source: 'reservation',
            traceId: 'trace-001',
            reason: 'auto hold',
            context: ['channel' => 'booking']
        );

        $log = RoomStateLog::fromEvent($event);

        $this->assertSame(RoomState::IDLE, $log->fromStatus);
        $this->assertSame(RoomState::WAIT_USE, $log->toStatus);
        $this->assertSame(RoomStateActionType::SYSTEM, $log->actionType);
        $this->assertSame('reservation', $log->source);
        $this->assertSame('trace-001', $log->traceId);
        $this->assertSame('auto hold', $log->reason);
    }
}
