<?php

namespace App\Shared\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'success',
        int $status = Response::HTTP_OK,
    ): JsonResponse {
        return response()->json([
            'code' => 0,
            'message' => $message,
            'data' => $data,
            'trace_id' => self::traceId(),
        ], $status);
    }

    public static function error(
        int $code,
        string $message,
        int $status = Response::HTTP_BAD_REQUEST,
        ?array $errors = null,
        mixed $data = null,
    ): JsonResponse {
        $payload = [
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'trace_id' => self::traceId(),
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }
//        var_dump($errors);exit;exit
        return response()->json($payload, $status);
    }

    public static function validation(array $errors, string $message = '参数校验失败'): JsonResponse
    {
        return self::error(
            code: 120002,
            message: $message,
            status: Response::HTTP_UNPROCESSABLE_ENTITY,
            errors: $errors,
        );
    }

    public static function traceId(): string
    {
        return (string) (app()->bound('request.trace_id')
            ? app('request.trace_id')
            : Str::ulid());
    }
}
