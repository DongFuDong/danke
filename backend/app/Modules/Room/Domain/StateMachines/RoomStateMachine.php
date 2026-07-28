<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\StateMachines;

use App\Modules\RoomCenter\Domain\StateMachines\RoomStateMachine as RuntimeRoomStateMachine;

class RoomStateMachine extends RuntimeRoomStateMachine
{
    public const STATE_IDLE = 'IDLE';
    public const STATE_LOCKED = 'LOCKED';
    public const STATE_WAIT_USE = 'WAIT_USE';
    public const STATE_IN_USE = 'IN_USE';
    public const STATE_WAIT_CLEAN = 'WAIT_CLEAN';
    public const STATE_CLEANING = 'CLEANING';
    public const STATE_MAINTENANCE = 'MAINTENANCE';
    public const STATE_DISABLED = 'DISABLED';
}
