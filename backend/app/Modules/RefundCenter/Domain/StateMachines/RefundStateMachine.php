<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\StateMachines;

use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Shared\Support\StateMachine\AbstractStateMachine;

class RefundStateMachine extends AbstractStateMachine
{
    public function states(): array
    {
        return array_map(
            static fn (RefundStatus $status): string => $status->value,
            RefundStatus::cases()
        );
    }

    public function transitions(): array
    {
        return [
            RefundStatus::PENDING_REQUEST->value => [
                RefundStatus::PENDING_REVIEW->value,
                RefundStatus::APPROVED->value,
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::PENDING_REVIEW->value => [
                RefundStatus::APPROVED->value,
                RefundStatus::REJECTED->value,
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::APPROVED->value => [
                RefundStatus::PROCESSING->value,
                RefundStatus::MANUAL_PROCESSING->value,
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::PROCESSING->value => [
                RefundStatus::PARTIALLY_SUCCEEDED->value,
                RefundStatus::SUCCEEDED->value,
                RefundStatus::FAILED->value,
                RefundStatus::MANUAL_PROCESSING->value,
            ],
            RefundStatus::PARTIALLY_SUCCEEDED->value => [
                RefundStatus::SUCCEEDED->value,
                RefundStatus::MANUAL_PROCESSING->value,
                RefundStatus::FAILED->value,
            ],
            RefundStatus::FAILED->value => [
                RefundStatus::PROCESSING->value,
                RefundStatus::MANUAL_PROCESSING->value,
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::MANUAL_PROCESSING->value => [
                RefundStatus::SUCCEEDED->value,
                RefundStatus::FAILED->value,
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::REJECTED->value => [
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::SUCCEEDED->value => [
                RefundStatus::CLOSED->value,
            ],
            RefundStatus::CLOSED->value => [],
        ];
    }
}
