<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Enums;

final class SceneCodes
{
    public const START_ROOM_SCENE = 'START_ROOM_SCENE';
    public const END_ROOM_SCENE = 'END_ROOM_SCENE';
    public const PREHEAT_AIRCON_SCENE = 'PREHEAT_AIRCON_SCENE';
    public const CLEANING_ENTRY_SCENE = 'CLEANING_ENTRY_SCENE';
    public const CLEANING_EXIT_SCENE = 'CLEANING_EXIT_SCENE';
    public const CANCEL_PREHEAT_SCENE = 'CANCEL_PREHEAT_SCENE';
    public const MAINTAIN_RUNNING_SCENE = 'MAINTAIN_RUNNING_SCENE';
    public const TRANSFER_ROOM_SCENE = 'TRANSFER_ROOM_SCENE';
    public const MAIN_GATE_OPEN_SCENE = 'MAIN_GATE_OPEN_SCENE';
    public const ROOM_DOOR_OPEN_SCENE = 'ROOM_DOOR_OPEN_SCENE';
    public const PROJECTOR_CONTROL_SCENE = 'PROJECTOR_CONTROL_SCENE';
    public const MONITOR_CAPTURE_SCENE = 'MONITOR_CAPTURE_SCENE';
    public const MANUAL_CONTROL_SCENE = 'MANUAL_CONTROL_SCENE';
}
