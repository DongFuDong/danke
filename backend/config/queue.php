<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    */

    'default' => env('QUEUE_CONNECTION', 'rabbitmq'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'queue'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'rabbitmq' => [
            'driver' => 'rabbitmq',
            'queue' => env('RABBITMQ_QUEUE', 'default'),
            'connection' => 'PhpAmqpLib\\Connection\\AMQPLazyConnection',
            'hosts' => [
                [
                    'host' => env('RABBITMQ_HOST', '127.0.0.1'),
                    'port' => (int) env('RABBITMQ_PORT', 5672),
                    'user' => env('RABBITMQ_USER', 'guest'),
                    'password' => env('RABBITMQ_PASSWORD', 'guest'),
                    'vhost' => env('RABBITMQ_VHOST', '/'),
                ],
            ],
            'options' => [
                'connection_timeout' => (float) env('RABBITMQ_CONNECTION_TIMEOUT', 3),
                'read_timeout' => (float) env('RABBITMQ_READ_TIMEOUT', 3),
                'write_timeout' => (float) env('RABBITMQ_WRITE_TIMEOUT', 3),
                'heartbeat' => (int) env('RABBITMQ_HEARTBEAT', 30),
                'ssl_options' => [
                    'cafile' => env('RABBITMQ_SSL_CA'),
                    'local_cert' => env('RABBITMQ_SSL_CERT'),
                    'local_key' => env('RABBITMQ_SSL_KEY'),
                    'verify_peer' => filter_var(env('RABBITMQ_SSL_VERIFY_PEER', false), FILTER_VALIDATE_BOOL),
                ],
                'queue' => [
                    'job' => env('RABBITMQ_JOB', 'VladimirYuldashev\\LaravelQueueRabbitMQ\\Queue\\Jobs\\RabbitMQJob'),
                    'exchange' => env('RABBITMQ_EXCHANGE', 'amq.direct'),
                    'exchange_type' => env('RABBITMQ_EXCHANGE_TYPE', 'direct'),
                    'exchange_routing_key' => env('RABBITMQ_ROUTING_KEY', 'default'),
                    'prioritize_delayed' => filter_var(env('RABBITMQ_PRIORITIZE_DELAYED', false), FILTER_VALIDATE_BOOL),
                ],
            ],
            'worker' => env('RABBITMQ_WORKER', 'default'),
            'after_commit' => false,
        ],

        'deferred' => [
            'driver' => 'deferred',
        ],

        'background' => [
            'driver' => 'background',
        ],

        'failover' => [
            'driver' => 'failover',
            'connections' => [
                'rabbitmq',
                'redis',
                'database',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

];
