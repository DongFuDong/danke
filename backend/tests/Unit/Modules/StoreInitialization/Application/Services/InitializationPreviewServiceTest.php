<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\StoreInitialization\Application\Services;

use App\Modules\StoreInitialization\Application\Mappers\LegacyGenerateStoreMapper;
use App\Modules\StoreInitialization\Application\Services\InitializationPreviewService;
use App\Modules\StoreInitialization\Application\Services\StoreTemplateService;
use PHPUnit\Framework\TestCase;

class InitializationPreviewServiceTest extends TestCase
{
    public function test_preview_outputs_store_room_device_and_price_from_template(): void
    {
        $templateService = new StoreTemplateService(new LegacyGenerateStoreMapper());
        $previewService = new InitializationPreviewService($templateService);

        $result = $previewService->preview([
            'store_name' => 'North Test Store',
            'contact_phone' => '13800000000',
        ]);

        $preview = $result['preview'];

        $this->assertSame('North Test Store', $preview['stores'][0]['store_name']);
        $this->assertSame('password_setup_required', $preview['stores'][0]['staff_credential_mode']);
        $this->assertNotEmpty($preview['rooms']);
        $this->assertSame('A01', $preview['rooms'][0]['room_name']);
        $this->assertNotEmpty($preview['devices']);
        $this->assertStringContainsString('A01', $preview['devices'][0]['device_name']);
        $this->assertNotEmpty($preview['prices']);
        $this->assertTrue($preview['meta']['template_snapshot_required']);
        $this->assertTrue($preview['meta']['password_setup_required']);
    }
}
