<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Order\Domain\StateMachines;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Exceptions\OrderStateTransitionException;
use App\Modules\Order\Domain\StateMachines\OrderStateMachine;
use PHPUnit\Framework\TestCase;

class OrderStateMachineTest extends TestCase
{
    public function test_order_state_machine_supports_defined_transition(): void
    {
        $stateMachine = new OrderStateMachine();

        $log = $stateMachine->transition(
            OrderStateMachine::STATE_CREATED,
            OrderStateMachine::STATE_PENDING_PAYMENT,
            'order_created'
        );

        $this->assertSame(OrderStateMachine::class, $log->machine);
        $this->assertSame(OrderStateMachine::STATE_CREATED, $log->fromState);
        $this->assertSame(OrderStateMachine::STATE_PENDING_PAYMENT, $log->toState);
        $this->assertSame('order_created', $log->reason);
    }

    public function test_order_state_machine_rejects_illegal_transition(): void
    {
        $stateMachine = new OrderStateMachine();

        $this->expectException(OrderStateTransitionException::class);
        $this->expectExceptionMessage(
            sprintf(
                '[%s] Invalid order state transition from "%s" to "%s" for action "%s".',
                OrderStateMachine::class,
                OrderStateMachine::STATE_COMPLETED,
                OrderStateMachine::STATE_IN_USE,
                'reopen_order'
            )
        );

        $stateMachine->transition(
            OrderStateMachine::STATE_COMPLETED,
            OrderStateMachine::STATE_IN_USE,
            'reopen_order'
        );
    }

    public function test_wait_final_payment_can_enter_refunding_flow(): void
    {
        $stateMachine = new OrderStateMachine();

        $log = $stateMachine->transition(
            OrderStatus::WAIT_FINAL_PAYMENT->value,
            OrderStatus::REFUNDING->value,
            'request_refund'
        );

        $this->assertSame(OrderStatus::WAIT_FINAL_PAYMENT->value, $log->fromState);
        $this->assertSame(OrderStatus::REFUNDING->value, $log->toState);
    }

    public function test_paid_order_can_enter_refunding_flow(): void
    {
        $stateMachine = new OrderStateMachine();

        $log = $stateMachine->transition(
            OrderStatus::PAID->value,
            OrderStatus::REFUNDING->value,
            'request_refund'
        );

        $this->assertSame(OrderStatus::PAID->value, $log->fromState);
        $this->assertSame(OrderStatus::REFUNDING->value, $log->toState);
    }
}
