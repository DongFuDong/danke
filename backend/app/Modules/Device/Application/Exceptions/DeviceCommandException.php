<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Exceptions;

use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class DeviceCommandException extends ApiException
{
    public const DEVICE_NOT_FOUND = 230404;
    public const DEVICE_DISABLED = 230403;
    public const DEVICE_NOT_BOUND = 230422;
    public const CAPABILITY_MISMATCH = 230423;
    public const PARAMETER_INVALID = 230424;
    public const ADAPTER_NOT_FOUND = 230425;
    public const ADAPTER_ROUTE_FAILED = 230426;
    public const IDEMPOTENCY_BUSY = 230429;

    public static function deviceNotFound(int $deviceId): self
    {
        return new self(
            self::DEVICE_NOT_FOUND,
            sprintf('Device %d not found.', $deviceId),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function deviceDisabled(int $deviceId): self
    {
        return new self(
            self::DEVICE_DISABLED,
            sprintf('Device %d is disabled.', $deviceId),
            Response::HTTP_FORBIDDEN,
        );
    }

    public static function deviceNotBound(int $deviceId): self
    {
        return new self(
            self::DEVICE_NOT_BOUND,
            sprintf('Device %d is not bound to any scope.', $deviceId),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function capabilityMismatch(string $commandType, int $deviceId): self
    {
        return new self(
            self::CAPABILITY_MISMATCH,
            sprintf('Device %d does not support command %s.', $deviceId, $commandType),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function parameterInvalid(string $message): self
    {
        return new self(
            self::PARAMETER_INVALID,
            $message,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function adapterNotFound(string $routeKey): self
    {
        return new self(
            self::ADAPTER_NOT_FOUND,
            sprintf('No device protocol adapter matched route %s.', $routeKey),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function idempotencyBusy(string $idempotencyKey): self
    {
        return new self(
            self::IDEMPOTENCY_BUSY,
            sprintf('Device command is still processing for idempotency key %s.', $idempotencyKey),
            Response::HTTP_TOO_MANY_REQUESTS,
        );
    }
}
