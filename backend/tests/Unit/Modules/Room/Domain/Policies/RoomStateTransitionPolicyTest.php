<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\Policies;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Policies\RoomStateTransitionPolicy;
use PHPUnit\Framework\TestCase;

class RoomStateTransitionPolicyTest extends TestCase
{
    public function test_policy_exposes_system_and_manual_action_types(): void
    {
        $policy = new RoomStateTransitionPolicy();
        $actions = $policy->actionMap();

        $this->assertSame(RoomStateActionType::SYSTEM, $actions['reservation_hold_activated']['type']);
        $this->assertSame(RoomStateActionType::MANUAL, $actions['room_locked']['type']);
        $this->assertTrue($policy->isAllowedAction(
            RoomState::WAIT_CLEAN,
            RoomState::LOCKED,
            'room_locked',
            RoomStateActionType::MANUAL
        ));
    }

    public function test_policy_rejects_wrong_action_type_or_target(): void
    {
        $policy = new RoomStateTransitionPolicy();

        $this->assertFalse($policy->isAllowedAction(
            RoomState::IDLE,
            RoomState::WAIT_USE,
            'reservation_hold_activated',
            RoomStateActionType::MANUAL
        ));

        $this->assertFalse($policy->isAllowedAction(
            RoomState::WAIT_CLEAN,
            RoomState::IN_USE,
            'room_use_started',
            RoomStateActionType::SYSTEM
        ));
    }
}
