<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Exceptions;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RoomStateException extends ApiException
{
    public const ERROR_INVALID_TRANSITION = 422801;
    public const ERROR_LOCK_UNAVAILABLE = 423801;
    public const ERROR_STATE_VERSION_CONFLICT = 409801;
    public const ERROR_ROOM_NOT_FOUND = 404801;
    public const ERROR_INVALID_ACTION = 422802;

    public static function invalidTransition(
        RoomState $fromState,
        RoomState $toState,
        ?Throwable $previous = null,
    ): self {
        return new self(
            self::ERROR_INVALID_TRANSITION,
            sprintf(
                'Illegal room state transition from "%s" to "%s".',
                $fromState->value,
                $toState->value
            ),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            previous: $previous,
        );
    }

    public static function invalidTransitionByAction(
        RoomState $fromState,
        RoomState $toState,
        string $action,
        RoomStateActionType $actionType,
        ?Throwable $previous = null,
    ): self {
        return new self(
            self::ERROR_INVALID_ACTION,
            sprintf(
                'Illegal room state transition "%s" (%s) from "%s" to "%s".',
                $action,
                $actionType->value,
                $fromState->value,
                $toState->value
            ),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            previous: $previous,
        );
    }

    public static function lockUnavailable(
        int $roomId,
        ?Throwable $previous = null,
    ): self {
        return new self(
            self::ERROR_LOCK_UNAVAILABLE,
            sprintf('Room state lock is busy for room #%d.', $roomId),
            Response::HTTP_CONFLICT,
            previous: $previous,
        );
    }

    public static function stateVersionConflict(
        int $roomId,
        int $expectedVersion,
        int $actualVersion,
    ): self {
        return new self(
            self::ERROR_STATE_VERSION_CONFLICT,
            sprintf(
                'Room state version conflict for room #%d. Expected %d, got %d.',
                $roomId,
                $expectedVersion,
                $actualVersion
            ),
            Response::HTTP_CONFLICT,
        );
    }

    public static function roomNotFound(int $roomId): self
    {
        return new self(
            self::ERROR_ROOM_NOT_FOUND,
            sprintf('Room #%d not found.', $roomId),
            Response::HTTP_NOT_FOUND,
        );
    }
}
