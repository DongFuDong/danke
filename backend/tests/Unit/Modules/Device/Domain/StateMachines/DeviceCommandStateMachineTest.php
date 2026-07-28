<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Domain\StateMachines;

use App\Modules\Device\Domain\StateMachines\DeviceCommandStateMachine;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;
use PHPUnit\Framework\TestCase;

class DeviceCommandStateMachineTest extends TestCase
{
    public function test_device_command_state_machine_supports_defined_transition(): void
    {
        $stateMachine = new DeviceCommandStateMachine();

        $log = $stateMachine->transition(
            DeviceCommandStateMachine::STATE_SENT,
            DeviceCommandStateMachine::STATE_ACKED,
            'ack_received'
        );

        $this->assertSame(DeviceCommandStateMachine::STATE_SENT, $log->fromState);
        $this->assertSame(DeviceCommandStateMachine::STATE_ACKED, $log->toState);
    }

    public function test_device_command_state_machine_rejects_illegal_transition(): void
    {
        $stateMachine = new DeviceCommandStateMachine();

        $this->expectException(InvalidStateTransitionException::class);
        $this->expectExceptionMessage(
            sprintf(
                '[%s] Invalid state transition from "%s" to "%s".',
                DeviceCommandStateMachine::class,
                DeviceCommandStateMachine::STATE_ACKED,
                DeviceCommandStateMachine::STATE_PENDING
            )
        );

        $stateMachine->transition(
            DeviceCommandStateMachine::STATE_ACKED,
            DeviceCommandStateMachine::STATE_PENDING,
            'retry_after_acked'
        );
    }
}
