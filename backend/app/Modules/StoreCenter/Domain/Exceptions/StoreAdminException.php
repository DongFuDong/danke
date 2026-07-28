<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Exceptions;

use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class StoreAdminException extends ApiException
{
    public const ERROR_STORE_NOT_FOUND = 270404;
    public const ERROR_STORE_INVALID_STATUS = 270422;
    public const ERROR_STORE_INVALID_OPEN_STATUS = 270423;
    public const ERROR_STORE_INVALID_BUSINESS_HOUR = 270424;

    public static function notFound(int $storeId): self
    {
        return new self(
            self::ERROR_STORE_NOT_FOUND,
            sprintf('Store #%d not found.', $storeId),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function invalidStatus(string $status): self
    {
        return new self(
            self::ERROR_STORE_INVALID_STATUS,
            sprintf('Unsupported store status: %s.', $status),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function invalidOpenStatus(string $openStatus): self
    {
        return new self(
            self::ERROR_STORE_INVALID_OPEN_STATUS,
            sprintf('Unsupported open status: %s.', $openStatus),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function invalidBusinessHour(string $message): self
    {
        return new self(
            self::ERROR_STORE_INVALID_BUSINESS_HOUR,
            $message,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
