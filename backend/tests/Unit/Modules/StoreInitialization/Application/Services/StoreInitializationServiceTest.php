<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\StoreInitialization\Application\Services;

use App\Modules\StoreInitialization\Application\Mappers\LegacyGenerateStoreMapper;
use App\Modules\StoreInitialization\Application\Services\InitializationPreviewService;
use App\Modules\StoreInitialization\Application\Services\StoreInitializationService;
use App\Modules\StoreInitialization\Application\Services\StoreTemplateService;
use PHPUnit\Framework\TestCase;

class StoreInitializationServiceTest extends TestCase
{
    public function test_service_creates_job_with_template_snapshot_and_retryable_metadata(): void
    {
        $templateService = new StoreTemplateService(new LegacyGenerateStoreMapper());
        $previewService = new InitializationPreviewService($templateService);
        $service = new StoreInitializationService($templateService, $previewService);

        $result = $service->createJob([
            'store_name' => 'Frozen Snapshot Store',
            'contact_phone' => '13800001111',
        ]);

        $job = $result['job'];

        $this->assertSame('queued', $job['status']);
        $this->assertSame('template_snapshot_created', $job['current_step']);
        $this->assertSame('password_setup_required', $job['template_snapshot']['staff_credential_mode']);
        $this->assertTrue($job['meta']['retry_supported']);
        $this->assertTrue($job['meta']['template_changes_do_not_backfill_existing_stores']);
        $this->assertGreaterThan(0, $job['result_summary']['room_count']);
        $this->assertGreaterThan(0, $job['result_summary']['device_count']);
    }

    public function test_service_exposes_logs_placeholder_with_failed_step_diagnostics_shape(): void
    {
        $templateService = new StoreTemplateService(new LegacyGenerateStoreMapper());
        $previewService = new InitializationPreviewService($templateService);
        $service = new StoreInitializationService($templateService, $previewService);

        $result = $service->logs(1001);

        $this->assertSame(1001, $result['job_id']);
        $this->assertNotEmpty($result['items']);
        $this->assertSame('template_snapshot_created', $result['items'][0]['step']);
        $this->assertArrayHasKey('message', $result['items'][0]);
        $this->assertArrayHasKey('status', $result['items'][0]);
    }
}
