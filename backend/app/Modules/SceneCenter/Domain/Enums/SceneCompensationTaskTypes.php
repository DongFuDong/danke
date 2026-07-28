<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Enums;

final class SceneCompensationTaskTypes
{
    public const REPLAY_FAILED_ACTION = 'REPLAY_FAILED_ACTION';
    public const NOTIFY_MERCHANT = 'NOTIFY_MERCHANT';
    public const CREATE_MANUAL_TASK = 'CREATE_MANUAL_TASK';
}
