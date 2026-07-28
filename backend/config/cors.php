<?php

declare(strict_types=1);

$allowedOrigins = array_values(array_filter(array_map(
    static fn (string $origin): string => trim($origin),
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

$allowedHeaders = array_values(array_filter(array_map(
    static fn (string $header): string => trim($header),
    explode(',', (string) env('CORS_ALLOWED_HEADERS', ''))
)));

$allowedMethods = array_values(array_filter(array_map(
    static fn (string $method): string => strtoupper(trim($method)),
    explode(',', (string) env('CORS_ALLOWED_METHODS', ''))
)));

return [
    'paths' => ['api/*', 'up'],
    'allowed_methods' => $allowedMethods !== [] ? $allowedMethods : ['*'],
    'allowed_origins' => $allowedOrigins,
    'allowed_origins_patterns' => [],
    'allowed_headers' => $allowedHeaders !== [] ? $allowedHeaders : ['*'],
    'exposed_headers' => ['X-Trace-Id'],
    'max_age' => 0,
    'supports_credentials' => false,
];
