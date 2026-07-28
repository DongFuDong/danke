<?php

declare(strict_types=1);

namespace App\Modules\Order\Domain\StateMachines;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Exceptions\OrderStateTransitionException;
use App\Shared\Support\StateMachine\AbstractStateMachine;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;

class OrderStateMachine extends AbstractStateMachine
{
    public const STATE_CREATED = OrderStatus::CREATED->value;
    public const STATE_PENDING_PAYMENT = OrderStatus::PENDING_PAYMENT->value;
    public const STATE_PAID = OrderStatus::PAID->value;
    public const STATE_WAIT_USE = OrderStatus::WAIT_USE->value;
    public const STATE_IN_USE = OrderStatus::IN_USE->value;
    public const STATE_WAIT_FINAL_PAYMENT = OrderStatus::WAIT_FINAL_PAYMENT->value;
    public const STATE_COMPLETING = OrderStatus::COMPLETING->value;
    public const STATE_COMPLETED = OrderStatus::COMPLETED->value;
    public const STATE_CANCELLED = OrderStatus::CANCELLED->value;
    public const STATE_REFUNDING = OrderStatus::REFUNDING->value;
    public const STATE_REFUNDED = OrderStatus::REFUNDED->value;
    public const STATE_EXCEPTION = OrderStatus::EXCEPTION->value;

    /**
     * @return list<string>
     */
    public function states(): array
    {
        return OrderStatus::values();
    }

    /**
     * @return array<string, list<string>>
     */
    public function transitions(): array
    {
        return [
            self::STATE_CREATED => [
                self::STATE_PENDING_PAYMENT,
                self::STATE_PAID,
                self::STATE_CANCELLED,
                self::STATE_EXCEPTION,
            ],
            self::STATE_PENDING_PAYMENT => [
                self::STATE_PAID,
                self::STATE_CANCELLED,
                self::STATE_EXCEPTION,
            ],
            self::STATE_PAID => [
                self::STATE_WAIT_USE,
                self::STATE_IN_USE,
                self::STATE_CANCELLED,
                self::STATE_REFUNDING,
                self::STATE_EXCEPTION,
            ],
            self::STATE_WAIT_USE => [
                self::STATE_IN_USE,
                self::STATE_CANCELLED,
                self::STATE_EXCEPTION,
            ],
            self::STATE_IN_USE => [
                self::STATE_WAIT_USE,
                self::STATE_WAIT_FINAL_PAYMENT,
                self::STATE_COMPLETING,
                self::STATE_REFUNDING,
                self::STATE_EXCEPTION,
            ],
            self::STATE_WAIT_FINAL_PAYMENT => [
                self::STATE_COMPLETED,
                self::STATE_COMPLETING,
                self::STATE_REFUNDING,
                self::STATE_EXCEPTION,
            ],
            self::STATE_COMPLETING => [
                self::STATE_COMPLETED,
                self::STATE_REFUNDING,
                self::STATE_EXCEPTION,
            ],
            self::STATE_COMPLETED => [],
            self::STATE_CANCELLED => [],
            self::STATE_REFUNDING => [
                self::STATE_REFUNDED,
                self::STATE_EXCEPTION,
            ],
            self::STATE_REFUNDED => [],
            self::STATE_EXCEPTION => [],
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function transition(
        string $fromState,
        string $toState,
        ?string $reason = null,
        array $context = [],
    ): StateTransitionLogDto {
        if (! in_array($fromState, $this->states(), true)) {
            throw OrderStateTransitionException::undefinedState(
                $this->machineName(),
                $fromState,
                $reason
            );
        }

        if (! in_array($toState, $this->states(), true)) {
            throw OrderStateTransitionException::undefinedState(
                $this->machineName(),
                $toState,
                $reason
            );
        }

        if (! $this->canTransition($fromState, $toState)) {
            throw OrderStateTransitionException::transitionNotAllowed(
                $this->machineName(),
                $fromState,
                $toState,
                $reason
            );
        }

        return new StateTransitionLogDto(
            machine: $this->machineName(),
            fromState: $fromState,
            toState: $toState,
            reason: $reason,
            context: $context,
        );
    }
}
