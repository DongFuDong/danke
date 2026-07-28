<?php

namespace App\Shared\Http\Controllers;

use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'app' => [
                'status' => 'UP',
                'details' => [
                    'name' => config('app.name'),
                    'env' => config('app.env'),
                    'debug' => config('app.debug'),
                    'version' => config('project.app.version'),
                    'timezone' => config('app.timezone'),
                    'cache' => config('cache.default'),
                    'queue' => config('queue.default'),
                ],
            ],
            'database' => $this->databaseCheck(),
            'redis' => $this->redisCheck(),
            'rabbitmq' => $this->rabbitMqCheck(),
        ];

        $overall = collect($checks)->every(
            fn (array $check) => in_array($check['status'], ['UP', 'SKIPPED'], true)
        ) ? 'UP' : 'DEGRADED';

        return ApiResponse::success([
            'status' => $overall,
            'checked_at' => now()->toIso8601String(),
            'checks' => $checks,
        ]);
    }

    private function databaseCheck(): array
    {
        if (! config('project.health.database')) {
            return ['status' => 'SKIPPED', 'details' => ['reason' => 'disabled']];
        }

        try {
            DB::connection()->getPdo();
            $version = DB::selectOne('SELECT VERSION() AS version');

            return [
                'status' => 'UP',
                'details' => [
                    'driver' => DB::connection()->getDriverName(),
                    'database' => DB::connection()->getDatabaseName(),
                    'version' => $version->version ?? null,
                ],
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'DOWN',
                'details' => [
                    'message' => $exception->getMessage(),
                ],
            ];
        }
    }

    private function redisCheck(): array
    {
        if (! config('project.health.redis')) {
            return ['status' => 'SKIPPED', 'details' => ['reason' => 'disabled']];
        }

        try {
            $pong = Redis::connection()->ping();
            Cache::store(config('cache.default'))->put('health-check-probe', 'ok', 5);

            return [
                'status' => 'UP',
                'details' => [
                    'client' => config('database.redis.client'),
                    'ping' => is_string($pong) ? $pong : 'PONG',
                ],
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'DOWN',
                'details' => [
                    'message' => $exception->getMessage(),
                ],
            ];
        }
    }

    private function rabbitMqCheck(): array
    {
        if (! config('project.health.rabbitmq')) {
            return ['status' => 'SKIPPED', 'details' => ['reason' => 'disabled']];
        }

        $host = (string) config('queue.connections.rabbitmq.hosts.0.host', '127.0.0.1');
        $port = (int) config('queue.connections.rabbitmq.hosts.0.port', 5672);
        $timeout = (float) config('queue.connections.rabbitmq.options.connection_timeout', 3);

        try {
            $socket = @fsockopen($host, $port, $errno, $error, $timeout);

            if (! is_resource($socket)) {
                throw new \RuntimeException($error !== '' ? $error : 'Connection failed', $errno);
            }

            fclose($socket);

            return [
                'status' => 'UP',
                'details' => [
                    'host' => $host,
                    'port' => $port,
                    'queue' => config('queue.connections.rabbitmq.queue'),
                    'exchange' => config('queue.connections.rabbitmq.options.queue.exchange'),
                ],
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'DOWN',
                'details' => [
                    'host' => $host,
                    'port' => $port,
                    'message' => $exception->getMessage(),
                ],
            ];
        }
    }
}
