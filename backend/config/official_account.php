<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_ENABLED', true),
    'app_id' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_APP_ID', 'wxeb576fcd6c7a85ee'),
    'service_id' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_SERVICE_ID', 'gh_34e779080b8c'),
    'app_secret' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_APP_SECRET', ''),
    'token_cache_ttl_seconds' => (int) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TOKEN_CACHE_TTL', 7000),
    'templates' => [
        'user_order_created' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_USER_ORDER_CREATED', ''),
        'user_booking_start_day' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_USER_BOOKING_START_DAY', ''),
        'user_booking_near_start' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_USER_BOOKING_NEAR_START', ''),
        'merchant_order_created' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_MERCHANT_ORDER_CREATED', ''),
        'merchant_order_started' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_MERCHANT_ORDER_STARTED', ''),
        'merchant_order_completed' => (string) env('SUPEREGGSHELL_OFFICIAL_ACCOUNT_TEMPLATE_MERCHANT_ORDER_COMPLETED', ''),
    ],
];
