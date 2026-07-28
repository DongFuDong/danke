<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\StateMachine;

use App\Shared\Support\StateMachine\AbstractStateMachine;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;
use PHPUnit\Framework\TestCase;

class AbstractStateMachineTest extends TestCase
{
    public function test_transition_returns_log_dto(): void
    {
        $stateMachine = new FakeStateMachine();

        $log = $stateMachine->transition('DRAFT', 'ACTIVE', 'publish', ['actor' => 'tester']);

        $this->assertInstanceOf(StateTransitionLogDto::class, $log);
        $this->assertSame(FakeStateMachine::class, $log->machine);
        $this->assertSame('DRAFT', $log->fromState);
        $this->assertSame('ACTIVE', $log->toState);
        $this->assertSame('publish', $log->reason);
        $this->assertSame(['actor' => 'tester'], $log->context);
    }

    public function test_invalid_transition_throws_clear_exception(): void
    {
        $stateMachine = new FakeStateMachine();

        $this->expectException(InvalidStateTransitionException::class);
        $this->expectExceptionMessage(
            sprintf('[%s] Invalid state transition from "ACTIVE" to "DRAFT".', FakeStateMachine::class)
        );

        $stateMachine->transition('ACTIVE', 'DRAFT');
    }

    public function test_undefined_state_throws_clear_exception(): void
    {
        $stateMachine = new FakeStateMachine();

        $this->expectException(InvalidStateTransitionException::class);
        $this->expectExceptionMessage(
            sprintf('[%s] Undefined state "UNKNOWN".', FakeStateMachine::class)
        );

        $stateMachine->assertCanTransition('UNKNOWN', 'ACTIVE');
    }

    public function test_can_transition_returns_false_for_invalid_target(): void
    {
        $stateMachine = new FakeStateMachine();

        $this->assertTrue($stateMachine->canTransition('DRAFT', 'ACTIVE'));
        $this->assertFalse($stateMachine->canTransition('ACTIVE', 'DRAFT'));
        $this->assertFalse($stateMachine->canTransition('UNKNOWN', 'ACTIVE'));
    }
}

class FakeStateMachine extends AbstractStateMachine
{
    public function states(): array
    {
        return ['DRAFT', 'ACTIVE', 'ARCHIVED'];
    }

    public function transitions(): array
    {
        return [
            'DRAFT' => ['ACTIVE'],
            'ACTIVE' => ['ARCHIVED'],
            'ARCHIVED' => [],
        ];
    }
}
