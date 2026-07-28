<?php

namespace Tests\Unit;

use App\Shared\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_response_uses_unified_contract(): void
    {
        $response = ApiResponse::success(['ok' => true], status: Response::HTTP_CREATED);

        $payload = $response->getData(true);

        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $this->assertSame(0, $payload['code']);
        $this->assertSame('success', $payload['message']);
        $this->assertSame(['ok' => true], $payload['data']);
        $this->assertArrayHasKey('trace_id', $payload);
    }
}
