<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Domain\StateMachines;

use App\Modules\Booking\Domain\Enums\BookingStatus;
use App\Modules\Booking\Domain\StateMachines\BookingStateMachine;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;
use PHPUnit\Framework\TestCase;

class BookingStateMachineTest extends TestCase
{
    public function test_booking_state_machine_exposes_all_enum_states(): void
    {
        $machine = new BookingStateMachine();

        $states = $machine->states();

        $this->assertContains(BookingStatus::WAIT_USE->value, $states);
        $this->assertContains(BookingStatus::IN_USE->value, $states);
        $this->assertContains(BookingStatus::COMPLETED->value, $states);
        $this->assertCount(count(BookingStatus::cases()), $states);
    }

    public function test_booking_state_machine_allows_expected_placeholder_transition(): void
    {
        $machine = new BookingStateMachine();

        $this->assertTrue(
            $machine->canTransition(
                BookingStatus::WAIT_USE->value,
                BookingStatus::IN_USE->value
            )
        );

        $transition = $machine->transition(
            BookingStatus::WAIT_USE->value,
            BookingStatus::IN_USE->value,
            'reservation started',
            ['reservation_no' => 'PB20260604001']
        );

        $this->assertSame(BookingStatus::WAIT_USE->value, $transition->fromState);
        $this->assertSame(BookingStatus::IN_USE->value, $transition->toState);
        $this->assertSame('reservation started', $transition->reason);
    }

    public function test_booking_state_machine_rejects_invalid_transition(): void
    {
        $machine = new BookingStateMachine();

        $this->expectException(InvalidStateTransitionException::class);
        $this->expectExceptionMessage('Invalid state transition');

        $machine->assertCanTransition(
            BookingStatus::COMPLETED->value,
            BookingStatus::PENDING_PAYMENT->value
        );
    }
}
