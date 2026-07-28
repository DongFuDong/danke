<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\StateMachines;

use App\Modules\Room\Domain\StateMachines\RoomStateMachine;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use PHPUnit\Framework\TestCase;

class RoomStateMachineTest extends TestCase
{
    public function test_room_state_machine_supports_wait_use_and_in_use_system_transitions(): void
    {
        $stateMachine = new RoomStateMachine();

        $hold = $stateMachine->transition(
            RoomStateMachine::STATE_IDLE,
            RoomStateMachine::STATE_WAIT_USE,
            'reservation_hold_activated',
            ['action_type' => 'system']
        );

        $start = $stateMachine->transition(
            RoomStateMachine::STATE_WAIT_USE,
            RoomStateMachine::STATE_IN_USE,
            'room_use_started',
            ['action_type' => 'system']
        );

        $this->assertSame(RoomStateMachine::STATE_IDLE, $hold->fromState);
        $this->assertSame(RoomStateMachine::STATE_WAIT_USE, $hold->toState);
        $this->assertSame(RoomStateMachine::STATE_WAIT_USE, $start->fromState);
        $this->assertSame(RoomStateMachine::STATE_IN_USE, $start->toState);
    }

    public function test_room_state_machine_distinguishes_manual_actions(): void
    {
        $stateMachine = new RoomStateMachine();

        $log = $stateMachine->transition(
            RoomStateMachine::STATE_WAIT_CLEAN,
            RoomStateMachine::STATE_LOCKED,
            'room_locked',
            ['action_type' => 'manual']
        );

        $this->assertSame(RoomStateMachine::STATE_WAIT_CLEAN, $log->fromState);
        $this->assertSame(RoomStateMachine::STATE_LOCKED, $log->toState);
    }

    public function test_room_state_machine_rejects_illegal_transition(): void
    {
        $stateMachine = new RoomStateMachine();

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('Illegal room state transition');

        $stateMachine->transition(
            RoomStateMachine::STATE_CLEANING,
            RoomStateMachine::STATE_IN_USE,
            'room_use_started',
            ['action_type' => 'system']
        );
    }

    public function test_room_state_machine_rejects_wrong_action_type_for_same_status_pair(): void
    {
        $stateMachine = new RoomStateMachine();

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('reservation_hold_activated');

        $stateMachine->transition(
            RoomStateMachine::STATE_IDLE,
            RoomStateMachine::STATE_WAIT_USE,
            'reservation_hold_activated',
            ['action_type' => 'manual']
        );
    }
}
