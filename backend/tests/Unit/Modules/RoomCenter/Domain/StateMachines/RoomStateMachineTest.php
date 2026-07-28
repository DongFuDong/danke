<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RoomCenter\Domain\StateMachines;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\StateMachines\RoomStateMachine;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;
use PHPUnit\Framework\TestCase;

class RoomStateMachineTest extends TestCase
{
    public function test_room_state_machine_supports_defined_transition(): void
    {
        $stateMachine = new RoomStateMachine();

        $log = $stateMachine->transition(
            RoomState::IDLE->value,
            RoomState::RESERVED->value,
            'reservation_hold_activated'
        );

        $this->assertSame(RoomState::IDLE->value, $log->fromState);
        $this->assertSame(RoomState::RESERVED->value, $log->toState);
    }

    public function test_room_state_machine_rejects_illegal_transition(): void
    {
        $stateMachine = new RoomStateMachine();

        $this->expectException(InvalidStateTransitionException::class);

        $stateMachine->transition(
            RoomState::CLEANING->value,
            RoomState::RESERVED->value,
            'unexpected_reserve'
        );
    }
}
