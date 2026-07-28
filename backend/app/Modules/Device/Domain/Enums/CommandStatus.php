<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum CommandStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case ACKED = 'ACKED';
    case TIMEOUT = 'TIMEOUT';
    case RETRYING = 'RETRYING';
    case FAILED = 'FAILED';
    case CANCELLED = 'CANCELLED';

    public function bucket(): string
    {
        return match ($this) {
            self::PENDING,
            self::SENT => 'processing',
            self::ACKED => 'success',
            self::TIMEOUT,
            self::RETRYING,
            self::FAILED,
            self::CANCELLED => 'failure',
        };
    }

    public function toLegacyStatus(): DeviceCommandStatus
    {
        return DeviceCommandStatus::from($this->value);
    }
}
