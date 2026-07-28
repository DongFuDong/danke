<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Enums;

final class SceneExecutionStatuses
{
    public const PENDING = 'PENDING';
    public const RUNNING = 'RUNNING';
    public const PARTIAL_SUCCESS = 'PARTIAL_SUCCESS';
    public const SUCCESS = 'SUCCESS';
    public const FAILED = 'FAILED';
    public const MANUAL_REQUIRED = 'MANUAL_REQUIRED';
    public const CANCELLED = 'CANCELLED';
}
