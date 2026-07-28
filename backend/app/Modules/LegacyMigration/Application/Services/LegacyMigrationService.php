<?php

declare(strict_types=1);

namespace App\Modules\LegacyMigration\Application\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class LegacyMigrationService
{
    public function __construct(
        private readonly LegacyMigrationDomainRegistry $registry,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function bootstrap(array $options = []): array
    {
        $this->ensureInfrastructure();

        $batchNo = $this->resolveBatchNo($options);
        $batchId = $this->upsertBatch($batchNo, $options);
        $registryRows = [];

        foreach ($this->registry->all() as $domain) {
            foreach ($domain['tables'] as $row) {
                $registryRows[] = $row + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($registryRows !== []) {
            DB::table('legacy_table_registry')->upsert(
                $registryRows,
                ['source_system', 'legacy_table', 'target_table'],
                ['module_code', 'migration_order', 'pk_field', 'remark', 'updated_at']
            );
        }

        return [
            'batch_no' => $batchNo,
            'batch_id' => $batchId,
            'registry_count' => count($registryRows),
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function migrateDomain(string $domainCode, array $options = []): array
    {
        $domains = $this->registry->all();
        if (! isset($domains[$domainCode])) {
            throw new InvalidArgumentException(sprintf('Unsupported legacy migration domain [%s].', $domainCode));
        }

        $bootstrap = $this->bootstrap($options);
        $batchId = (int) $bootstrap['batch_id'];
        $chunk = max(100, (int) ($options['batch_size'] ?? 500));

        $result = match ($domainCode) {
            'core' => $this->migrateCoreDomain($batchId, $chunk),
            'finance_benefit' => $this->migrateFinanceBenefitDomain($batchId, $chunk),
            'member_extension' => $this->migrateMemberExtensionDomain($batchId, $chunk),
            'content_config' => $this->migrateContentConfigDomain($batchId, $chunk),
            'merchant_rbac' => $this->migrateMerchantRbacDomain($batchId, $chunk),
            'coach' => $this->migrateCoachDomain($batchId, $chunk),
            'commerce' => $this->migrateCommerceDomain($batchId, $chunk),
            'device_extension' => $this->migrateDeviceExtensionDomain($batchId, $chunk),
            default => throw new InvalidArgumentException(sprintf('Unsupported legacy migration domain [%s].', $domainCode)),
        };

        return [
            'batch_no' => $bootstrap['batch_no'],
            'batch_id' => $batchId,
            'domain' => $domainCode,
            'result' => $result,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function migrateAll(array $options = []): array
    {
        $bootstrap = $this->bootstrap($options);
        $domains = $this->registry->all();
        uasort($domains, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $resumeFrom = (string) ($options['resume_from_domain'] ?? '');
        $chunk = max(100, (int) ($options['batch_size'] ?? 500));
        $started = $resumeFrom === '';
        $items = [];

        foreach (array_keys($domains) as $domainCode) {
            if (! $started) {
                $started = $domainCode === $resumeFrom;
                if (! $started) {
                    continue;
                }
            }

            $items[] = $this->migrateDomain($domainCode, $options + [
                'batch_size' => $chunk,
                'batch_no' => $bootstrap['batch_no'],
            ]);
        }

        return [
            'batch_no' => $bootstrap['batch_no'],
            'batch_id' => $bootstrap['batch_id'],
            'domains' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function reconcileDomain(string $domainCode, array $options = []): array
    {
        $batchNo = $this->resolveBatchNo($options);
        $batchId = (int) DB::table('legacy_migration_batches')->where('batch_no', $batchNo)->value('id');
        if ($batchId <= 0) {
            throw new InvalidArgumentException(sprintf('Migration batch [%s] not found.', $batchNo));
        }

        $domain = $this->registry->all()[$domainCode] ?? null;
        if ($domain === null) {
            throw new InvalidArgumentException(sprintf('Unsupported legacy migration domain [%s].', $domainCode));
        }

        $items = [];
        foreach ($domain['tables'] as $tableRow) {
            $legacyTable = (string) $tableRow['legacy_table'];
            $targetTable = (string) $tableRow['target_table'];
            $legacyCount = $this->legacyHasTable($legacyTable)
                ? (int) $this->legacy()->table($legacyTable)->count()
                : 0;
            $mappedCount = (int) DB::table('legacy_row_mappings')
                ->where('migration_batch_id', $batchId)
                ->where('source_system', 'super_eggshell')
                ->where('legacy_table', $legacyTable)
                ->where('target_table', $targetTable)
                ->count();
            $issueCount = (int) DB::table('legacy_reconciliation_issues')
                ->where('migration_batch_id', $batchId)
                ->where('legacy_table', $legacyTable)
                ->where('resolved_status', 'open')
                ->count();

            $items[] = [
                'legacy_table' => $legacyTable,
                'target_table' => $targetTable,
                'legacy_count' => $legacyCount,
                'mapped_count' => $mappedCount,
                'issue_count' => $issueCount,
                'skipped_count' => max(0, $legacyCount - $mappedCount),
            ];
        }

        return [
            'batch_no' => $batchNo,
            'batch_id' => $batchId,
            'domain' => $domainCode,
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function rebuildMetrics(array $options = []): array
    {
        $date = $options['date'] ?? null;
        $from = $options['from'] ?? null;
        $to = $options['to'] ?? null;
        $storeId = $options['store_id'] ?? null;
        $franchiseeId = $options['franchisee_id'] ?? null;

        $args = [
            '--json' => true,
        ];
        if ($date !== null && $date !== '') {
            $args['--date'] = (string) $date;
        }
        if ($from !== null && $from !== '') {
            $args['--from'] = (string) $from;
        }
        if ($to !== null && $to !== '') {
            $args['--to'] = (string) $to;
        }
        if ($storeId !== null && $storeId !== '') {
            $args['--store-id'] = (string) $storeId;
        }
        if ($franchiseeId !== null && $franchiseeId !== '') {
            $args['--franchisee-id'] = (string) $franchiseeId;
        }

        Artisan::call('reports:generate-daily', $args);
        $dailyOutput = trim(Artisan::output());
        $dailyResult = $dailyOutput !== '' ? json_decode($dailyOutput, true) : null;

        $alertArgs = [
            '--json' => true,
        ];
        if ($date !== null && $date !== '') {
            $alertArgs['--date'] = (string) $date;
        }
        if ($storeId !== null && $storeId !== '') {
            $alertArgs['--store-id'] = (string) $storeId;
        }

        Artisan::call('analysis:evaluate-alerts', $alertArgs);
        $alertOutput = trim(Artisan::output());
        $alertResult = $alertOutput !== '' ? json_decode($alertOutput, true) : null;

        return [
            'daily_reports' => $dailyResult,
            'analysis_alerts' => $alertResult,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateCoreDomain(int $batchId, int $chunk): array
    {
        $only = [
            'member-levels',
            'franchisees',
            'stores',
            'rooms',
            'users',
            'member-profiles',
            'wallets',
            'points',
            'benefits',
            'merchant-users',
            'reservations',
            'orders',
            'payments',
        ];

        Artisan::call('legacy:import', [
            '--only' => implode(',', $only),
            '--chunk' => $chunk,
        ]);

        $artisanOutput = Artisan::output();
        $deletedMerchantUsers = $this->importDeletedMerchantUsers($batchId, $chunk);
        $orderItems = $this->importOrderItems($batchId, $chunk);
        $memberCardIssues = $this->recordMissingMemberCardUsers($batchId, $chunk);
        $mapped = 0;

        $mapped += $this->syncMappingFromTarget($batchId, 'hy_com', 'franchisees', 'legacy_com_id', 'id', 'legacy_com_id', 'FRANCHISEE');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_store', 'stores', 'legacy_store_id', 'id', 'code', 'STORE');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_member', 'users', 'legacy_member_id', 'id', 'legacy_member_id', 'USER');
        $mapped += $this->syncMemberProfileMappings($batchId);
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_carport_cate', 'room_types', 'legacy_room_type_id', 'id', 'code', 'ROOMTYPE');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_carport', 'rooms', 'legacy_carport_id', 'id', 'code', 'ROOM');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_card', 'benefit_templates', 'legacy_card_id', 'id', 'template_no', 'BENEFIT');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_member_card', 'member_benefits', 'legacy_card_id', 'id', 'benefit_no', 'MEMBERBENEFIT');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_prebook', 'reservations', 'legacy_source_id', 'id', 'reservation_no', 'RESERVATION');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_prebook_sub', 'reservation_slots', 'legacy_source_id', 'id', 'reservation_no', 'RESERVATIONSLOT');
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_order_game', 'orders', 'legacy_source_id', 'id', 'order_no', 'ORDER');
        $mapped += $this->syncPaymentMappings($batchId);
        $mapped += $this->syncWalletAndPointsMappings($batchId);
        $mapped += $this->syncMappingFromTarget($batchId, 'hy_staff', 'merchant_users', 'legacy_staff_id', 'id', 'legacy_staff_id', 'MERCHANTUSER');

        return [
            'migrated_count' => $mapped + $deletedMerchantUsers + $orderItems,
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => $memberCardIssues,
            'artisan_output' => $artisanOutput,
        ];
    }

    private function importDeletedMerchantUsers(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_staff')) {
            return 0;
        }

        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];

        $this->legacy()->table('hy_staff')
            ->whereNotNull('delete_time')
            ->orderBy('id')
            ->chunk($chunk, function ($items) use (&$rows, $franchiseeIds, $storeIds): void {
                foreach ($items as $row) {
                    $rows[] = [
                        'legacy_staff_id' => (int) $row->id,
                        'display_name' => trim((string) ($row->nickname ?? $row->account ?? ('Staff #' . $row->id))) ?: ('Staff #' . $row->id),
                        'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                        'default_franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? null,
                        'default_store_id' => $storeIds[(int) ($row->wx_last_store_id ?? 0)] ?? null,
                        'account_type_hint' => 'legacy_deleted',
                        'mobile' => $this->nullableString($row->phone ?? null),
                        'last_login_at' => $this->fromTimestamp($row->wx_last_login_time ?? $row->last_login_time ?? null),
                        'password_upgraded_at' => null,
                        'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                        'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                        'deleted_at' => $this->fromTimestamp($row->delete_time ?? null) ?? now(),
                    ];
                }
            });

        $this->chunkedUpsert('merchant_users', $rows, ['legacy_staff_id'], [
            'display_name', 'status', 'default_franchisee_id', 'default_store_id', 'account_type_hint',
            'mobile', 'last_login_at', 'updated_at', 'deleted_at',
        ]);

        return count($rows);
    }

    private function importOrderItems(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_order_game_sub')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $storeIds = $this->storeIdMap();
        $roomIds = $this->roomIdMap();
        $roomNames = $this->roomNameMap();
        $rows = [];
        $mappingRows = [];

        $this->legacy()->table('hy_order_game_sub')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, &$mappingRows, $batchId, $userIds, $storeIds, $roomIds, $roomNames): void {
            foreach ($items as $row) {
                $legacyId = (int) $row->id;
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->order_id ?? 0));
                if ($orderNo === null || $orderNo === '') {
                    $this->recordIssue(
                        $batchId,
                        'missing_order_for_order_item',
                        'medium',
                        'hy_order_game_sub',
                        (string) $legacyId,
                        'order_items',
                        null,
                        'Legacy order sub row skipped because parent order_no could not be resolved.',
                        ['order_id' => $row->order_id ?? null]
                    );
                    continue;
                }

                $roomId = $roomIds[(int) ($row->carport_id ?? 0)] ?? null;
                $startAt = $this->fromTimestamp($row->pay_time ?? $row->create_time ?? null);
                $endAt = $this->fromTimestamp($row->finish_time ?? null);
                $durationMinutes = max(0, (int) ($row->plan_time ?? 0));
                if ($endAt === null && $startAt !== null && $durationMinutes > 0) {
                    $endAt = $startAt->copy()->addMinutes($durationMinutes);
                }

                $itemType = ((int) ($row->is_renew ?? 0)) === 1 || ((int) ($row->order_type ?? 0)) === 3
                    ? 'renewal'
                    : 'booking';
                $resourceName = $roomId !== null
                    ? ($roomNames[$roomId] ?? ('Room #' . $roomId))
                    : ('Legacy Room #' . ((int) ($row->carport_id ?? 0)));

                $payload = [
                    'legacy_order_sub_id' => $legacyId,
                    'legacy_order_id' => (int) ($row->order_id ?? 0),
                    'legacy_member_id' => (int) ($row->member_id ?? 0),
                    'legacy_store_id' => (int) ($row->store_id ?? 0),
                    'legacy_room_id' => (int) ($row->carport_id ?? 0),
                    'legacy_user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'legacy_target_store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'plan_time' => $row->plan_time ?? null,
                    'time' => $row->time ?? null,
                    'minute' => $row->minute ?? null,
                    'is_renew' => $row->is_renew ?? null,
                    'order_type' => $row->order_type ?? null,
                    'status' => $row->status ?? null,
                    'price_content' => $row->price_content ?? null,
                    'in_wash_price' => $row->in_wash_price ?? null,
                ];

                $rowData = [
                    'order_no' => $orderNo,
                    'item_type' => $itemType,
                    'resource_id' => $legacyId,
                    'resource_name' => $resourceName,
                    'room_id' => $roomId,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'quantity' => 1,
                    'unit_price' => $this->decimal($row->order_money ?? $row->pay_money ?? 0),
                    'line_amount' => $this->decimal($row->pay_money ?? $row->order_money ?? 0),
                    'source_channel' => 'legacy',
                    'price_snapshot' => json_encode([
                        'order_money' => $row->order_money ?? null,
                        'total_money' => $row->total_money ?? null,
                        'pay_money' => $row->pay_money ?? null,
                        'actual_online_money' => $row->actual_online_money ?? null,
                        'price_content' => $row->price_content ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'meta' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->pay_time ?? $row->update_time ?? null) ?? now(),
                ];

                DB::table('order_items')->updateOrInsert(
                    [
                        'order_no' => $rowData['order_no'],
                        'item_type' => $rowData['item_type'],
                        'resource_id' => $rowData['resource_id'],
                    ],
                    $rowData
                );

                $rows[] = $rowData;
                $mappingRows[] = $this->mappingRow(
                    $batchId,
                    'hy_order_game_sub',
                    (string) $legacyId,
                    'HYORDERGAMESUB-' . $legacyId,
                    'order_items',
                    $orderNo . '#' . $legacyId,
                    $orderNo . '#' . $legacyId
                );
            }
        });

        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function recordMissingMemberCardUsers(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_card')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $count = 0;

        $this->legacy()->table('hy_member_card')->orderBy('id')->chunk($chunk, function ($items) use ($batchId, $userIds, &$count): void {
            foreach ($items as $row) {
                $legacyMemberId = (int) ($row->member_id ?? 0);
                if (isset($userIds[$legacyMemberId])) {
                    continue;
                }

                $this->recordIssue(
                    $batchId,
                    'missing_user_mapping_for_member_card',
                    'medium',
                    'hy_member_card',
                    (string) $row->id,
                    'member_benefits',
                    null,
                    'Legacy member card skipped because legacy member is missing in users.',
                    [
                        'legacy_member_id' => $legacyMemberId,
                        'legacy_card_id' => (int) ($row->card_id ?? 0),
                        'status' => $row->status ?? null,
                    ]
                );
                $count++;
            }
        });

        return $count;
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateFinanceBenefitDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'recharge_plans' => $this->importRechargePlans($batchId),
            'coupon_templates' => $this->importCouponTemplates($batchId),
            'owned_coupons' => $this->importMemberCoupons($batchId, $chunk),
            'benefit_orders' => $this->importBenefitOrders($batchId, $chunk),
            'recharge_orders' => $this->importRechargeOrders($batchId, $chunk),
            'benefit_usage_logs' => $this->importCardExchangeLogs($batchId, $chunk),
            'franchisee_wallets' => $this->importFranchiseeWallets($batchId),
            'franchisee_wallet_transactions' => $this->importFranchiseeWalletTransactions($batchId, $chunk),
            'settlement_entries' => $this->importSettlementEntries($batchId, $chunk),
            'withdraw_requests' => $this->importFranchiseeWithdraws($batchId, $chunk),
            'member_commissions' => $this->importMemberCommissions($batchId, $chunk),
            'member_withdraws' => $this->importMemberWithdraws($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateMemberExtensionDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'addresses' => $this->importMemberAddresses($batchId, $chunk),
            'login_logs' => $this->importMemberLoginLogs($batchId, $chunk),
            'activity_records' => $this->importMemberActivityRecords($batchId, $chunk),
            'sign_in_records' => $this->importSignInRecords($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateContentConfigDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'content_items' => $this->importContentItems($batchId, $chunk),
            'system_config_entries' => $this->importSystemConfigs($batchId),
            'notifications' => $this->importMessages($batchId, $chunk),
            'feedback' => $this->importFeedback($batchId, $chunk),
            'sms_logs' => $this->importSmsLogs($batchId, $chunk),
            'sms_codes' => $this->importSmsCodeRecords($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateMerchantRbacDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'permissions' => $this->importMerchantPermissions($batchId),
            'roles' => $this->importMerchantRoles($batchId),
            'role_permissions' => $this->importMerchantRolePermissions($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateCoachDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'profiles' => $this->importCoachProfiles($batchId, $chunk),
            'images' => $this->importCoachImages($batchId, $chunk),
            'store_bindings' => $this->importCoachStoreBindings($batchId, $chunk),
            'schedule_slots' => $this->importCoachScheduleSlots($batchId, $chunk),
            'wallet_transactions' => $this->importCoachWalletTransactions($batchId, $chunk),
            'orders' => $this->importCoachOrders($batchId, $chunk),
            'refunds' => $this->importCoachRefunds($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateCommerceDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'goods_spus' => $this->importGoodsSpus($batchId, $chunk),
            'goods_skus' => $this->importGoodsSkus($batchId, $chunk),
            'goods_orders' => $this->importGoodsOrders($batchId, $chunk),
            'logistics_companies' => $this->importLogisticsCompanies($batchId),
            'logistics_records' => $this->importLogisticsRecords($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrateDeviceExtensionDomain(int $batchId, int $chunk): array
    {
        $counts = [
            'store_monitors' => $this->importStoreMonitors($batchId, $chunk),
            'access_controllers' => $this->importAccessControllers($batchId, $chunk),
            'access_logs' => $this->importAccessLogs($batchId, $chunk),
            'cupboards' => $this->importCupboards($batchId, $chunk),
            'cupboard_doors' => $this->importCupboardDoors($batchId, $chunk),
            'face_bindings' => $this->importFaceBindings($batchId, $chunk),
            'aircon_resend_jobs' => $this->importAirconResendJobs($batchId, $chunk),
            'capture_records' => $this->importCaptureRecords($batchId, $chunk),
            'cleaning_tasks' => $this->importCleaningTasks($batchId, $chunk),
        ];

        return [
            'migrated_count' => array_sum($counts),
            'skipped_count' => 0,
            'failed_count' => 0,
            'issue_count' => 0,
            'detail' => $counts,
        ];
    }

    private function ensureInfrastructure(): void
    {
        foreach ([
            'legacy_migration_batches',
            'legacy_table_registry',
            'legacy_row_mappings',
            'legacy_reconciliation_issues',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new InvalidArgumentException(sprintf('Target migration infrastructure table [%s] does not exist. Run migrations first.', $table));
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function resolveBatchNo(array $options): string
    {
        $batchNo = trim((string) ($options['batch_no'] ?? ''));
        if ($batchNo !== '') {
            return $batchNo;
        }

        return 'LEGACY-SUPER-EGGSHELL-FULL-' . now()->format('YmdHis');
    }

    /**
     * @param array<string, mixed> $options
     */
    private function upsertBatch(string $batchNo, array $options): int
    {
        DB::table('legacy_migration_batches')->updateOrInsert(
            ['batch_no' => $batchNo],
            [
                'source_system' => 'super_eggshell',
                'batch_name' => 'Legacy super_eggshell full migration',
                'migration_scope' => 'full',
                'status' => 'running',
                'started_at' => now(),
                'source_snapshot_ref' => 'super_eggshell.sql',
                'summary_payload' => json_encode([
                    'source_schema' => $options['source_schema'] ?? 'legacy_mysql',
                    'target_schema' => $options['target_schema'] ?? config('database.connections.mysql.database'),
                    'strict_fk_check' => (bool) ($options['strict_fk_check'] ?? false),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return (int) DB::table('legacy_migration_batches')->where('batch_no', $batchNo)->value('id');
    }

    private function syncMemberProfileMappings(int $batchId): int
    {
        $rows = DB::table('member_profiles as mp')
            ->join('users as u', 'u.id', '=', 'mp.user_id')
            ->whereNotNull('u.legacy_member_id')
            ->selectRaw('mp.id as target_pk, u.legacy_member_id as legacy_pk, mp.user_id')
            ->get()
            ->map(fn (object $row): array => [
                'migration_batch_id' => $batchId,
                'source_system' => 'super_eggshell',
                'legacy_table' => 'hy_member',
                'legacy_pk' => (string) $row->legacy_pk,
                'legacy_code' => 'HYMEMBER-' . $row->legacy_pk,
                'target_table' => 'member_profiles',
                'target_pk' => (string) $row->target_pk,
                'target_code' => 'member-profile-' . $row->user_id,
                'migration_status' => 'mapped',
                'source_snapshot' => null,
                'transform_snapshot' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->all();

        return $this->upsertMappingRows($rows);
    }

    private function syncPaymentMappings(int $batchId): int
    {
        $rows = [];
        $this->legacy()->table('hy_order_pay_record')->orderBy('id')->chunk(1000, function ($items) use (&$rows, $batchId): void {
            foreach ($items as $row) {
                $paymentOrderNo = trim((string) ($row->out_trade_no ?? '')) ?: ('payment-order-' . $row->id);
                $rows[] = [
                    'migration_batch_id' => $batchId,
                    'source_system' => 'super_eggshell',
                    'legacy_table' => 'hy_order_pay_record',
                    'legacy_pk' => (string) $row->id,
                    'legacy_code' => 'HYPAY-' . $row->id,
                    'target_table' => 'payment_orders',
                    'target_pk' => $paymentOrderNo,
                    'target_code' => $paymentOrderNo,
                    'migration_status' => 'mapped',
                    'source_snapshot' => null,
                    'transform_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $rows[] = [
                    'migration_batch_id' => $batchId,
                    'source_system' => 'super_eggshell',
                    'legacy_table' => 'hy_order_pay_record',
                    'legacy_pk' => (string) $row->id,
                    'legacy_code' => 'HYPAY-' . $row->id,
                    'target_table' => 'payment_transactions',
                    'target_pk' => 'pay-txn-' . $row->id,
                    'target_code' => 'pay-txn-' . $row->id,
                    'migration_status' => 'mapped',
                    'source_snapshot' => null,
                    'transform_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        return $this->upsertMappingRows($rows);
    }

    private function syncWalletAndPointsMappings(int $batchId): int
    {
        $rows = [];

        $this->legacy()->table('hy_member_balance')->orderBy('id')->chunk(1000, function ($items) use (&$rows, $batchId): void {
            foreach ($items as $row) {
                $rows[] = [
                    'migration_batch_id' => $batchId,
                    'source_system' => 'super_eggshell',
                    'legacy_table' => 'hy_member_balance',
                    'legacy_pk' => (string) $row->id,
                    'legacy_code' => 'HYMEMBERBAL-' . $row->id,
                    'target_table' => 'wallet_transactions',
                    'target_pk' => 'legacy-wallet-' . $row->id,
                    'target_code' => 'legacy-wallet-' . $row->id,
                    'migration_status' => 'mapped',
                    'source_snapshot' => null,
                    'transform_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->legacy()->table('hy_member_integral')->orderBy('id')->chunk(1000, function ($items) use (&$rows, $batchId): void {
            foreach ($items as $row) {
                $rows[] = [
                    'migration_batch_id' => $batchId,
                    'source_system' => 'super_eggshell',
                    'legacy_table' => 'hy_member_integral',
                    'legacy_pk' => (string) $row->id,
                    'legacy_code' => 'HYPOINT-' . $row->id,
                    'target_table' => 'points_transactions',
                    'target_pk' => 'legacy-points-' . $row->id,
                    'target_code' => 'legacy-points-' . $row->id,
                    'migration_status' => 'mapped',
                    'source_snapshot' => null,
                    'transform_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        return $this->upsertMappingRows($rows);
    }

    private function importRechargePlans(int $batchId): int
    {
        if (! $this->legacyHasTable('hy_recharge')) {
            return 0;
        }

        $franchiseeMap = $this->franchiseeIdMap();
        $rows = $this->legacy()->table('hy_recharge')->get()->map(function (object $row) use ($franchiseeMap): array {
            return [
                'franchisee_id' => $franchiseeMap[(int) ($row->com_id ?? 0)] ?? null,
                'plan_code' => 'legacy-recharge-plan-' . $row->id,
                'plan_name' => sprintf('Legacy Recharge %d', (int) $row->money),
                'pay_amount' => $this->decimal($row->money ?? 0),
                'gift_amount' => $this->decimal(($row->first_gift_money ?? 0) + ($row->return_money ?? 0)),
                'coupon_threshold_amount' => $this->decimal($row->need_money ?? 0),
                'coupon_discount_amount' => $this->decimal($row->sale_money ?? 0),
                'coupon_quantity' => (int) ($row->coupon_num ?? 0),
                'coupon_valid_days' => (int) ($row->day ?? 0),
                'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'disabled',
                'legacy_recharge_id' => (int) $row->id,
                'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
            ];
        })->all();

        $this->chunkedUpsert('recharge_plans', $rows, ['legacy_recharge_id'], [
            'franchisee_id', 'plan_code', 'plan_name', 'pay_amount', 'gift_amount',
            'coupon_threshold_amount', 'coupon_discount_amount', 'coupon_quantity',
            'coupon_valid_days', 'status', 'payload', 'updated_at',
        ]);

        $mappingRows = array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_recharge',
            (string) $row['legacy_recharge_id'],
            'HYRECHARGE-' . $row['legacy_recharge_id'],
            'recharge_plans',
            (string) $row['plan_code'],
            (string) $row['plan_code']
        ), $rows);

        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importCouponTemplates(int $batchId): int
    {
        $rows = [];

        if ($this->legacyHasTable('hy_coupon')) {
            foreach ($this->legacy()->table('hy_coupon')->get() as $row) {
                $rows[] = [
                    'template_no' => 'legacy-coupon-template-' . $row->id,
                    'benefit_type' => 'coupon',
                    'name' => trim((string) ($row->coupon_name ?: ('Coupon #' . $row->id))),
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'disabled',
                    'stock_total' => 0,
                    'stock_used' => 0,
                    'claim_limit_per_user' => (int) ($row->max ?? 0),
                    'rule_snapshot' => json_encode([
                        'template_kind' => 'coupon',
                        'need_money' => $this->decimal($row->need_money ?? 0),
                        'sale_money' => $this->decimal($row->sale_money ?? 0),
                        'time_long' => (int) ($row->time_long ?? 0),
                        'remark' => $row->remark ?? null,
                        'legacy_table' => 'hy_coupon',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'valid_from' => $this->fromTimestamp($row->start ?? null),
                    'valid_until' => $this->fromTimestamp($row->end ?? null),
                    'legacy_card_id' => null,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        }

        $this->chunkedUpsert('benefit_templates', $rows, ['template_no'], [
            'benefit_type', 'name', 'status', 'claim_limit_per_user', 'rule_snapshot',
            'valid_from', 'valid_until', 'updated_at',
        ]);

        if ($this->legacyHasTable('hy_card_store')) {
            $storeIds = $this->storeIdMap();
            $bindings = $this->legacy()->table('hy_card_store')->get()->groupBy('card_id');
            foreach ($bindings as $legacyCardId => $items) {
                $templateNo = 'benefit-template-' . $legacyCardId;
                $target = DB::table('benefit_templates')->where('template_no', $templateNo)->first();
                if ($target === null) {
                    continue;
                }
                $eligibleStores = [];
                foreach ($items as $item) {
                    $resolved = $storeIds[(int) ($item->store_id ?? 0)] ?? null;
                    if ($resolved !== null) {
                        $eligibleStores[] = $resolved;
                    }
                }
                DB::table('benefit_templates')
                    ->where('id', $target->id)
                    ->update([
                        'rule_snapshot' => json_encode([
                            'legacy_card_store_ids' => array_values(array_unique($eligibleStores)),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                    ]);
            }
        }

        $mappingRows = [];
        if ($this->legacyHasTable('hy_coupon')) {
            foreach ($this->legacy()->table('hy_coupon')->get() as $row) {
                $mappingRows[] = $this->mappingRow(
                    $batchId,
                    'hy_coupon',
                    (string) $row->id,
                    'HYCOUPON-' . $row->id,
                    'benefit_templates',
                    'legacy-coupon-template-' . $row->id,
                    'legacy-coupon-template-' . $row->id
                );
            }
        }
        if ($this->legacyHasTable('hy_card_store')) {
            foreach ($this->legacy()->table('hy_card_store')->get() as $row) {
                $mappingRows[] = $this->mappingRow(
                    $batchId,
                    'hy_card_store',
                    (string) $row->id,
                    'HYCARDSTORE-' . $row->id,
                    'benefit_templates',
                    'legacy-benefit-template-' . $row->card_id,
                    'legacy-benefit-template-' . $row->card_id
                );
            }
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows) + count($mappingRows);
    }

    private function importMemberCoupons(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_coupon')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];

        $this->legacy()->table('hy_member_coupon')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds, $franchiseeIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'benefit_no' => 'member-coupon-' . $row->id,
                    'template_id' => DB::table('benefit_templates')->where('template_no', 'legacy-coupon-template-' . (int) ($row->coupon_id ?? 0))->value('id'),
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? 0,
                    'benefit_type' => 'coupon',
                    'source_type' => 'legacy_import',
                    'source_id' => (string) $row->id,
                    'source_no' => 'member-coupon-' . $row->id,
                    'franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? 0,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'name' => trim((string) ($row->remark ?: ('Coupon #' . $row->id))),
                    'status' => match ((int) ($row->status ?? 2)) {
                        1 => 'used',
                        0 => 'expired',
                        default => 'active',
                    },
                    'total_quantity' => 1,
                    'remaining_quantity' => ((int) ($row->status ?? 2)) === 2 ? 1 : 0,
                    'remaining_minutes' => 0,
                    'remaining_amount' => $this->decimal($row->money ?? 0),
                    'valid_from' => $this->fromTimestamp($row->create_time ?? null),
                    'valid_until' => $this->fromTimestamp($row->end ?? null),
                    'source_order_no' => null,
                    'third_channel_type' => null,
                    'third_voucher_code' => null,
                    'third_verify_id' => null,
                    'third_payload' => null,
                    'rule_snapshot' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'legacy_card_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('member_benefits', $rows, ['benefit_no'], [
            'template_id', 'user_id', 'benefit_type', 'source_type', 'source_id', 'source_no', 'franchisee_id',
            'store_id', 'name', 'status', 'remaining_quantity', 'remaining_amount', 'valid_until', 'rule_snapshot', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_coupon',
            (string) $row['legacy_card_id'],
            'HYMEMBERCOUPON-' . $row['legacy_card_id'],
            'member_benefits',
            (string) $row['benefit_no'],
            (string) $row['benefit_no']
        ), $rows));

        return count($rows);
    }

    private function importBenefitOrders(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_order_card')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];

        $this->legacy()->table('hy_order_card')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds, $franchiseeIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'benefit_order_no' => trim((string) ($row->out_trade_no ?? '')) ?: ('legacy-benefit-order-' . $row->id),
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? 0,
                    'template_id' => null,
                    'benefit_type' => ((int) ($row->order_type ?? 1)) === 2 ? 'coupon' : 'member_card',
                    'status' => match ((int) ($row->status ?? 0)) {
                        4 => 'completed',
                        3 => 'granted',
                        2 => 'paid',
                        1 => 'created',
                        default => 'cancelled',
                    },
                    'source_type' => 'legacy_order_card',
                    'source_id' => (string) $row->id,
                    'source_no' => 'legacy-order-card-' . $row->id,
                    'source_channel' => ((int) ($row->pay_type ?? 1)) === 2 ? 'wechat' : 'balance',
                    'grant_status' => ((int) ($row->status ?? 0)) >= 3 ? 'success' : 'pending',
                    'payment_order_no' => trim((string) ($row->out_trade_no ?? '')) ?: null,
                    'payment_transaction_no' => trim((string) ($row->transaction_id ?? '')) ?: null,
                    'out_trade_no' => trim((string) ($row->out_trade_no ?? '')) ?: null,
                    'third_channel_type' => null,
                    'third_voucher_code' => null,
                    'third_verify_id' => null,
                    'granted_benefit_id' => null,
                    'franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? 0,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'idempotency_key' => 'legacy-order-card-' . $row->id,
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? null),
                    'metadata' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('benefit_orders', $rows, ['benefit_order_no'], [
            'user_id', 'benefit_type', 'status', 'source_type', 'source_id', 'source_channel', 'grant_status',
            'payment_order_no', 'payment_transaction_no', 'out_trade_no', 'franchisee_id', 'store_id', 'paid_at', 'metadata', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_order_card',
            (string) str_replace('legacy-order-card-', '', (string) $row['source_no']),
            'HYORDERCARD-' . str_replace('legacy-order-card-', '', (string) $row['source_no']),
            'benefit_orders',
            (string) $row['benefit_order_no'],
            (string) $row['benefit_order_no']
        ), $rows));

        return count($rows);
    }

    private function importRechargeOrders(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_order_recharge')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];

        $this->legacy()->table('hy_order_recharge')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds, $franchiseeIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'recharge_order_no' => trim((string) ($row->out_trade_no ?? '')) ?: ('legacy-recharge-order-' . $row->id),
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? 0,
                    'franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? 0,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? 0,
                    'recharge_plan_id' => null,
                    'pay_amount' => $this->decimal($row->pay_money ?? 0),
                    'gift_amount' => '0.00',
                    'credited_total_amount' => $this->decimal($row->pay_money ?? 0),
                    'payable_amount' => $this->decimal($row->pay_money ?? 0),
                    'status' => ((int) ($row->status ?? 0)) >= 2 ? 'paid' : 'wait_pay',
                    'payment_order_no' => trim((string) ($row->out_trade_no ?? '')) ?: null,
                    'payment_transaction_no' => trim((string) ($row->transaction_id ?? '')) ?: null,
                    'out_trade_no' => trim((string) ($row->out_trade_no ?? '')) ?: null,
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? null),
                    'wallet_transaction_id' => null,
                    'first_recharge_applied' => false,
                    'legacy_order_recharge_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                    'deleted_at' => null,
                ];
            }
        });

        $this->chunkedUpsert('recharge_orders', $rows, ['recharge_order_no'], [
            'user_id', 'franchisee_id', 'store_id', 'pay_amount', 'credited_total_amount', 'payable_amount',
            'status', 'payment_order_no', 'payment_transaction_no', 'out_trade_no', 'paid_at', 'legacy_order_recharge_id', 'updated_at', 'deleted_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_order_recharge',
            (string) $row['legacy_order_recharge_id'],
            'HYORDERRECHARGE-' . $row['legacy_order_recharge_id'],
            'recharge_orders',
            (string) $row['recharge_order_no'],
            (string) $row['recharge_order_no']
        ), $rows));

        return count($rows);
    }

    private function importCardExchangeLogs(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_card_exchange_log')) {
            return 0;
        }

        $memberBenefitIds = DB::table('member_benefits')->pluck('id', 'legacy_card_id')->all();
        $templateIds = DB::table('benefit_templates')->pluck('id', 'legacy_card_id')->all();
        $userIds = $this->userIdMap();
        $rows = [];

        $this->legacy()->table('hy_card_exchange_log')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $memberBenefitIds, $templateIds, $userIds): void {
            foreach ($items as $row) {
                $memberBenefitId = $memberBenefitIds[(int) ($row->member_card_id ?? 0)] ?? null;
                $rows[] = [
                    'usage_no' => 'legacy-benefit-usage-' . $row->id,
                    'member_benefit_id' => $memberBenefitId ?? 0,
                    'benefit_no' => 'legacy-benefit-' . (int) ($row->member_card_id ?? 0),
                    'template_id' => $templateIds[(int) ($row->card_id ?? 0)] ?? null,
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? 0,
                    'action_type' => 'use',
                    'quantity' => 1,
                    'before_balance' => 1,
                    'after_balance' => 0,
                    'source_module' => 'legacy_import',
                    'source_type' => 'hy_card_exchange_log',
                    'source_id' => (string) $row->id,
                    'source_no' => 'legacy-benefit-usage-' . $row->id,
                    'idempotency_key' => 'legacy-benefit-usage-' . $row->id,
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'remark' => trim((string) ($row->card_name ?? '')),
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('benefit_usage_logs', $rows, ['usage_no'], [
            'member_benefit_id', 'template_id', 'user_id', 'action_type', 'source_module', 'source_type',
            'source_id', 'remark', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_card_exchange_log',
            str_replace('legacy-benefit-usage-', '', (string) $row['usage_no']),
            'HYCARDEXCHANGE-' . str_replace('legacy-benefit-usage-', '', (string) $row['usage_no']),
            'benefit_usage_logs',
            (string) $row['usage_no'],
            (string) $row['usage_no']
        ), $rows));

        return count($rows);
    }

    private function importFranchiseeWallets(int $batchId): int
    {
        $rows = $this->legacy()->table('hy_com')->get()->flatMap(function (object $row): array {
            return [
                [
                    'franchisee_id' => $this->franchiseeIdMap()[(int) $row->id] ?? 0,
                    'wallet_type' => 'settlement',
                    'opening_balance' => $this->decimal($row->balance ?? 0),
                    'available_balance' => $this->decimal($row->balance ?? 0),
                    'frozen_balance' => '0.00',
                    'total_posted_amount' => $this->decimal($row->balance ?? 0),
                    'total_withdrawn_amount' => '0.00',
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'disabled',
                    'legacy_com_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ],
                [
                    'franchisee_id' => $this->franchiseeIdMap()[(int) $row->id] ?? 0,
                    'wallet_type' => 'agent',
                    'opening_balance' => $this->decimal($row->agent_balance ?? 0),
                    'available_balance' => $this->decimal($row->agent_balance ?? 0),
                    'frozen_balance' => '0.00',
                    'total_posted_amount' => $this->decimal($row->agent_balance ?? 0),
                    'total_withdrawn_amount' => '0.00',
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'disabled',
                    'legacy_com_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ],
            ];
        })->all();

        $this->chunkedUpsert('franchisee_wallets', $rows, ['franchisee_id', 'wallet_type'], [
            'opening_balance', 'available_balance', 'total_posted_amount', 'status', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($rows as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_com',
                (string) $row['legacy_com_id'],
                'HYCOMWALLET-' . $row['legacy_com_id'] . '-' . $row['wallet_type'],
                'franchisee_wallets',
                (string) $row['franchisee_id'] . ':' . $row['wallet_type'],
                (string) $row['franchisee_id'] . ':' . $row['wallet_type']
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importFranchiseeWalletTransactions(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_com_balance')) {
            return 0;
        }

        $wallets = DB::table('franchisee_wallets')->get()->keyBy(fn (object $row): string => $row->franchisee_id . ':' . $row->wallet_type);
        $franchiseeIds = $this->franchiseeIdMap();
        $rows = [];

        $this->legacy()->table('hy_com_balance')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $wallets, $franchiseeIds): void {
            foreach ($items as $row) {
                $franchiseeId = $franchiseeIds[(int) ($row->com_id ?? 0)] ?? 0;
                $walletType = ((int) ($row->is_agent ?? 0)) === 1 ? 'agent' : 'settlement';
                $wallet = $wallets[$franchiseeId . ':' . $walletType] ?? null;
                $before = $this->decimal($row->old ?? 0);
                $after = $this->decimal($row->surplus ?? 0);
                $rows[] = [
                    'transaction_no' => 'legacy-franchisee-wallet-' . $row->id,
                    'wallet_id' => $wallet->id ?? 0,
                    'franchisee_id' => $franchiseeId,
                    'wallet_type' => $walletType,
                    'transaction_type' => ((int) ($row->type ?? 1)) === 1 ? 'credit' : 'debit',
                    'amount' => $this->decimal(abs((float) ($row->number ?? 0))),
                    'before_available_balance' => $before,
                    'after_available_balance' => $after,
                    'before_frozen_balance' => '0.00',
                    'after_frozen_balance' => '0.00',
                    'source_module' => 'legacy_import',
                    'source_type' => 'hy_com_balance',
                    'source_id' => (string) $row->id,
                    'idempotency_key' => 'legacy-franchisee-wallet-' . $row->id,
                    'related_transaction_id' => null,
                    'remark' => trim((string) ($row->remark ?? '')),
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('franchisee_wallet_transactions', $rows, ['transaction_no'], [
            'wallet_id', 'franchisee_id', 'wallet_type', 'transaction_type', 'amount',
            'before_available_balance', 'after_available_balance', 'source_type', 'source_id', 'remark', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_com_balance',
            str_replace('legacy-franchisee-wallet-', '', (string) $row['transaction_no']),
            'HYCOMBAL-' . str_replace('legacy-franchisee-wallet-', '', (string) $row['transaction_no']),
            'franchisee_wallet_transactions',
            (string) $row['transaction_no'],
            (string) $row['transaction_no']
        ), $rows));

        return count($rows);
    }

    private function importSettlementEntries(int $batchId, int $chunk): int
    {
        $rows = [];
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();

        if ($this->legacyHasTable('hy_balance_detail')) {
            $this->legacy()->table('hy_balance_detail')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $franchiseeIds, $storeIds): void {
                foreach ($items as $row) {
                    $rows[] = [
                        'entry_no' => 'legacy-settlement-detail-' . $row->id,
                        'entry_type' => ((int) ($row->type ?? 1)) === 1 ? 'order_completion' : 'manual_adjustment',
                        'status' => 'posted',
                        'franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? null,
                        'agent_franchisee_id' => null,
                        'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                        'rule_id' => null,
                        'rule_version_id' => null,
                        'rule_code' => null,
                        'rule_version_no' => null,
                        'order_no' => null,
                        'gross_amount' => $this->decimal($row->amount ?? 0),
                        'platform_amount' => '0.00',
                        'franchisee_amount' => $this->decimal($row->amount ?? 0),
                        'agent_amount' => '0.00',
                        'source_module' => 'legacy_import',
                        'source_type' => 'hy_balance_detail',
                        'source_id' => (string) $row->id,
                        'related_entry_id' => null,
                        'metadata' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                        'updated_at' => now(),
                    ];
                }
            });
        }

        if ($this->legacyHasTable('hy_com_commission')) {
            $this->legacy()->table('hy_com_commission')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $franchiseeIds, $storeIds): void {
                foreach ($items as $row) {
                    $rows[] = [
                        'entry_no' => 'legacy-com-commission-' . $row->id,
                        'entry_type' => 'commission',
                        'status' => ((int) ($row->status ?? 1)) === 2 ? 'posted' : 'pending_posting',
                        'franchisee_id' => ((int) ($row->is_agent ?? 0)) === 1 ? null : ($franchiseeIds[(int) ($row->com_id ?? 0)] ?? null),
                        'agent_franchisee_id' => ((int) ($row->is_agent ?? 0)) === 1 ? ($franchiseeIds[(int) ($row->com_id ?? 0)] ?? null) : null,
                        'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                        'rule_id' => null,
                        'rule_version_id' => null,
                        'rule_code' => null,
                        'rule_version_no' => null,
                        'order_no' => null,
                        'gross_amount' => $this->decimal($row->money ?? 0),
                        'platform_amount' => '0.00',
                        'franchisee_amount' => ((int) ($row->is_agent ?? 0)) === 1 ? '0.00' : $this->decimal($row->money ?? 0),
                        'agent_amount' => ((int) ($row->is_agent ?? 0)) === 1 ? $this->decimal($row->money ?? 0) : '0.00',
                        'source_module' => 'legacy_import',
                        'source_type' => 'hy_com_commission',
                        'source_id' => (string) $row->id,
                        'related_entry_id' => null,
                        'metadata' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                        'updated_at' => now(),
                    ];
                }
            });
        }

        if ($this->legacyHasTable('hy_hx_commission')) {
            $this->legacy()->table('hy_hx_commission')->orderBy('id')->chunk($chunk, function ($items) use (&$rows): void {
                foreach ($items as $row) {
                    $rows[] = [
                        'entry_no' => 'legacy-hx-commission-' . $row->id,
                        'entry_type' => 'verification_commission',
                        'status' => 'posted',
                        'franchisee_id' => null,
                        'agent_franchisee_id' => null,
                        'store_id' => null,
                        'rule_id' => null,
                        'rule_version_id' => null,
                        'rule_code' => null,
                        'rule_version_no' => null,
                        'order_no' => null,
                        'gross_amount' => $this->decimal($row->commission ?? 0),
                        'platform_amount' => '0.00',
                        'franchisee_amount' => $this->decimal($row->commission ?? 0),
                        'agent_amount' => '0.00',
                        'source_module' => 'legacy_import',
                        'source_type' => 'hy_hx_commission',
                        'source_id' => (string) $row->id,
                        'related_entry_id' => null,
                        'metadata' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                        'updated_at' => now(),
                    ];
                }
            });
        }

        $this->chunkedUpsert('settlement_entries', $rows, ['entry_no'], [
            'entry_type', 'status', 'franchisee_id', 'agent_franchisee_id', 'store_id',
            'gross_amount', 'franchisee_amount', 'agent_amount', 'source_type', 'source_id', 'metadata', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($rows as $row) {
            $sourceType = (string) $row['source_type'];
            $sourceId = (string) $row['source_id'];
            $legacyTable = $sourceType;
            $mappingRows[] = $this->mappingRow(
                $batchId,
                $legacyTable,
                $sourceId,
                strtoupper($legacyTable) . '-' . $sourceId,
                'settlement_entries',
                (string) $row['entry_no'],
                (string) $row['entry_no']
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importFranchiseeWithdraws(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_com_withdraw')) {
            return 0;
        }

        $franchiseeIds = $this->franchiseeIdMap();
        $wallets = DB::table('franchisee_wallets')->get()->keyBy(fn (object $row): string => $row->franchisee_id . ':' . $row->wallet_type);
        $requestRows = [];
        $payoutRows = [];

        $this->legacy()->table('hy_com_withdraw')->orderBy('id')->chunk($chunk, function ($items) use (&$requestRows, &$payoutRows, $franchiseeIds, $wallets): void {
            foreach ($items as $row) {
                $franchiseeId = $franchiseeIds[(int) ($row->com_id ?? 0)] ?? 0;
                $walletType = ((int) ($row->is_agent ?? 0)) === 1 ? 'agent' : 'settlement';
                $wallet = $wallets[$franchiseeId . ':' . $walletType] ?? null;
                $requestNo = trim((string) ($row->partner_trade_no ?? '')) ?: ('legacy-withdraw-' . $row->id);
                $status = match ((int) ($row->status ?? 1)) {
                    2 => 'paid',
                    3 => 'approved',
                    4 => 'rejected',
                    5, 6 => 'failed',
                    default => 'pending_review',
                };

                $requestRows[] = [
                    'request_no' => $requestNo,
                    'franchisee_id' => $franchiseeId,
                    'wallet_id' => $wallet->id ?? null,
                    'wallet_type' => $walletType,
                    'amount' => $this->decimal($row->money ?? 0),
                    'fee_amount' => $this->decimal($row->fee ?? 0),
                    'net_amount' => $this->decimal($row->arrival_money ?? 0),
                    'status' => $status,
                    'freeze_transaction_id' => null,
                    'release_transaction_id' => null,
                    'approved_by' => null,
                    'rejected_by' => null,
                    'requested_at' => $this->fromTimestamp($row->create_time ?? null),
                    'approved_at' => null,
                    'rejected_at' => ((int) ($row->status ?? 0)) === 4 ? $this->fromTimestamp($row->success_time ?? null) : null,
                    'idempotency_key' => 'legacy-franchisee-withdraw-' . $row->id,
                    'remark' => trim((string) ($row->des ?? '')),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ];

                $payoutRows[] = [
                    'request_no' => $requestNo,
                    'payout_no' => 'legacy-franchisee-payout-' . $row->id,
                    'status' => match ((int) ($row->status ?? 1)) {
                        2 => 'succeeded',
                        3 => 'processing',
                        5, 6 => 'failed',
                        default => 'pending',
                    },
                    'channel_type' => match ((int) ($row->type ?? 1)) {
                        2 => 'wechat',
                        3 => 'bank',
                        default => 'alipay',
                    },
                    'external_trade_no' => trim((string) ($row->payment_no ?? '')) ?: null,
                    'submitted_amount' => $this->decimal($row->money ?? 0),
                    'paid_amount' => $this->decimal($row->arrival_money ?? 0),
                    'wallet_transaction_id' => null,
                    'channel_payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'processed_at' => $this->fromTimestamp($row->success_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('withdraw_requests', $requestRows, ['request_no'], [
            'franchisee_id', 'wallet_id', 'wallet_type', 'amount', 'fee_amount', 'net_amount',
            'status', 'requested_at', 'remark', 'updated_at',
        ]);

        $requestIdMap = DB::table('withdraw_requests')->pluck('id', 'request_no')->all();
        foreach ($payoutRows as &$row) {
            $row['withdraw_request_id'] = $requestIdMap[$row['request_no']] ?? null;
        }
        unset($row);

        $this->chunkedUpsert('withdraw_payout_records', $payoutRows, ['payout_no'], [
            'withdraw_request_id', 'request_no', 'status', 'channel_type', 'external_trade_no',
            'submitted_amount', 'paid_amount', 'channel_payload', 'processed_at', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($requestRows as $row) {
            $legacyId = str_replace('legacy-withdraw-', '', (string) $row['request_no']);
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_com_withdraw',
                $legacyId,
                'HYCOMWITHDRAW-' . $legacyId,
                'withdraw_requests',
                (string) $row['request_no'],
                (string) $row['request_no']
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($requestRows);
    }

    private function importMemberCommissions(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_commission')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_member_commission')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'transaction_no' => 'legacy-member-commission-' . $row->id,
                    'direction' => ((int) ($row->type ?? 1)) === 1 ? 'credit' : 'debit',
                    'transaction_type' => ((int) ($row->cate ?? 1)) === 2 ? 'withdraw' : 'commission',
                    'amount' => $this->decimal($row->number ?? 0),
                    'status' => ((int) ($row->status ?? 1)) === 2 ? 'posted' : 'pending',
                    'order_no' => null,
                    'legacy_commission_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('user_commission_transactions', $rows, ['transaction_no'], [
            'user_id', 'direction', 'transaction_type', 'amount', 'status', 'payload', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_commission',
            (string) $row['legacy_commission_id'],
            'HYMEMBERCOMMISSION-' . $row['legacy_commission_id'],
            'user_commission_transactions',
            (string) $row['transaction_no'],
            (string) $row['transaction_no']
        ), $rows));

        return count($rows);
    }

    private function importMemberWithdraws(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_withdraw')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_member_withdraw')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $requestNo = trim((string) ($row->partner_trade_no ?? '')) ?: ('legacy-member-withdraw-' . $row->id);
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'request_no' => $requestNo,
                    'amount' => $this->decimal($row->money ?? 0),
                    'fee_amount' => $this->decimal($row->fee ?? 0),
                    'net_amount' => $this->decimal($row->arrival_money ?? 0),
                    'withdraw_channel' => ((int) ($row->account_type ?? 1)) === 2 ? 'wechat' : 'alipay',
                    'status' => match ((int) ($row->status ?? 1)) {
                        2 => 'paid',
                        4 => 'rejected',
                        default => 'pending_review',
                    },
                    'recipient_name' => trim((string) ($row->realname ?? '')) ?: null,
                    'recipient_account' => trim((string) ($row->account ?? '')) ?: null,
                    'payment_no' => trim((string) ($row->payment_no ?? '')) ?: null,
                    'reject_reason' => trim((string) ($row->des ?? '')) ?: null,
                    'legacy_withdraw_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'requested_at' => $this->fromTimestamp($row->create_time ?? null),
                    'completed_at' => $this->fromTimestamp($row->success_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('user_withdraw_requests', $rows, ['request_no'], [
            'user_id', 'amount', 'fee_amount', 'net_amount', 'withdraw_channel', 'status', 'recipient_name',
            'recipient_account', 'payment_no', 'reject_reason', 'payload', 'requested_at', 'completed_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_withdraw',
            (string) $row['legacy_withdraw_id'],
            'HYMEMBERWITHDRAW-' . $row['legacy_withdraw_id'],
            'user_withdraw_requests',
            (string) $row['request_no'],
            (string) $row['request_no']
        ), $rows));

        return count($rows);
    }

    private function importMemberAddresses(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_address')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_member_address')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'receiver_name' => trim((string) ($row->name ?? '')) ?: null,
                    'receiver_mobile' => trim((string) ($row->phone ?? '')) ?: null,
                    'province' => trim((string) ($row->province ?? '')) ?: null,
                    'city' => trim((string) ($row->city ?? '')) ?: null,
                    'district' => trim((string) ($row->region ?? '')) ?: null,
                    'address_line' => trim((string) ($row->detail ?? '')) ?: null,
                    'is_default' => ((int) ($row->is_default ?? 0)) === 1,
                    'legacy_address_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('member_addresses', $rows, ['legacy_address_id'], [
            'user_id', 'receiver_name', 'receiver_mobile', 'province', 'city', 'district',
            'address_line', 'is_default', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_address',
            (string) $row['legacy_address_id'],
            'HYMEMBERADDRESS-' . $row['legacy_address_id'],
            'member_addresses',
            (string) $row['legacy_address_id'],
            'member-address-' . $row['legacy_address_id']
        ), $rows));

        return count($rows);
    }

    private function importMemberLoginLogs(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_login')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_member_login')->orderBy('member_id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'login_channel' => 'miniapp',
                    'last_login_at' => $this->fromTimestamp($row->last_login_time ?? null),
                    'last_active_at' => $this->fromTimestamp($row->last_handle_time ?? null),
                    'legacy_session_key' => trim((string) ($row->session_key ?? '')) ?: null,
                    'legacy_member_id' => (int) $row->member_id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('member_login_logs', $rows, ['legacy_member_id'], [
            'user_id', 'last_login_at', 'last_active_at', 'legacy_session_key', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_login',
            (string) $row['legacy_member_id'],
            'HYMEMBERLOGIN-' . $row['legacy_member_id'],
            'member_login_logs',
            (string) $row['legacy_member_id'],
            'member-login-' . $row['legacy_member_id']
        ), $rows));

        return count($rows);
    }

    private function importMemberActivityRecords(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_online_record')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];

        $this->legacy()->table('hy_member_online_record')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds, $franchiseeIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'franchisee_id' => null,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'activity_type' => 'online_record_' . (int) ($row->cate ?? 0),
                    'direction' => ((int) ($row->type ?? 1)) === 1 ? 'credit' : 'debit',
                    'amount' => $this->decimal($row->amount ?? 0, 4),
                    'source_table' => 'hy_member_online_record',
                    'source_pk' => (string) $row->id,
                    'order_no' => null,
                    'remark' => trim((string) ($row->remark ?? '')) ?: null,
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null),
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('member_activity_records', $rows, ['source_table', 'source_pk'], [
            'user_id', 'store_id', 'activity_type', 'direction', 'amount', 'remark', 'occurred_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_online_record',
            (string) $row['source_pk'],
            'HYMEMBERONLINE-' . $row['source_pk'],
            'member_activity_records',
            (string) $row['source_pk'],
            'member-activity-' . $row['source_pk']
        ), $rows));

        return count($rows);
    }

    private function importSignInRecords(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_member_sign')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_member_sign')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $signAt = $this->fromTimestamp($row->create_time ?? null) ?? now();
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? 0,
                    'sign_date' => $signAt->toDateString(),
                    'sign_at' => $signAt,
                    'sign_channel' => 'legacy_sign',
                    'reward_points' => (int) round((float) ($row->integral ?? 0)),
                    'streak_days' => 1,
                    'bonus_type' => 'normal',
                    'bonus_points' => 0,
                    'rule_snapshot' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'points_transaction_id' => null,
                    'idempotency_key' => 'legacy-sign-' . $row->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('sign_in_records', $rows, ['idempotency_key'], [
            'user_id', 'sign_date', 'sign_at', 'reward_points', 'rule_snapshot', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_member_sign',
            str_replace('legacy-sign-', '', (string) $row['idempotency_key']),
            'HYMEMBERSIGN-' . str_replace('legacy-sign-', '', (string) $row['idempotency_key']),
            'sign_in_records',
            (string) $row['idempotency_key'],
            (string) $row['idempotency_key']
        ), $rows));

        return count($rows);
    }

    private function importContentItems(int $batchId, int $chunk): int
    {
        $rows = [];
        $append = function (string $table, string $contentType, string $placementCode, string $titleField, string $bodyField = '', string $coverField = '', string $linkField = '', string $sortField = 'sort') use (&$rows): void {
            if (! $this->legacyHasTable($table)) {
                return;
            }

            $this->legacy()->table($table)->orderBy($table === 'hy_article_classify' ? 'article_classify_id' : 'id')->chunk(500, function ($items) use (&$rows, $table, $contentType, $placementCode, $titleField, $bodyField, $coverField, $linkField, $sortField): void {
                foreach ($items as $row) {
                    $legacyPkField = $table === 'hy_article_classify' ? 'article_classify_id' : 'id';
                    $legacyPk = (int) $row->{$legacyPkField};
                    $rows[] = [
                        'content_type' => $contentType,
                        'placement_code' => $placementCode,
                        'title' => trim((string) ($row->{$titleField} ?? ($contentType . '-' . $legacyPk))) ?: ($contentType . '-' . $legacyPk),
                        'slug' => $table . '-' . $legacyPk,
                        'summary' => trim((string) ($row->des ?? $row->content ?? '')) ?: null,
                        'cover_image_url' => $coverField !== '' ? (trim((string) ($row->{$coverField} ?? '')) ?: null) : null,
                        'link_url' => $linkField !== '' ? (trim((string) ($row->{$linkField} ?? '')) ?: null) : null,
                        'link_label' => null,
                        'body' => $bodyField !== '' ? (string) ($row->{$bodyField} ?? '') : null,
                        'status' => ((int) ($row->status ?? 1)) === 0 ? 'offline' : 'published',
                        'sort_order' => (int) ($row->{$sortField} ?? 0),
                        'display_scope_type' => 'platform',
                        'display_scope_store_ids' => null,
                        'tags' => null,
                        'payload' => json_encode([
                            'legacy_table' => $table,
                            'legacy_pk' => $legacyPk,
                            'legacy_row' => (array) $row,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'publish_at' => $this->fromTimestamp($row->create_time ?? null),
                        'offline_at' => null,
                        'created_by' => null,
                        'updated_by' => null,
                        'published_by' => null,
                        'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                        'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                        'deleted_at' => null,
                    ];
                }
            });
        };

        $append('hy_article_classify', 'article_category', 'article.category', 'classify_name', '', 'cover', '', 'sort');
        $append('hy_articles', 'article', 'article.list', 'title', 'detail', 'cover', 'url', 'sort');
        $append('hy_banner', 'banner', 'banner.home', 'title', '', 'cover', 'link', 'sort');
        $append('hy_notice', 'notice', 'notice.platform', 'title', 'content', '', '', 'id');
        $append('hy_faq', 'faq', 'faq.platform', 'issue', 'answer', '', '', 'sort');

        foreach ($rows as $row) {
            DB::table('content_items')->updateOrInsert(
                ['slug' => $row['slug']],
                $row
            );
        }

        $mappingRows = [];
        foreach ($rows as $row) {
            $payload = json_decode((string) $row['payload'], true);
            $legacyTable = (string) ($payload['legacy_table'] ?? '');
            $legacyPk = (string) ($payload['legacy_pk'] ?? '');
            $mappingRows[] = $this->mappingRow(
                $batchId,
                $legacyTable,
                $legacyPk,
                strtoupper($legacyTable) . '-' . $legacyPk,
                'content_items',
                (string) $row['slug'],
                (string) $row['slug']
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importSystemConfigs(int $batchId): int
    {
        if (! $this->legacyHasTable('hy_config')) {
            return 0;
        }

        $rows = $this->legacy()->table('hy_config')->get()->map(function (object $row): array {
            return [
                'group_code' => 'legacy',
                'config_key' => trim((string) ($row->varname ?? ('config_' . $row->id))),
                'value_type' => ((int) ($row->model ?? 1)) === 2 ? 'string' : 'string',
                'value_json' => json_encode(['value' => $row->value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_secret' => false,
                'risk_level' => 'low',
                'client_surface' => 'shared',
                'description' => trim((string) ($row->name ?? '')) ?: null,
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
            ];
        })->all();

        $this->chunkedUpsert('system_config_entries', $rows, ['group_code', 'config_key'], [
            'value_type', 'value_json', 'description', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($this->legacy()->table('hy_config')->get() as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_config',
                (string) $row->id,
                'HYCONFIG-' . $row->id,
                'system_config_entries',
                'legacy:' . trim((string) ($row->varname ?? ('config_' . $row->id))),
                'legacy:' . trim((string) ($row->varname ?? ('config_' . $row->id)))
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importMessages(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_message')) {
            return 0;
        }

        DB::table('message_templates')->updateOrInsert(
            ['template_code' => 'legacy.system_message'],
            [
                'template_name' => 'Legacy System Message',
                'channel' => 'system_message',
                'status' => 'active',
                'title' => 'Legacy Message',
                'content' => null,
                'payload' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $templateId = (int) DB::table('message_templates')->where('template_code', 'legacy.system_message')->value('id');
        $userIds = $this->userIdMap();
        $rows = [];

        $this->legacy()->table('hy_message')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $templateId, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'notice_no' => 'legacy-message-' . $row->id,
                    'template_id' => $templateId,
                    'channel' => 'system_message',
                    'receiver_type' => 'user',
                    'receiver_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'title' => trim((string) ($row->title ?? '系统消息')) ?: '系统消息',
                    'content' => trim((string) ($row->content ?? '')) ?: null,
                    'status' => ((int) ($row->status ?? 1)) === 0 ? 'read' : 'delivered',
                    'source_table' => 'hy_message',
                    'source_pk' => (string) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'sent_at' => $this->fromTimestamp($row->create_time ?? null),
                    'read_at' => ((int) ($row->status ?? 1)) === 0 ? ($this->fromTimestamp($row->create_time ?? null) ?? now()) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('notification_records', $rows, ['notice_no'], [
            'template_id', 'receiver_id', 'title', 'content', 'status', 'source_table', 'source_pk',
            'payload', 'sent_at', 'read_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_message',
            (string) $row['source_pk'],
            'HYMESSAGE-' . $row['source_pk'],
            'notification_records',
            (string) $row['notice_no'],
            (string) $row['notice_no']
        ), $rows));

        return count($rows);
    }

    private function importFeedback(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_feedback')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_feedback')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'contact_name' => trim((string) ($row->name ?? '')) ?: null,
                    'contact_mobile' => trim((string) ($row->phone ?? '')) ?: null,
                    'content' => trim((string) ($row->content ?? '')) ?: null,
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'open' : 'closed',
                    'legacy_feedback_id' => (int) $row->id,
                    'submitted_at' => $this->fromTimestamp($row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('feedback_records', $rows, ['legacy_feedback_id'], [
            'user_id', 'contact_name', 'contact_mobile', 'content', 'status', 'submitted_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_feedback',
            (string) $row['legacy_feedback_id'],
            'HYFEEDBACK-' . $row['legacy_feedback_id'],
            'feedback_records',
            (string) $row['legacy_feedback_id'],
            'feedback-' . $row['legacy_feedback_id']
        ), $rows));

        return count($rows);
    }

    private function importSmsLogs(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_sms_logs')) {
            return 0;
        }

        $rows = [];
        $this->legacy()->table('hy_sms_logs')->orderBy('id')->chunk($chunk, function ($items) use (&$rows): void {
            foreach ($items as $row) {
                $rows[] = [
                    'mobile' => trim((string) ($row->mobile ?? '')) ?: null,
                    'content' => trim((string) ($row->content ?? '')) ?: null,
                    'legacy_sms_log_id' => (int) $row->id,
                    'sent_at' => $this->fromTimestamp($row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('sms_delivery_logs', $rows, ['legacy_sms_log_id'], [
            'mobile', 'content', 'sent_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_sms_logs',
            (string) $row['legacy_sms_log_id'],
            'HYSMSLOG-' . $row['legacy_sms_log_id'],
            'sms_delivery_logs',
            (string) $row['legacy_sms_log_id'],
            'sms-log-' . $row['legacy_sms_log_id']
        ), $rows));

        return count($rows);
    }

    private function importSmsCodeRecords(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_sms_validate')) {
            return 0;
        }

        $rows = [];
        $this->legacy()->table('hy_sms_validate')->orderBy('id')->chunk($chunk, function ($items) use (&$rows): void {
            foreach ($items as $row) {
                $rows[] = [
                    'mobile' => trim((string) ($row->mobile ?? '')) ?: null,
                    'code' => trim((string) ($row->code ?? '')) ?: null,
                    'valid_minutes' => (int) ($row->max_validate_time ?? 5),
                    'issued_at' => $this->fromTimestamp($row->last_time ?? null),
                    'resend_at' => $this->fromTimestamp($row->resend_time ?? null),
                    'legacy_sms_validate_id' => (int) $row->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('sms_code_records', $rows, ['legacy_sms_validate_id'], [
            'mobile', 'code', 'valid_minutes', 'issued_at', 'resend_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_sms_validate',
            (string) $row['legacy_sms_validate_id'],
            'HYSMSVALIDATE-' . $row['legacy_sms_validate_id'],
            'sms_code_records',
            (string) $row['legacy_sms_validate_id'],
            'sms-validate-' . $row['legacy_sms_validate_id']
        ), $rows));

        return count($rows);
    }

    private function importMerchantPermissions(int $batchId): int
    {
        if (! $this->legacyHasTable('hy_permission')) {
            return 0;
        }

        $rows = $this->legacy()->table('hy_permission')->get()->map(function (object $row): array {
            $path = trim((string) ($row->path ?? ''));
            $domain = $path !== '' ? explode('/', trim($path, '/'))[0] : null;

            return [
                'permission_code' => 'legacy.permission.' . $row->id,
                'permission_name' => trim((string) ($row->name ?? ('Permission #' . $row->id))) ?: ('Permission #' . $row->id),
                'permission_scope' => str_contains($path, 'admin/') ? 'menu' : 'action',
                'resource_domain' => $domain,
                'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                'description' => trim((string) ($row->description ?? '')) ?: null,
                'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                'updated_at' => now(),
            ];
        })->all();

        $this->chunkedUpsert('merchant_permissions', $rows, ['permission_code'], [
            'permission_name', 'permission_scope', 'resource_domain', 'status', 'description', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($this->legacy()->table('hy_permission')->get() as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_permission',
                (string) $row->id,
                'HYPERMISSION-' . $row->id,
                'merchant_permissions',
                'legacy.permission.' . $row->id,
                'legacy.permission.' . $row->id
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importMerchantRoles(int $batchId): int
    {
        if (! $this->legacyHasTable('hy_role')) {
            return 0;
        }

        $rows = $this->legacy()->table('hy_role')->get()->map(function (object $row): array {
            return [
                'role_code' => 'legacy.role.' . $row->id,
                'role_name' => trim((string) ($row->name ?? ('Role #' . $row->id))) ?: ('Role #' . $row->id),
                'role_scope' => 'platform',
                'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                'is_system' => false,
                'description' => trim((string) ($row->description ?? '')) ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->all();

        $this->chunkedUpsert('merchant_roles', $rows, ['role_code'], [
            'role_name', 'status', 'description', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($this->legacy()->table('hy_role')->get() as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_role',
                (string) $row->id,
                'HYROLE-' . $row->id,
                'merchant_roles',
                'legacy.role.' . $row->id,
                'legacy.role.' . $row->id
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($rows);
    }

    private function importMerchantRolePermissions(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_role_permission')) {
            return 0;
        }

        $roleIds = DB::table('merchant_roles')->pluck('id', 'role_code')->all();
        $permissionIds = DB::table('merchant_permissions')->pluck('id', 'permission_code')->all();
        $rows = [];
        $count = 0;

        $this->legacy()->table('hy_role_permission')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, &$count, $roleIds, $permissionIds, $batchId): void {
            foreach ($items as $row) {
                $roleId = $roleIds['legacy.role.' . $row->role_id] ?? null;
                $permissionId = $permissionIds['legacy.permission.' . $row->permission_id] ?? null;
                if ($roleId === null || $permissionId === null) {
                    $this->recordIssue($batchId, 'missing_role_or_permission_mapping', 'medium', 'hy_role_permission', (string) $row->id, 'merchant_role_permissions', null, 'Legacy role permission skipped because target role or permission is missing.', [
                        'role_id' => $row->role_id,
                        'permission_id' => $row->permission_id,
                    ]);
                    continue;
                }
                $rows[] = [
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'grant_source' => 'legacy',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $count++;
            }
        });

        $this->chunkedUpsert('merchant_role_permissions', $rows, ['role_id', 'permission_id'], [
            'grant_source', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($this->legacy()->table('hy_role_permission')->get() as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_role_permission',
                (string) $row->id,
                'HYROLEPERMISSION-' . $row->id,
                'merchant_role_permissions',
                'legacy-role-permission-' . $row->id,
                'legacy-role-permission-' . $row->id
            );
        }
        $this->upsertMappingRows($mappingRows);

        return $count;
    }

    private function importCoachProfiles(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_user')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $rows = [];
        $this->legacy()->table('hy_coach_user')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $userIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'display_name' => trim((string) ($row->nick_name ?? ('Coach #' . $row->id))) ?: ('Coach #' . $row->id),
                    'avatar_url' => trim((string) ($row->heading ?? '')) ?: null,
                    'mobile' => trim((string) ($row->tel ?? '')) ?: null,
                    'gender' => match ((string) ($row->sex ?? '')) {
                        '1' => 'male',
                        '2' => 'female',
                        default => 'unknown',
                    },
                    'level_code' => 'legacy_level_' . ((string) ($row->level ?? '1')),
                    'expected_hourly_price' => $this->decimal($row->hope_price ?? 0),
                    'actual_hourly_price' => $this->decimal($row->actual_price ?? 0),
                    'city_code' => trim((string) ($row->city_code ?? '')) ?: null,
                    'lat' => (float) ($row->lat ?? 0),
                    'lng' => (float) ($row->lng ?? 0),
                    'bio' => trim((string) ($row->content ?? '')) ?: null,
                    'legacy_coach_user_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_profiles', $rows, ['legacy_coach_user_id'], [
            'user_id', 'display_name', 'avatar_url', 'mobile', 'gender', 'level_code', 'expected_hourly_price',
            'actual_hourly_price', 'city_code', 'lat', 'lng', 'bio', 'payload', 'updated_at',
        ]);

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        $accountRows = [];
        foreach ($this->legacy()->table('hy_coach_user')->get() as $row) {
            $profileId = $profileIds[(int) $row->id] ?? null;
            if ($profileId === null) {
                continue;
            }
            $accountRows[] = [
                'coach_profile_id' => $profileId,
                'status' => 'active',
                'identity_no' => trim((string) ($row->id_image ?? '')) ?: null,
                'identity_reverse_no' => trim((string) ($row->id_image_reverse ?? '')) ?: null,
                'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        $this->chunkedUpsert('coach_accounts', $accountRows, ['coach_profile_id'], [
            'status', 'identity_no', 'identity_reverse_no', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_user',
            (string) $row['legacy_coach_user_id'],
            'HYCOACHUSER-' . $row['legacy_coach_user_id'],
            'coach_profiles',
            (string) $row['legacy_coach_user_id'],
            'coach-profile-' . $row['legacy_coach_user_id']
        ), $rows));

        return count($rows);
    }

    private function importCoachImages(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_user_drawing')) {
            return 0;
        }

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        $rows = [];
        $this->legacy()->table('hy_coach_user_drawing')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $profileIds): void {
            foreach ($items as $row) {
                $profileId = $profileIds[(int) ($row->coach_user_id ?? 0)] ?? null;
                if ($profileId === null) {
                    continue;
                }
                $rows[] = [
                    'coach_profile_id' => $profileId,
                    'image_url' => trim((string) ($row->drawing ?? '')) ?: '',
                    'legacy_drawing_id' => (int) $row->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_profile_images', $rows, ['legacy_drawing_id'], [
            'coach_profile_id', 'image_url', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_user_drawing',
            (string) $row['legacy_drawing_id'],
            'HYCOACHDRAWING-' . $row['legacy_drawing_id'],
            'coach_profile_images',
            (string) $row['legacy_drawing_id'],
            'coach-image-' . $row['legacy_drawing_id']
        ), $rows));

        return count($rows);
    }

    private function importCoachStoreBindings(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_user_store')) {
            return 0;
        }

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_coach_user_store')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $profileIds, $storeIds): void {
            foreach ($items as $row) {
                $profileId = $profileIds[(int) ($row->coach_user_id ?? 0)] ?? null;
                if ($profileId === null) {
                    continue;
                }
                $rows[] = [
                    'coach_profile_id' => $profileId,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'commission_amount' => $this->decimal($row->commission ?? 0),
                    'total_income_amount' => $this->decimal($row->sum_price ?? 0),
                    'status' => match ((int) ($row->status ?? 1)) {
                        2 => 'approved',
                        3 => 'rejected',
                        default => 'pending',
                    },
                    'legacy_binding_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_store_bindings', $rows, ['legacy_binding_id'], [
            'coach_profile_id', 'store_id', 'commission_amount', 'total_income_amount', 'status', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_user_store',
            (string) $row['legacy_binding_id'],
            'HYCOACHSTORE-' . $row['legacy_binding_id'],
            'coach_store_bindings',
            (string) $row['legacy_binding_id'],
            'coach-store-' . $row['legacy_binding_id']
        ), $rows));

        return count($rows);
    }

    private function importCoachScheduleSlots(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_user_time')) {
            return 0;
        }

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        $rows = [];
        $this->legacy()->table('hy_coach_user_time')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $profileIds): void {
            foreach ($items as $row) {
                $profileId = $profileIds[(int) ($row->coach_user_id ?? 0)] ?? null;
                if ($profileId === null) {
                    continue;
                }
                $rows[] = [
                    'coach_profile_id' => $profileId,
                    'schedule_type' => ((int) ($row->type ?? 1)) === 2 ? 'workday' : 'weekend',
                    'start_time' => (string) ($row->start_time ?? '00:00:00'),
                    'end_time' => (string) ($row->end_time ?? '00:00:00'),
                    'legacy_slot_id' => (int) $row->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_schedule_slots', $rows, ['legacy_slot_id'], [
            'coach_profile_id', 'schedule_type', 'start_time', 'end_time', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_user_time',
            (string) $row['legacy_slot_id'],
            'HYCOACHSLOT-' . $row['legacy_slot_id'],
            'coach_schedule_slots',
            (string) $row['legacy_slot_id'],
            'coach-slot-' . $row['legacy_slot_id']
        ), $rows));

        return count($rows);
    }

    private function importCoachWalletTransactions(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_user_account')) {
            return 0;
        }

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        foreach ($profileIds as $profileId) {
            DB::table('coach_wallet_accounts')->updateOrInsert(
                ['coach_profile_id' => $profileId],
                [
                    'available_balance' => '0.00',
                    'total_income_amount' => '0.00',
                    'total_withdraw_amount' => '0.00',
                    'total_refund_amount' => '0.00',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
        $walletIds = DB::table('coach_wallet_accounts')->pluck('id', 'coach_profile_id')->all();
        $rows = [];

        $this->legacy()->table('hy_coach_user_account')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $profileIds, $walletIds): void {
            foreach ($items as $row) {
                $profileId = $profileIds[(int) ($row->user_id ?? 0)] ?? null;
                if ($profileId === null) {
                    continue;
                }
                $rows[] = [
                    'coach_wallet_account_id' => $walletIds[$profileId] ?? 0,
                    'coach_profile_id' => $profileId,
                    'transaction_no' => 'legacy-coach-wallet-' . $row->id,
                    'transaction_type' => match ((int) ($row->type ?? 1)) {
                        2 => 'withdraw',
                        3 => 'refund',
                        default => 'income',
                    },
                    'amount' => $this->decimal($row->price ?? 0),
                    'before_balance' => $this->decimal($row->start_price ?? 0),
                    'after_balance' => $this->decimal($row->sum_price ?? 0),
                    'order_no' => null,
                    'legacy_account_log_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_wallet_transactions', $rows, ['transaction_no'], [
            'coach_wallet_account_id', 'coach_profile_id', 'transaction_type', 'amount', 'before_balance',
            'after_balance', 'payload', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_user_account',
            (string) $row['legacy_account_log_id'],
            'HYCOACHACCOUNT-' . $row['legacy_account_log_id'],
            'coach_wallet_transactions',
            (string) $row['transaction_no'],
            (string) $row['transaction_no']
        ), $rows));

        return count($rows);
    }

    private function importCoachOrders(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_order')) {
            return 0;
        }

        $profileIds = DB::table('coach_profiles')->pluck('id', 'legacy_coach_user_id')->all();
        $userIds = $this->userIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_coach_order')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $profileIds, $userIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'order_no' => trim((string) ($row->coach_order ?? ('legacy-coach-order-' . $row->id))),
                    'coach_profile_id' => $profileIds[(int) ($row->coach_user_id ?? 0)] ?? null,
                    'user_id' => $userIds[(int) ($row->member_id ?? 0)] ?? null,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'pay_amount' => $this->decimal($row->price ?? 0),
                    'store_amount' => $this->decimal($row->store_price ?? 0),
                    'coach_amount' => $this->decimal($row->coach_user_price ?? 0),
                    'status' => match ((int) ($row->status ?? 1)) {
                        4 => 'completed',
                        3 => 'in_service',
                        2 => 'paid',
                        1 => 'pending_payment',
                        default => 'cancelled',
                    },
                    'refund_status' => match ((int) ($row->refund ?? 1)) {
                        2 => 'requested',
                        3 => 'succeeded',
                        4 => 'rejected',
                        default => 'none',
                    },
                    'start_at' => $this->fromTimestamp($row->start_time ?? null),
                    'end_at' => $this->fromTimestamp($row->end_time ?? null),
                    'duration_seconds' => (int) ($row->total_time ?? 0),
                    'legacy_order_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_service_orders', $rows, ['order_no'], [
            'coach_profile_id', 'user_id', 'store_id', 'pay_amount', 'store_amount', 'coach_amount',
            'status', 'refund_status', 'start_at', 'end_at', 'duration_seconds', 'legacy_order_id', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_order',
            (string) $row['legacy_order_id'],
            'HYCOACHORDER-' . $row['legacy_order_id'],
            'coach_service_orders',
            (string) $row['order_no'],
            (string) $row['order_no']
        ), $rows));

        return count($rows);
    }

    private function importCoachRefunds(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_coach_refund')) {
            return 0;
        }

        $orderIds = DB::table('coach_service_orders')->pluck('id', 'legacy_order_id')->all();
        $rows = [];
        $this->legacy()->table('hy_coach_refund')->orderBy('orders_id')->chunk($chunk, function ($items) use (&$rows, $orderIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'coach_service_order_id' => $orderIds[(int) ($row->orders_id ?? 0)] ?? null,
                    'refund_no' => trim((string) ($row->out_refund_no ?? ('legacy-coach-refund-' . $row->orders_id))),
                    'refund_amount' => $this->decimal($row->refund_money ?? 0),
                    'status' => match ((int) ($row->status ?? 0)) {
                        1 => 'succeeded',
                        2 => 'failed',
                        default => 'pending',
                    },
                    'channel_refund_no' => trim((string) ($row->refund_id ?? '')) ?: null,
                    'reason' => trim((string) ($row->refund_error ?? '')) ?: null,
                    'legacy_order_id' => (int) ($row->orders_id ?? 0),
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('coach_refunds', $rows, ['legacy_order_id'], [
            'coach_service_order_id', 'refund_no', 'refund_amount', 'status', 'channel_refund_no', 'reason', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_coach_refund',
            (string) $row['legacy_order_id'],
            'HYCOACHREFUND-' . $row['legacy_order_id'],
            'coach_refunds',
            (string) $row['refund_no'],
            (string) $row['refund_no']
        ), $rows));

        return count($rows);
    }

    private function importGoodsSpus(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_goods')) {
            return 0;
        }

        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_goods')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $franchiseeIds, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'spu_no' => 'legacy-goods-spu-' . $row->id,
                    'category_id' => null,
                    'franchisee_id' => $franchiseeIds[(int) ($row->com_id ?? 0)] ?? null,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'goods_name' => trim((string) ($row->goods_name ?? ('Goods #' . $row->id))) ?: ('Goods #' . $row->id),
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'inactive',
                    'goods_type' => ((int) ($row->goods_type ?? 1)) === 2 ? 'points' : 'normal',
                    'price' => $this->decimal($row->price ?? 0),
                    'line_price' => $this->decimal($row->line_price ?? 0),
                    'express_fee' => $this->decimal($row->express_fee ?? 0),
                    'stock_total' => (int) ($row->sku ?? 0),
                    'sales_total' => (int) ($row->total ?? 0),
                    'cover_url' => trim((string) ($row->cover ?? '')) ?: null,
                    'images' => trim((string) ($row->images ?? '')) ?: null,
                    'detail' => (string) ($row->detail ?? ''),
                    'legacy_goods_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('goods_spus', $rows, ['legacy_goods_id'], [
            'franchisee_id', 'store_id', 'goods_name', 'status', 'goods_type', 'price', 'line_price',
            'express_fee', 'stock_total', 'sales_total', 'cover_url', 'images', 'detail', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_goods',
            (string) $row['legacy_goods_id'],
            'HYGOODS-' . $row['legacy_goods_id'],
            'goods_spus',
            (string) $row['spu_no'],
            (string) $row['spu_no']
        ), $rows));

        return count($rows);
    }

    private function importGoodsSkus(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_spec')) {
            return 0;
        }

        $spuIds = DB::table('goods_spus')->pluck('id', 'legacy_goods_id')->all();
        $rows = [];
        $this->legacy()->table('hy_spec')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $spuIds): void {
            foreach ($items as $row) {
                $spuId = $spuIds[(int) ($row->goods_id ?? 0)] ?? null;
                if ($spuId === null) {
                    continue;
                }
                $rows[] = [
                    'spu_id' => $spuId,
                    'sku_no' => 'legacy-goods-sku-' . $row->id,
                    'spec_name' => trim((string) ($row->spec_name ?? '')) ?: null,
                    'stock_total' => (int) ($row->sku ?? 0),
                    'sales_total' => (int) ($row->total ?? 0),
                    'price' => $this->decimal($row->price ?? 0),
                    'line_price' => $this->decimal($row->line_price ?? 0),
                    'image_url' => trim((string) ($row->image ?? '')) ?: null,
                    'legacy_spec_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('goods_skus', $rows, ['legacy_spec_id'], [
            'spu_id', 'sku_no', 'spec_name', 'stock_total', 'sales_total', 'price', 'line_price', 'image_url', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_spec',
            (string) $row['legacy_spec_id'],
            'HYSPEC-' . $row['legacy_spec_id'],
            'goods_skus',
            (string) $row['sku_no'],
            (string) $row['sku_no']
        ), $rows));

        return count($rows);
    }

    private function importGoodsOrders(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_order_goods')) {
            return 0;
        }

        $userIds = $this->userIdMap();
        $franchiseeIds = $this->franchiseeIdMap();
        $storeIds = $this->storeIdMap();
        $spuIds = DB::table('goods_spus')->pluck('id', 'legacy_goods_id')->all();
        $skuIds = DB::table('goods_skus')->pluck('id', 'legacy_spec_id')->all();
        $orderGroups = $this->legacy()->table('hy_order_goods')
            ->selectRaw('orders_id, MAX(member_id) as member_id, MAX(create_time) as create_time, SUM(total_money) as total_amount, SUM(total_integral) as total_points')
            ->groupBy('orders_id')
            ->get();

        $orderRows = [];
        foreach ($orderGroups as $group) {
            $orderRows[] = [
                'order_no' => 'legacy-goods-order-' . $group->orders_id,
                'user_id' => $userIds[(int) ($group->member_id ?? 0)] ?? null,
                'franchisee_id' => null,
                'store_id' => null,
                'status' => 'paid',
                'total_amount' => $this->decimal($group->total_amount ?? 0),
                'total_points' => $this->decimal($group->total_points ?? 0),
                'legacy_order_group_id' => (int) $group->orders_id,
                'payload' => null,
                'ordered_at' => $this->fromTimestamp($group->create_time ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        $this->chunkedUpsert('goods_orders', $orderRows, ['legacy_order_group_id'], [
            'order_no', 'user_id', 'status', 'total_amount', 'total_points', 'ordered_at', 'updated_at',
        ]);
        $orderIds = DB::table('goods_orders')->pluck('id', 'legacy_order_group_id')->all();

        $itemRows = [];
        $this->legacy()->table('hy_order_goods')->orderBy('id')->chunk($chunk, function ($items) use (&$itemRows, $orderIds, $spuIds, $skuIds): void {
            foreach ($items as $row) {
                $itemRows[] = [
                    'goods_order_id' => $orderIds[(int) ($row->orders_id ?? 0)] ?? 0,
                    'spu_id' => $spuIds[(int) ($row->goods_id ?? 0)] ?? null,
                    'sku_id' => $skuIds[(int) ($row->spec_id ?? 0)] ?? null,
                    'goods_name' => trim((string) ($row->goods_name ?? '')) ?: '',
                    'spec_name' => trim((string) ($row->spec ?? '')) ?: null,
                    'quantity' => (int) ($row->num ?? 1),
                    'unit_price' => $this->decimal($row->price ?? 0),
                    'total_amount' => $this->decimal($row->total_money ?? 0),
                    'total_points' => $this->decimal($row->total_integral ?? 0),
                    'legacy_order_goods_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('goods_order_items', $itemRows, ['legacy_order_goods_id'], [
            'goods_order_id', 'spu_id', 'sku_id', 'goods_name', 'spec_name', 'quantity',
            'unit_price', 'total_amount', 'total_points', 'payload', 'updated_at',
        ]);

        $mappingRows = [];
        foreach ($orderRows as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_order_goods',
                (string) $row['legacy_order_group_id'],
                'HYORDERGOODS-GROUP-' . $row['legacy_order_group_id'],
                'goods_orders',
                (string) $row['order_no'],
                (string) $row['order_no']
            );
        }
        foreach ($itemRows as $row) {
            $mappingRows[] = $this->mappingRow(
                $batchId,
                'hy_order_goods',
                (string) $row['legacy_order_goods_id'],
                'HYORDERGOODS-' . $row['legacy_order_goods_id'],
                'goods_order_items',
                (string) $row['legacy_order_goods_id'],
                'goods-order-item-' . $row['legacy_order_goods_id']
            );
        }
        $this->upsertMappingRows($mappingRows);

        return count($orderRows) + count($itemRows);
    }

    private function importLogisticsCompanies(int $batchId): int
    {
        if (! $this->legacyHasTable('hy_logistics')) {
            return 0;
        }

        $rows = $this->legacy()->table('hy_logistics')->get()->map(function (object $row): array {
            return [
                'company_code' => trim((string) ($row->com ?? ('legacy-logistics-' . $row->id))),
                'company_name' => trim((string) ($row->com_name ?? ('Logistics #' . $row->id))),
                'status' => ((int) ($row->status ?? 0)) === 0 ? 'active' : 'inactive',
                'legacy_logistics_id' => (int) $row->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->all();

        $this->chunkedUpsert('logistics_companies', $rows, ['legacy_logistics_id'], [
            'company_code', 'company_name', 'status', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_logistics',
            (string) $row['legacy_logistics_id'],
            'HYLOGISTICS-' . $row['legacy_logistics_id'],
            'logistics_companies',
            (string) $row['company_code'],
            (string) $row['company_code']
        ), $rows));

        return count($rows);
    }

    private function importLogisticsRecords(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_order_logistics')) {
            return 0;
        }

        $orderIds = DB::table('goods_orders')->pluck('id', 'legacy_order_group_id')->all();
        $companyIds = DB::table('logistics_companies')->pluck('id', 'company_code')->all();
        $rows = [];
        $this->legacy()->table('hy_order_logistics')->orderBy('orders_id')->chunk($chunk, function ($items) use (&$rows, $orderIds, $companyIds): void {
            foreach ($items as $row) {
                $code = trim((string) ($row->com_new ?? $row->com_old ?? ''));
                $rows[] = [
                    'goods_order_id' => $orderIds[(int) ($row->orders_id ?? 0)] ?? null,
                    'company_id' => $companyIds[$code] ?? null,
                    'express_no' => trim((string) ($row->express_no ?? '')) ?: null,
                    'consign_no' => trim((string) ($row->consign_no ?? '')) ?: null,
                    'status' => 'legacy_status_' . (int) ($row->status ?? 0),
                    'contact_mobile' => trim((string) ($row->phone ?? '')) ?: null,
                    'legacy_order_id' => (int) ($row->orders_id ?? 0),
                    'track_payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => $this->fromTimestamp($row->update_time ?? $row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('logistics_records', $rows, ['legacy_order_id'], [
            'goods_order_id', 'company_id', 'express_no', 'consign_no', 'status', 'contact_mobile', 'track_payload', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_order_logistics',
            (string) $row['legacy_order_id'],
            'HYORDERLOGISTICS-' . $row['legacy_order_id'],
            'logistics_records',
            (string) $row['legacy_order_id'],
            'logistics-' . $row['legacy_order_id']
        ), $rows));

        return count($rows);
    }

    private function importStoreMonitors(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_monitor')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_store_monitor')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'sn' => trim((string) ($row->sn ?? ('legacy-monitor-' . $row->id))),
                    'is_online' => ((int) ($row->online ?? 0)) === 1,
                    'username' => trim((string) ($row->username ?? '')) ?: null,
                    'password' => trim((string) ($row->password ?? '')) ?: null,
                    'memory_percent' => $this->decimal($row->memory ?? 0),
                    'log_enabled' => ((int) ($row->log_status ?? 0)) === 1,
                    'memory_warning_percent' => $this->decimal($row->memory_warning_val ?? 85),
                    'last_keepalive_at' => $this->fromTimestamp($row->keepalive_time ?? null),
                    'last_reboot_at' => $this->fromTimestamp($row->last_reboot_time ?? null),
                    'legacy_monitor_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_store_monitors', $rows, ['legacy_monitor_id'], [
            'store_id', 'sn', 'is_online', 'username', 'password', 'memory_percent', 'log_enabled',
            'memory_warning_percent', 'last_keepalive_at', 'last_reboot_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_monitor',
            (string) $row['legacy_monitor_id'],
            'HYSTOREMONITOR-' . $row['legacy_monitor_id'],
            'device_store_monitors',
            (string) $row['sn'],
            (string) $row['sn']
        ), $rows));

        return count($rows);
    }

    private function importAccessControllers(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_control')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_store_control')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'name' => trim((string) ($row->name ?? '')) ?: null,
                    'device_no' => trim((string) ($row->device_no ?? '')) ?: null,
                    'external_device_id' => trim((string) ($row->device_id ?? '')) ?: null,
                    'token' => trim((string) ($row->token ?? '')) ?: null,
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'online' : 'offline',
                    'open_status' => ((int) ($row->open_status ?? 0)) === 1,
                    'product_type' => 'legacy_prd_' . (int) ($row->prd_type ?? 0),
                    'registered_at' => $this->fromMillisecondsTimestamp($row->register_time ?? null),
                    'last_alive_at' => $this->fromTimestamp($row->alive_time ?? null),
                    'legacy_control_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_access_controllers', $rows, ['legacy_control_id'], [
            'store_id', 'name', 'device_no', 'external_device_id', 'token', 'status', 'open_status',
            'product_type', 'registered_at', 'last_alive_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_control',
            (string) $row['legacy_control_id'],
            'HYSTORECONTROL-' . $row['legacy_control_id'],
            'device_access_controllers',
            (string) ($row['device_no'] ?? $row['legacy_control_id']),
            (string) ($row['device_no'] ?? $row['legacy_control_id'])
        ), $rows));

        return count($rows);
    }

    private function importAccessLogs(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_control_log')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $controllerIds = DB::table('device_access_controllers')->pluck('id', 'legacy_control_id')->all();
        $rows = [];
        $this->legacy()->table('hy_store_control_log')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds, $controllerIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'access_controller_id' => $controllerIds[(int) ($row->store_control_id ?? 0)] ?? null,
                    'message_id' => trim((string) ($row->msg_id ?? '')) ?: null,
                    'message_type' => trim((string) ($row->msg_type ?? '')) ?: null,
                    'person_identifier' => trim((string) ($row->id_number ?? '')) ?: null,
                    'content' => (string) ($row->content ?? ''),
                    'recognition_photo' => trim((string) ($row->recognition_photo ?? '')) ?: null,
                    'action_code' => trim((string) ($row->action ?? '')) ?: null,
                    'open_state' => ((int) ($row->open_state ?? 1)) === 1 ? 'open' : 'rejected',
                    'legacy_log_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_access_logs', $rows, ['legacy_log_id'], [
            'store_id', 'access_controller_id', 'message_id', 'message_type', 'person_identifier',
            'content', 'recognition_photo', 'action_code', 'open_state', 'payload', 'occurred_at', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_control_log',
            (string) $row['legacy_log_id'],
            'HYSTORECONTROLLOG-' . $row['legacy_log_id'],
            'device_access_logs',
            (string) $row['legacy_log_id'],
            'access-log-' . $row['legacy_log_id']
        ), $rows));

        return count($rows);
    }

    private function importCupboards(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_cupboard_device')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_store_cupboard_device')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'name' => trim((string) ($row->name ?? '')) ?: null,
                    'device_id' => trim((string) ($row->device_id ?? '')) ?: null,
                    'channels_num' => (int) ($row->channels_num ?? 0),
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'active' : 'inactive',
                    'is_online' => ((int) ($row->is_online ?? 0)) === 1,
                    'last_online_at' => $this->fromTimestamp($row->last_online_time ?? null),
                    'last_offline_at' => $this->fromTimestamp($row->last_offline_time ?? null),
                    'legacy_device_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_cupboards', $rows, ['legacy_device_id'], [
            'store_id', 'name', 'device_id', 'channels_num', 'status', 'is_online',
            'last_online_at', 'last_offline_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_cupboard_device',
            (string) $row['legacy_device_id'],
            'HYCUPBOARD-' . $row['legacy_device_id'],
            'device_cupboards',
            (string) ($row['device_id'] ?? $row['legacy_device_id']),
            (string) ($row['device_id'] ?? $row['legacy_device_id'])
        ), $rows));

        return count($rows);
    }

    private function importCupboardDoors(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_cupboard_door')) {
            return 0;
        }

        $cupboardIds = DB::table('device_cupboards')->pluck('id', 'legacy_device_id')->all();
        $storeIds = $this->storeIdMap();
        $roomIds = DB::table('rooms')->pluck('id', 'legacy_carport_id')->all();
        $rows = [];
        $this->legacy()->table('hy_store_cupboard_door')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $cupboardIds, $storeIds, $roomIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'cupboard_id' => $cupboardIds[(int) ($row->cupboard_device_id ?? 0)] ?? null,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'room_id' => $roomIds[(int) ($row->carport_id ?? 0)] ?? null,
                    'channel_no' => (int) ($row->channel_no ?? 0),
                    'name' => trim((string) ($row->name ?? '')) ?: null,
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'inactive',
                    'io_status' => ((int) ($row->io_status ?? 1)) === 1,
                    'lock_status' => ((int) ($row->lock_status ?? 0)) === 1,
                    'io_updated_at' => $this->fromTimestamp($row->io_update_time ?? null),
                    'lock_updated_at' => $this->fromTimestamp($row->lock_update_time ?? null),
                    'legacy_door_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_cupboard_doors', $rows, ['legacy_door_id'], [
            'cupboard_id', 'store_id', 'room_id', 'channel_no', 'name', 'status', 'io_status',
            'lock_status', 'io_updated_at', 'lock_updated_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_cupboard_door',
            (string) $row['legacy_door_id'],
            'HYCUPBOARDDOOR-' . $row['legacy_door_id'],
            'device_cupboard_doors',
            (string) $row['legacy_door_id'],
            'cupboard-door-' . $row['legacy_door_id']
        ), $rows));

        return count($rows);
    }

    private function importFaceBindings(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_store_face')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $controllerIds = DB::table('device_access_controllers')->pluck('id', 'legacy_control_id')->all();
        $rows = [];
        $this->legacy()->table('hy_store_face')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds, $controllerIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'access_controller_id' => $controllerIds[(int) ($row->store_control_id ?? 0)] ?? null,
                    'message_id' => trim((string) ($row->msg_id ?? '')) ?: null,
                    'person_identifier' => trim((string) ($row->id_number ?? '')) ?: null,
                    'person_name' => trim((string) ($row->name ?? '')) ?: null,
                    'priority_level' => 'legacy_priority_' . (int) ($row->priority ?? 0),
                    'is_blacklist' => ((int) ($row->is_blacklist ?? 0)) === 1,
                    'is_visit_prompt' => ((int) ($row->is_visit_prompt ?? 0)) === 1,
                    'is_admin' => ((int) ($row->is_admin ?? 0)) === 1,
                    'recognition_photo' => trim((string) ($row->recognition_photo ?? '')) ?: null,
                    'remark' => trim((string) ($row->remark ?? '')) ?: null,
                    'valid_from' => $this->fromLegacyDateToken($row->valid_date_start ?? null),
                    'valid_until' => $this->fromLegacyDateToken($row->valid_date_end ?? null),
                    'legacy_face_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('device_face_bindings', $rows, ['legacy_face_id'], [
            'store_id', 'access_controller_id', 'message_id', 'person_identifier', 'person_name',
            'priority_level', 'is_blacklist', 'is_visit_prompt', 'is_admin', 'recognition_photo',
            'remark', 'valid_from', 'valid_until', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_store_face',
            (string) $row['legacy_face_id'],
            'HYSTOREFACE-' . $row['legacy_face_id'],
            'device_face_bindings',
            (string) $row['legacy_face_id'],
            'face-binding-' . $row['legacy_face_id']
        ), $rows));

        return count($rows);
    }

    private function importAirconResendJobs(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_aircon_resend')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $rows = [];
        $this->legacy()->table('hy_aircon_resend')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $storeIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'device_id' => null,
                    'device_name' => trim((string) ($row->store_device_name ?? '')) ?: null,
                    'lock_no' => trim((string) ($row->lock_no ?? '')) ?: null,
                    'is_open' => ((int) ($row->is_open ?? 0)) === 1,
                    'send_count' => (int) ($row->send_num ?? 0),
                    'is_received' => ((int) ($row->is_received ?? 0)) === 1,
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'inactive',
                    'comment' => trim((string) ($row->comment ?? '')) ?: null,
                    'legacy_job_id' => (int) $row->id,
                    'last_sent_at' => $this->fromDateTime($row->last_send_datetime ?? null) ?? $this->fromTimestamp($row->last_send_time ?? null),
                    'received_at' => $this->fromDateTime($row->received_time ?? null),
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('device_aircon_resend_jobs', $rows, ['legacy_job_id'], [
            'store_id', 'device_name', 'lock_no', 'is_open', 'send_count', 'is_received', 'status',
            'comment', 'last_sent_at', 'received_at', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_aircon_resend',
            (string) $row['legacy_job_id'],
            'HYAIRCONRESEND-' . $row['legacy_job_id'],
            'device_aircon_resend_jobs',
            (string) $row['legacy_job_id'],
            'aircon-resend-' . $row['legacy_job_id']
        ), $rows));

        return count($rows);
    }

    private function importCaptureRecords(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_carport_capture')) {
            return 0;
        }

        $roomIds = DB::table('rooms')->pluck('id', 'legacy_carport_id')->all();
        $rows = [];
        $this->legacy()->table('hy_carport_capture')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, $roomIds): void {
            foreach ($items as $row) {
                $rows[] = [
                    'room_id' => $roomIds[(int) ($row->carport_id ?? 0)] ?? null,
                    'order_id' => null,
                    'capture_type' => ((int) ($row->type ?? 0)) === 2 ? 'manual_capture' : 'order_finish',
                    'image_url' => trim((string) ($row->img_url ?? '')) ?: null,
                    'send_log_id' => (int) ($row->send_monitor_log_id ?? 0) ?: null,
                    'receive_log_id' => (int) ($row->recv_monitor_log_id ?? 0) ?: null,
                    'send_count' => (int) ($row->send_count ?? 0),
                    'baidu_result' => trim((string) ($row->bd_name ?? '')) ?: null,
                    'baidu_score' => trim((string) ($row->bd_score ?? '')) ?: null,
                    'legacy_capture_id' => (int) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->chunkedUpsert('carport_capture_records', $rows, ['legacy_capture_id'], [
            'room_id', 'capture_type', 'image_url', 'send_log_id', 'receive_log_id', 'send_count',
            'baidu_result', 'baidu_score', 'payload', 'updated_at',
        ]);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_carport_capture',
            (string) $row['legacy_capture_id'],
            'HYCARPORTCAPTURE-' . $row['legacy_capture_id'],
            'carport_capture_records',
            (string) $row['legacy_capture_id'],
            'capture-' . $row['legacy_capture_id']
        ), $rows));

        return count($rows);
    }

    private function importCleaningTasks(int $batchId, int $chunk): int
    {
        if (! $this->legacyHasTable('hy_cleaning')) {
            return 0;
        }

        $storeIds = $this->storeIdMap();
        $roomIds = DB::table('rooms')->pluck('id', 'legacy_carport_id')->all();
        $rows = [];
        $logs = [];
        $this->legacy()->table('hy_cleaning')->orderBy('id')->chunk($chunk, function ($items) use (&$rows, &$logs, $storeIds, $roomIds): void {
            foreach ($items as $row) {
                $taskNo = 'legacy-cleaning-' . $row->id;
                $rows[] = [
                    'task_no' => $taskNo,
                    'store_id' => $storeIds[(int) ($row->store_id ?? 0)] ?? null,
                    'room_id' => $roomIds[(int) ($row->carport_id ?? 0)] ?? null,
                    'order_id' => null,
                    'assigned_merchant_user_id' => null,
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'completed' : 'pending',
                    'task_type' => 'room_turnover',
                    'source_table' => 'hy_cleaning',
                    'source_pk' => (string) $row->id,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'started_at' => $this->fromTimestamp($row->create_time ?? null),
                    'finished_at' => ((int) ($row->status ?? 0)) === 1 ? $this->fromTimestamp($row->update_time ?? null) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $logs[] = [
                    'task_no' => $taskNo,
                    'action_code' => ((int) ($row->status ?? 0)) === 1 ? 'complete' : 'create',
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'remark' => trim((string) ($row->remark ?? '')) ?: null,
                    'payload' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => $this->fromTimestamp($row->update_time ?? $row->create_time ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $this->chunkedUpsert('cleaning_tasks', $rows, ['task_no'], [
            'store_id', 'room_id', 'status', 'payload', 'started_at', 'finished_at', 'updated_at',
        ]);

        $taskIds = DB::table('cleaning_tasks')->pluck('id', 'task_no')->all();
        $logRows = [];
        foreach ($logs as $log) {
            $logRows[] = [
                'cleaning_task_id' => $taskIds[$log['task_no']] ?? 0,
                'action_code' => $log['action_code'],
                'operator_type' => $log['operator_type'],
                'operator_id' => $log['operator_id'],
                'remark' => $log['remark'],
                'payload' => $log['payload'],
                'occurred_at' => $log['occurred_at'],
                'created_at' => $log['created_at'],
                'updated_at' => $log['updated_at'],
            ];
        }
        $this->chunkedInsert('cleaning_task_logs', $logRows);

        $this->upsertMappingRows(array_map(fn (array $row): array => $this->mappingRow(
            $batchId,
            'hy_cleaning',
            (string) $row['source_pk'],
            'HYCLEANING-' . $row['source_pk'],
            'cleaning_tasks',
            (string) $row['task_no'],
            (string) $row['task_no']
        ), $rows));

        return count($rows);
    }

    /**
     * @return array<int|string, int>
     */
    private function userIdMap(): array
    {
        return DB::table('users')->whereNotNull('legacy_member_id')->pluck('id', 'legacy_member_id')->all();
    }

    /**
     * @return array<int|string, int>
     */
    private function franchiseeIdMap(): array
    {
        return DB::table('franchisees')->whereNotNull('legacy_com_id')->pluck('id', 'legacy_com_id')->all();
    }

    /**
     * @return array<int|string, int>
     */
    private function storeIdMap(): array
    {
        return DB::table('stores')->whereNotNull('legacy_store_id')->pluck('id', 'legacy_store_id')->all();
    }

    /**
     * @return array<int|string, int>
     */
    private function roomIdMap(): array
    {
        return DB::table('rooms')->whereNotNull('legacy_carport_id')->pluck('id', 'legacy_carport_id')->all();
    }

    /**
     * @return array<int|string, string>
     */
    private function roomNameMap(): array
    {
        return DB::table('rooms')->pluck('name', 'id')->all();
    }

    private function resolveOrderNoByLegacyOrderId(int $legacyOrderId): ?string
    {
        if ($legacyOrderId <= 0) {
            return null;
        }

        $orderNo = DB::table('orders')->where('legacy_source_id', $legacyOrderId)->value('order_no');

        return $orderNo !== null ? (string) $orderNo : null;
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function legacy()
    {
        return DB::connection('legacy_mysql');
    }

    private function legacyHasTable(string $table): bool
    {
        return Schema::connection('legacy_mysql')->hasTable($table);
    }

    private function decimal(mixed $value, int $scale = 2): string
    {
        return number_format((float) $value, $scale, '.', '');
    }

    private function fromTimestamp(mixed $value): ?Carbon
    {
        $timestamp = (int) $value;
        if ($timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestamp($timestamp, 'Asia/Shanghai');
    }

    private function fromMillisecondsTimestamp(mixed $value): ?Carbon
    {
        $timestamp = (int) $value;
        if ($timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestampMs($timestamp, 'Asia/Shanghai');
    }

    private function fromDateTime(mixed $value): ?Carbon
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        return Carbon::parse($text, 'Asia/Shanghai');
    }

    private function fromLegacyDateToken(mixed $value): ?Carbon
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $text = str_replace('_', '-', $text);

        return Carbon::parse($text . ' 00:00:00', 'Asia/Shanghai');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mappingRow(
        int $batchId,
        string $legacyTable,
        string $legacyPk,
        string $legacyCode,
        string $targetTable,
        string $targetPk,
        string $targetCode,
    ): array {
        return [
            'migration_batch_id' => $batchId,
            'source_system' => 'super_eggshell',
            'legacy_table' => $legacyTable,
            'legacy_pk' => $legacyPk,
            'legacy_code' => $legacyCode,
            'target_table' => $targetTable,
            'target_pk' => $targetPk,
            'target_code' => $targetCode,
            'migration_status' => 'mapped',
            'source_snapshot' => null,
            'transform_snapshot' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function upsertMappingRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, 500) as $chunkRows) {
            DB::table('legacy_row_mappings')->upsert(
                $chunkRows,
                ['source_system', 'legacy_table', 'legacy_pk', 'target_table'],
                ['legacy_code', 'target_pk', 'target_code', 'migration_status', 'updated_at']
            );
        }

        return count($rows);
    }

    private function syncMappingFromTarget(
        int $batchId,
        string $legacyTable,
        string $targetTable,
        string $legacyField,
        string $targetPkField,
        string $targetCodeField,
        string $legacyCodePrefix,
    ): int {
        $rows = DB::table($targetTable)
            ->whereNotNull($legacyField)
            ->select([$targetPkField, $legacyField, $targetCodeField])
            ->get()
            ->map(fn (object $row): array => $this->mappingRow(
                $batchId,
                $legacyTable,
                (string) $row->{$legacyField},
                $legacyCodePrefix . '-' . $row->{$legacyField},
                $targetTable,
                (string) $row->{$targetPkField},
                (string) $row->{$targetCodeField}
            ))
            ->all();

        return $this->upsertMappingRows($rows);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, string>|string $uniqueBy
     * @param array<int, string> $updateColumns
     */
    private function chunkedUpsert(string $table, array $rows, array|string $uniqueBy, array $updateColumns, int $size = 500): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, $size) as $chunkRows) {
            DB::table($table)->upsert($chunkRows, $uniqueBy, $updateColumns);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function chunkedInsert(string $table, array $rows, int $size = 500): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, $size) as $chunkRows) {
            DB::table($table)->insert($chunkRows);
        }
    }

    /**
     * @param array<string, mixed> $detail
     */
    private function recordIssue(
        int $batchId,
        string $issueType,
        string $severity,
        string $legacyTable,
        ?string $legacyPk,
        ?string $targetTable,
        ?string $targetPk,
        string $summary,
        array $detail = [],
    ): void {
        DB::table('legacy_reconciliation_issues')->insert([
            'migration_batch_id' => $batchId,
            'issue_type' => $issueType,
            'severity' => $severity,
            'legacy_table' => $legacyTable,
            'legacy_pk' => $legacyPk,
            'target_table' => $targetTable,
            'target_pk' => $targetPk,
            'issue_summary' => $summary,
            'issue_detail' => json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'resolved_status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
