<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\AdminConfig\Application\Services;

use App\Modules\AdminConfig\Application\Services\AdminConfigCenter;
use App\Modules\AdminConfig\Application\Services\DiscountConfigCenter;
use App\Modules\AdminConfig\Application\Services\MerchantConfigScopeGuard;
use App\Modules\AdminConfig\Application\Services\PriceConfigCenter;
use App\Modules\AdminConfig\Application\Services\SettlementConfigCenter;
use App\Modules\AdminConfig\Application\Validators\DiscountConfigValidator;
use App\Modules\AdminConfig\Application\Validators\PriceConfigValidator;
use App\Modules\AdminConfig\Application\Validators\ScopeConflictValidator;
use App\Modules\AdminConfig\Application\Validators\SettlementConfigValidator;
use App\Modules\AdminConfig\Domain\Enums\ConfigVersionStatus;
use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffStoreMapper;
use App\Modules\MerchantAccount\Application\Services\MerchantDataScopeService;
use App\Shared\Exceptions\ApiException;
use PHPUnit\Framework\TestCase;

class AdminConfigCenterTest extends TestCase
{
    public function test_active_version_write_supersedes_previous_active_version(): void
    {
        $center = $this->makePriceConfigCenter();

        $first = $center->save([
            'scope' => [
                'scope_type' => 'store',
                'store_id' => 3001,
            ],
            'effective_from' => '2026-06-06T10:00:00+08:00',
            'segments' => [
                ['start_time' => '08:00:00', 'end_time' => '12:00:00'],
            ],
        ]);

        $second = $center->save([
            'scope' => [
                'scope_type' => 'store',
                'store_id' => 3001,
            ],
            'effective_from' => '2026-06-06T11:00:00+08:00',
            'segments' => [
                ['start_time' => '12:00:00', 'end_time' => '18:00:00'],
            ],
        ]);

        $versions = $center->versions();

        $this->assertCount(2, $versions);
        $this->assertSame(ConfigVersionStatus::SUPERSEDED, $versions[0]->declaredStatus);
        $this->assertSame($versions[1]->id, $versions[0]->supersededByVersionId);
        $this->assertSame('accepted', $first['status']);
        $this->assertSame('accepted', $second['status']);
    }

    public function test_future_effective_version_becomes_active_after_effective_time(): void
    {
        $center = $this->makeDiscountConfigCenter();

        $center->save([
            'scope' => [
                'scope_type' => 'platform',
            ],
            'effective_from' => '2026-06-07T00:00:00+08:00',
            'campaign_windows' => [
                ['start_time' => '09:00:00', 'end_time' => '10:00:00'],
            ],
        ]);

        $before = $center->resolve(
            ['store_id' => 3001],
            new \DateTimeImmutable('2026-06-06T23:59:59+08:00')
        );
        $after = $center->resolve(
            ['store_id' => 3001],
            new \DateTimeImmutable('2026-06-07T00:00:01+08:00')
        );

        $this->assertNull($before['matched_version']);
        $this->assertSame('active', $after['matched_version']['current_status']);
    }

    public function test_scheduled_versions_with_same_scope_and_overlapping_window_are_rejected(): void
    {
        $center = $this->makeDiscountConfigCenter();

        $center->save([
            'scope' => [
                'scope_type' => 'platform',
            ],
            'effective_from' => '2026-06-07T00:00:00+08:00',
            'effective_to' => '2026-06-10T00:00:00+08:00',
            'campaign_windows' => [
                ['start_time' => '09:00:00', 'end_time' => '10:00:00'],
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('scheduled config versions for the same scope cannot overlap.');

        $center->save([
            'scope' => [
                'scope_type' => 'platform',
            ],
            'effective_from' => '2026-06-08T00:00:00+08:00',
            'effective_to' => '2026-06-11T00:00:00+08:00',
            'campaign_windows' => [
                ['start_time' => '10:00:00', 'end_time' => '11:00:00'],
            ],
        ]);
    }

    public function test_scope_override_prefers_category_over_store_and_platform(): void
    {
        $center = $this->makePriceConfigCenter();

        $center->save([
            'scope' => ['scope_type' => 'platform'],
            'segments' => [
                ['start_time' => '08:00:00', 'end_time' => '09:00:00'],
            ],
        ]);
        $center->save([
            'scope' => ['scope_type' => 'store', 'store_id' => 3001],
            'segments' => [
                ['start_time' => '09:00:00', 'end_time' => '10:00:00'],
            ],
        ]);
        $center->save([
            'scope' => ['scope_type' => 'category', 'store_id' => 3001, 'category_id' => 91],
            'segments' => [
                ['start_time' => '10:00:00', 'end_time' => '11:00:00'],
            ],
        ]);

        $resolved = $center->resolve([
            'store_id' => 3001,
            'category_id' => 91,
        ]);

        $this->assertSame('category', $resolved['matched_version']['scope']['scope_type']);
        $this->assertTrue($resolved['supports_scope_override']);
        $this->assertSame(3, $resolved['match_count']);
    }

    public function test_merchant_scope_guard_rejects_out_of_scope_store_write(): void
    {
        $center = $this->makePriceConfigCenter();

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Merchant config scope exceeds the B21 editable range.');

        try {
            $center->save(
                [
                    'scope' => ['scope_type' => 'store', 'store_id' => 3002],
                    'segments' => [
                        ['start_time' => '08:00:00', 'end_time' => '09:00:00'],
                    ],
                ],
                [
                    'merchant_user_id' => 8801,
                    'franchisee_id' => 2001,
                    'data_scope_version' => 21,
                    'visible_store_ids' => [3001],
                    'store_scopes' => [
                        [
                            'scope_mode' => 'single_store',
                            'store_id' => 3001,
                        ],
                    ],
                ]
            );
        } catch (ApiException $exception) {
            $this->assertSame(MerchantConfigScopeGuard::ERROR_CODE_SCOPE_DENIED, $exception->errorCode());
            throw $exception;
        }
    }

    private function makePriceConfigCenter(): PriceConfigCenter
    {
        $validator = new PriceConfigValidator(new ScopeConflictValidator());

        return new PriceConfigCenter(
            new AdminConfigCenter(),
            $validator,
            $this->makeScopeGuard(),
        );
    }

    private function makeDiscountConfigCenter(): DiscountConfigCenter
    {
        $validator = new DiscountConfigValidator(new ScopeConflictValidator());

        return new DiscountConfigCenter(
            new AdminConfigCenter(),
            $validator,
            $this->makeScopeGuard(),
        );
    }

    private function makeSettlementConfigCenter(): SettlementConfigCenter
    {
        $validator = new SettlementConfigValidator(new ScopeConflictValidator());

        return new SettlementConfigCenter(
            new AdminConfigCenter(),
            $validator,
            $this->makeScopeGuard(),
        );
    }

    private function makeScopeGuard(): MerchantConfigScopeGuard
    {
        return new MerchantConfigScopeGuard(
            new MerchantDataScopeService(
                new LegacyStaffStoreMapper()
            )
        );
    }
}
