<?php

namespace App\Shared\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class ApiException extends Exception
{
    public function __construct(
        protected int $errorCode,
        string $message,
        protected int $status = Response::HTTP_BAD_REQUEST,
        protected ?array $errors = null,
        protected mixed $data = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, $previous);
    }

    public function errorCode(): int
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errors(): ?array
    {
        return $this->errors;
    }

    public function data(): mixed
    {
        return $this->data;
    }
}
