<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\AdminBookingQueryService;
use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffStoreMapper;
use App\Modules\MerchantAccount\Application\Services\MerchantDataScopeService;
use PHPUnit\Framework\TestCase;

class AdminBookingQueryServiceTest extends TestCase
{
    private function makeService(): AdminBookingQueryService
    {
        return new AdminBookingQueryService(
            new MerchantDataScopeService(new LegacyStaffStoreMapper()),
        );
    }

    public function test_list_reservations_supports_platform_filter_dimensions_and_reusable_stats_shape(): void
    {
        $service = $this->makeService();

        $result = $service->listReservations([
            'franchisee_id' => 11,
            'store_id' => 3002,
            'room_id' => 9801,
            'status' => 'paid',
            'date_from' => '2026-06-01',
            'date_to' => '2026-06-30',
        ], [
            'surface' => 'platform_admin',
        ]);

        $filterKeys = array_column($result['supported_filters'], 'key');

        $this->assertSame('platform', $result['scope_guard']['surface']);
        $this->assertContains('franchisee_id', $filterKeys);
        $this->assertContains('store_id', $filterKeys);
        $this->assertContains('room_id', $filterKeys);
        $this->assertContains('status', $filterKeys);
        $this->assertContains('date_from', $filterKeys);
        $this->assertContains('date_to', $filterKeys);
        $this->assertTrue($result['scope_guard']['platform_can_query_cross_franchisee']);
    }

    public function test_merchant_scope_can_only_narrow_visible_store_set(): void
    {
        $service = $this->makeService();

        $result = $service->listReservations([
            'store_id' => 3002,
        ], [
            'surface' => 'merchant_portal',
            'merchant_user_id' => 91,
            'membership_identifier' => 'merchant-91',
            'franchisee_id' => 8,
            'current_store_id' => 3001,
            'store_scopes' => [
                [
                    'scope_mode' => 'multi_store',
                    'store_ids' => [3001, 3002, 3003],
                    'source' => 'unit-test',
                ],
            ],
        ]);

        $scopeGuard = $result['scope_guard'];
        $merchantScope = $scopeGuard['merchant_data_scope'];

        $this->assertSame('merchant', $scopeGuard['surface']);
        $this->assertTrue($scopeGuard['merchant_store_scope_only']);
        $this->assertTrue($scopeGuard['merchant_store_filter_can_only_narrow_scope']);
        $this->assertSame([3001, 3002, 3003], $merchantScope['visible_store_ids']);
        $this->assertSame(3002, $merchantScope['requested_store_id']);
        $this->assertSame([3002], $scopeGuard['effective_store_ids']);
    }

    public function test_detail_related_endpoints_stay_on_admin_prefix_not_user_prefix(): void
    {
        $service = $this->makeService();

        $result = $service->getReservationDetail('RSV-20260604-01', [
            'surface' => 'platform_admin',
        ]);

        foreach ($result['related_endpoints'] as $endpoint) {
            $this->assertStringStartsWith('/api/admin/reservations/', $endpoint);
            $this->assertStringNotContainsString('/api/user/', $endpoint);
        }
    }
}
