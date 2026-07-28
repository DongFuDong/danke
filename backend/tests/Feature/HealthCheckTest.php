<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_open_health_endpoint_returns_structured_response(): void
    {
        $response = $this->getJson('/api/open/health');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'status',
                    'checked_at',
                    'checks' => [
                        'app',
                        'database',
                        'redis',
                        'rabbitmq',
                    ],
                ],
                'trace_id',
            ]);
    }
}
