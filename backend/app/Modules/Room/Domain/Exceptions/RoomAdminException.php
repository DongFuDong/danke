<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\Exceptions;

use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class RoomAdminException extends ApiException
{
    public const ERROR_ROOM_NOT_FOUND = 240404;
    public const ERROR_ROOM_ACTION_UNSUPPORTED = 240422;
    public const ERROR_ROOM_UPDATE_TARGET_MISSING = 240423;

    public static function roomNotFound(int $roomId): self
    {
        return new self(
            self::ERROR_ROOM_NOT_FOUND,
            sprintf('Room #%d not found.', $roomId),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function unsupportedStateAction(string $action): self
    {
        return new self(
            self::ERROR_ROOM_ACTION_UNSUPPORTED,
            sprintf('Unsupported room state action: %s.', $action),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function missingUpdateTarget(): self
    {
        return new self(
            self::ERROR_ROOM_UPDATE_TARGET_MISSING,
            'Room id is required for update.',
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
