<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\OrderCenter\Domain\StateMachines;

use App\Modules\OrderCenter\Domain\StateMachines\OrderStateMachine;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;
use PHPUnit\Framework\TestCase;

class OrderStateMachineTest extends TestCase
{
    public function test_order_state_machine_supports_defined_transition(): void
    {
        $stateMachine = new OrderStateMachine();

        $log = $stateMachine->transition(
            OrderStateMachine::STATE_CREATED,
            OrderStateMachine::STATE_PENDING_PAYMENT,
            'create_order'
        );

        $this->assertSame(OrderStateMachine::class, $log->machine);
        $this->assertSame(OrderStateMachine::STATE_CREATED, $log->fromState);
        $this->assertSame(OrderStateMachine::STATE_PENDING_PAYMENT, $log->toState);
    }

    public function test_order_state_machine_rejects_illegal_transition(): void
    {
        $stateMachine = new OrderStateMachine();

        $this->expectException(InvalidStateTransitionException::class);

        $stateMachine->transition(
            OrderStateMachine::STATE_COMPLETED,
            OrderStateMachine::STATE_IN_USE,
            'reopen_order'
        );
    }
}
