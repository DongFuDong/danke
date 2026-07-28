<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Enums;

final class BookingLockStatus
{
    public const HELD = 'held';
    public const PROMOTED = 'promoted';
    public const RELEASED = 'released';
    public const EXPIRED = 'expired';

    /**
     * @return list<string>
     */
    public static function active(): array
    {
        return [
            self::HELD,
            self::PROMOTED,
        ];
    }
}
