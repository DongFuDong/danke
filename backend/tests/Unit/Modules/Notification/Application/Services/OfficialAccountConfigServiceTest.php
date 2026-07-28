<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Notification\Application\Services;

use App\Modules\Notification\Application\Services\OfficialAccountConfigService;
use App\Modules\System\Application\Services\SystemConfigRuntimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OfficialAccountConfigServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_merges_runtime_overrides_with_base_config(): void
    {
        config()->set('official_account', [
            'enabled' => true,
            'app_id' => 'base-app-id',
            'service_id' => 'base-service-id',
            'app_secret' => 'base-secret',
            'token_cache_ttl_seconds' => 7000,
            'templates' => [
                'user_order_created' => 'tmpl-base',
            ],
        ]);

        $this->artisan('migrate', ['--path' => 'database/migrations/config', '--force' => true])->run();

        \Illuminate\Support\Facades\DB::table('system_config_entries')->insert([
            [
                'group_code' => 'official-account',
                'config_key' => 'app_id',
                'value_type' => 'string',
                'value_json' => json_encode('override-app-id', JSON_THROW_ON_ERROR),
                'is_secret' => false,
                'risk_level' => 'high',
                'client_surface' => 'admin',
                'description' => 'test override',
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group_code' => 'official-account',
                'config_key' => 'templates.user_order_created',
                'value_type' => 'string',
                'value_json' => json_encode('tmpl-override', JSON_THROW_ON_ERROR),
                'is_secret' => false,
                'risk_level' => 'medium',
                'client_surface' => 'admin',
                'description' => 'test override',
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $service = new OfficialAccountConfigService(new SystemConfigRuntimeService());

        self::assertTrue($service->enabled());
        self::assertSame('override-app-id', $service->appId());
        self::assertSame('base-service-id', $service->serviceId());
        self::assertSame('tmpl-override', $service->templateId('user_order_created'));
    }
}
