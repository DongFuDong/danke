<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function withAdminToken(string $role = 'platform_admin'): static
    {
        $response = $this->postJson('/api/admin/auth/login', [
            'username' => $role,
            'role' => $role,
        ]);
        $response->assertOk();

        return $this->withHeader('Authorization', 'Bearer '.((string) $response->json('data.token')));
    }
}
