<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\StateMachines;

use App\Shared\Support\StateMachine\AbstractStateMachine;

class DeviceCommandStateMachine extends AbstractStateMachine
{
    public const STATE_PENDING = 'PENDING';
    public const STATE_SENT = 'SENT';
    public const STATE_ACKED = 'ACKED';
    public const STATE_TIMEOUT = 'TIMEOUT';
    public const STATE_RETRYING = 'RETRYING';
    public const STATE_FAILED = 'FAILED';
    public const STATE_CANCELLED = 'CANCELLED';

    public function states(): array
    {
        return [
            self::STATE_PENDING,
            self::STATE_SENT,
            self::STATE_ACKED,
            self::STATE_TIMEOUT,
            self::STATE_RETRYING,
            self::STATE_FAILED,
            self::STATE_CANCELLED,
        ];
    }

    public function transitions(): array
    {
        return [
            self::STATE_PENDING => [
                self::STATE_SENT,
                self::STATE_FAILED,
                self::STATE_CANCELLED,
            ],
            self::STATE_SENT => [
                self::STATE_ACKED,
                self::STATE_TIMEOUT,
                self::STATE_FAILED,
                self::STATE_RETRYING,
            ],
            self::STATE_TIMEOUT => [
                self::STATE_RETRYING,
                self::STATE_FAILED,
                self::STATE_CANCELLED,
            ],
            self::STATE_RETRYING => [
                self::STATE_PENDING,
                self::STATE_FAILED,
            ],
            self::STATE_FAILED => [],
            self::STATE_ACKED => [],
            self::STATE_CANCELLED => [],
        ];
    }
}
