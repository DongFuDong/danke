<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\StateMachines;

use App\Modules\Booking\Domain\Enums\BookingStatus;
use App\Shared\Support\StateMachine\AbstractStateMachine;

class BookingStateMachine extends AbstractStateMachine
{
    public function states(): array
    {
        return array_map(
            static fn (BookingStatus $status): string => $status->value,
            BookingStatus::cases()
        );
    }

    public function transitions(): array
    {
        return [
            BookingStatus::CREATED->value => [
                BookingStatus::PENDING_PAYMENT->value,
                BookingStatus::PAID->value,
                BookingStatus::CANCELLED->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::PENDING_PAYMENT->value => [
                BookingStatus::PAID->value,
                BookingStatus::CANCELLED->value,
                BookingStatus::EXPIRED->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::PAID->value => [
                BookingStatus::WAIT_USE->value,
                BookingStatus::CANCELLED->value,
                BookingStatus::REFUNDING->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::WAIT_USE->value => [
                BookingStatus::IN_USE->value,
                BookingStatus::CANCELLED->value,
                BookingStatus::REFUNDING->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::IN_USE->value => [
                BookingStatus::COMPLETED->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::COMPLETED->value => [],
            BookingStatus::CANCELLED->value => [],
            BookingStatus::EXPIRED->value => [],
            BookingStatus::REFUNDING->value => [
                BookingStatus::REFUNDED->value,
                BookingStatus::EXCEPTION->value,
            ],
            BookingStatus::REFUNDED->value => [],
            BookingStatus::EXCEPTION->value => [],
        ];
    }
}
