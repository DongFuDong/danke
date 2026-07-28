<?php

return [
    'channels' => [
        'huifu' => [
            'merchant_id' => env('PAYMENT_CENTER_HUIFU_MERCHANT_ID'),
            'app_id' => env('PAYMENT_CENTER_HUIFU_APP_ID'),
            'notify_url' => env('PAYMENT_CENTER_HUIFU_NOTIFY_URL'),
        ],
        'wechat' => [
            'merchant_id' => env('PAYMENT_CENTER_WECHAT_MERCHANT_ID'),
            'app_id' => env('PAYMENT_CENTER_WECHAT_APP_ID'),
            'notify_url' => env('PAYMENT_CENTER_WECHAT_NOTIFY_URL'),
        ],
        'fuyou' => [
            'merchant_id' => env('PAYMENT_CENTER_FUYOU_MERCHANT_ID'),
            'app_id' => env('PAYMENT_CENTER_FUYOU_APP_ID'),
            'notify_url' => env('PAYMENT_CENTER_FUYOU_NOTIFY_URL'),
        ],
        'balance' => [
            'enabled' => (bool) env('PAYMENT_CENTER_BALANCE_ENABLED', true),
        ],
        'cash' => [
            'enabled' => (bool) env('PAYMENT_CENTER_CASH_ENABLED', true),
        ],
        'douyin_voucher' => [
            'service_id' => env('PAYMENT_CENTER_DOUYIN_VOUCHER_SERVICE_ID'),
        ],
        'meituan_voucher' => [
            'service_id' => env('PAYMENT_CENTER_MEITUAN_VOUCHER_SERVICE_ID'),
        ],
        'benefit_coupon' => [
            'internal' => true,
        ],
    ],
];
