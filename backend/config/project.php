<?php

return [
    'app' => [
        'version' => env('APP_VERSION', '0.1.0-dev'),
    ],
    'trace' => [
        'header' => env('TRACE_ID_HEADER', 'X-Trace-Id'),
    ],
    'health' => [
        'detailed' => env('HEALTH_CHECK_ENABLE_DETAILED', true),
        'database' => env('HEALTH_CHECK_DB', true),
        'redis' => env('HEALTH_CHECK_REDIS', true),
        'rabbitmq' => env('HEALTH_CHECK_RABBITMQ', true),
        'timeout' => (int) env('HEALTH_CHECK_TIMEOUT', 2),
    ],
];
