<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Exceptions;

use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class FranchiseeException extends ApiException
{
    public const ERROR_FRANCHISEE_NOT_FOUND = 260404;
    public const ERROR_FRANCHISEE_NAME_DUPLICATED = 260409;
    public const ERROR_FRANCHISEE_INVALID_PARENT = 260422;
    public const ERROR_FRANCHISEE_INVALID_STATUS = 260423;
    public const ERROR_FRANCHISEE_INVALID_RATE = 260424;

    public static function notFound(int $franchiseeId): self
    {
        return new self(
            self::ERROR_FRANCHISEE_NOT_FOUND,
            sprintf('Franchisee #%d not found.', $franchiseeId),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function duplicatedName(string $name): self
    {
        return new self(
            self::ERROR_FRANCHISEE_NAME_DUPLICATED,
            sprintf('Franchisee name "%s" already exists.', $name),
            Response::HTTP_CONFLICT,
        );
    }

    public static function invalidParent(int $parentFranchiseeId): self
    {
        return new self(
            self::ERROR_FRANCHISEE_INVALID_PARENT,
            sprintf('Parent franchisee #%d is invalid.', $parentFranchiseeId),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function invalidStatus(string $status): self
    {
        return new self(
            self::ERROR_FRANCHISEE_INVALID_STATUS,
            sprintf('Unsupported franchisee status: %s.', $status),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function invalidRate(string $field, mixed $value): self
    {
        return new self(
            self::ERROR_FRANCHISEE_INVALID_RATE,
            sprintf('Invalid revenue sharing rate for %s: %s.', $field, (string) $value),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
