<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Booking\Application\Mappers\LegacyPrebookMapper;
use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffMapper;
use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffStoreMapper;
use App\Modules\MerchantPermission\Application\Mappers\LegacyAuthCodeMapper;
use App\Modules\RoomCenter\Application\Mappers\LegacyCarportMapper;
use App\Modules\RoomCenter\Application\Mappers\LegacyRoomStateMapper;
use App\Modules\StoreCenter\Application\Mappers\LegacyStoreMapper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LegacyImportCommand extends Command
{
    protected $signature = 'legacy:import
        {--fresh : Rebuild schema with migrate:fresh before import}
        {--only=* : Restrict import to named sections}
        {--chunk=500 : Read chunk size from legacy tables}';

    protected $description = 'Import legacy super_eggshell data into the new supereggshell_new schema.';

    /** @var array<int|string, int> */
    private array $userIdMap = [];

    /** @var array<int|string, int> */
    private array $franchiseeIdMap = [];

    /** @var array<int|string, int> */
    private array $storeIdMap = [];

    /** @var array<int|string, int> */
    private array $roomTypeIdMap = [];

    /** @var array<int|string, int> */
    private array $roomIdMap = [];

    /** @var array<int|string, int> */
    private array $merchantUserIdMap = [];

    /** @var array<int|string, int> */
    private array $memberLevelIdMap = [];

    /** @var array<int|string, int> */
    private array $walletAccountIdMap = [];

    /** @var array<int|string, int> */
    private array $benefitTemplateIdMap = [];

    private string $legacyPasswordHash;

    private LegacyStoreMapper $legacyStoreMapper;

    private LegacyCarportMapper $legacyCarportMapper;

    private LegacyRoomStateMapper $legacyRoomStateMapper;

    private LegacyStaffMapper $legacyStaffMapper;

    private LegacyStaffStoreMapper $legacyStaffStoreMapper;

    private LegacyAuthCodeMapper $legacyAuthCodeMapper;

    private LegacyPrebookMapper $legacyPrebookMapper;

    public function __construct()
    {
        parent::__construct();

        $this->legacyStoreMapper = new LegacyStoreMapper();
        $this->legacyCarportMapper = new LegacyCarportMapper();
        $this->legacyRoomStateMapper = new LegacyRoomStateMapper();
        $this->legacyStaffMapper = new LegacyStaffMapper();
        $this->legacyStaffStoreMapper = new LegacyStaffStoreMapper();
        $this->legacyAuthCodeMapper = new LegacyAuthCodeMapper();
        $this->legacyPrebookMapper = new LegacyPrebookMapper();
        $this->legacyPasswordHash = password_hash('legacy-import', PASSWORD_BCRYPT);
    }

    public function handle(): int
    {
        if ((bool) $this->option('fresh')) {
            $this->warn('Running migrate:fresh before import.');
            Artisan::call('migrate:fresh', ['--force' => true]);
            $this->output->write(Artisan::output());
        }

        $sections = $this->normalizeSections($this->option('only'));
        $chunk = max(100, (int) $this->option('chunk'));

        $this->primeMaps();

        if ($this->shouldRun('member-levels', $sections)) {
            $this->importMemberLevels();
        }

        if ($this->shouldRun('franchisees', $sections)) {
            $this->importFranchisees();
        }

        if ($this->shouldRun('stores', $sections)) {
            $this->importStores($chunk);
        }

        if ($this->shouldRun('rooms', $sections)) {
            $this->importRooms($chunk);
        }

        if ($this->shouldRun('users', $sections)) {
            $this->importUsers($chunk);
        }

        if ($this->shouldRun('member-profiles', $sections)) {
            $this->importMemberProfiles($chunk);
        }

        if ($this->shouldRun('wallets', $sections)) {
            $this->importWalletAccounts($chunk);
            $this->importWalletTransactions($chunk);
        }

        if ($this->shouldRun('points', $sections)) {
            $this->importPointsAccounts($chunk);
            $this->importPointsTransactions($chunk);
        }

        if ($this->shouldRun('benefits', $sections)) {
            $this->importBenefitTemplates($chunk);
            $this->importMemberBenefits($chunk);
        }

        if ($this->shouldRun('merchant-users', $sections)) {
            $this->importMerchantUsers($chunk);
            $this->importMerchantPermissionsAndRoles();
            $this->importMerchantScopes($chunk);
        }

        if ($this->shouldRun('reservations', $sections)) {
            $this->importReservations($chunk);
        }

        if ($this->shouldRun('orders', $sections)) {
            $this->importOrders($chunk);
            $this->importOrderRenewals($chunk);
            $this->importOrderRoomChanges($chunk);
            $this->importOrderStateLogs($chunk);
        }

        if ($this->shouldRun('payments', $sections)) {
            $this->importPaymentOrders($chunk);
            $this->importPaymentTransactions($chunk);
            $this->importRefundOrders($chunk);
        }

        $this->info('Legacy import completed.');

        return self::SUCCESS;
    }

    /**
     * @param array<int, string> $sections
     */
    private function shouldRun(string $section, array $sections): bool
    {
        return $sections === [] || in_array($section, $sections, true);
    }

    /**
     * @param mixed $rawSections
     * @return array<int, string>
     */
    private function normalizeSections(mixed $rawSections): array
    {
        if (! is_array($rawSections)) {
            return [];
        }

        $sections = [];

        foreach ($rawSections as $value) {
            foreach (explode(',', (string) $value) as $section) {
                $section = trim($section);
                if ($section !== '') {
                    $sections[] = $section;
                }
            }
        }

        return array_values(array_unique($sections));
    }

    private function primeMaps(): void
    {
        $this->userIdMap = DB::table('users')->whereNotNull('legacy_member_id')->pluck('id', 'legacy_member_id')->all();
        $this->franchiseeIdMap = DB::table('franchisees')->whereNotNull('legacy_com_id')->pluck('id', 'legacy_com_id')->all();
        $this->storeIdMap = DB::table('stores')->whereNotNull('legacy_store_id')->pluck('id', 'legacy_store_id')->all();
        $this->roomTypeIdMap = DB::table('room_types')->whereNotNull('legacy_room_type_id')->pluck('id', 'legacy_room_type_id')->all();
        $this->roomIdMap = DB::table('rooms')->whereNotNull('legacy_carport_id')->pluck('id', 'legacy_carport_id')->all();
        $this->merchantUserIdMap = DB::table('merchant_users')->whereNotNull('legacy_staff_id')->pluck('id', 'legacy_staff_id')->all();
        $this->memberLevelIdMap = DB::table('member_levels')->whereNotNull('legacy_level_id')->pluck('id', 'legacy_level_id')->all();
        $this->walletAccountIdMap = DB::table('wallet_accounts')->whereNotNull('legacy_balance_id')->pluck('id', 'legacy_balance_id')->all();
        $this->benefitTemplateIdMap = DB::table('benefit_templates')->whereNotNull('legacy_card_id')->pluck('id', 'legacy_card_id')->all();
    }

    private function importMemberLevels(): void
    {
        $rows = $this->legacy()->table('hy_level')->get()->map(function (object $row): array {
            return [
                'legacy_level_id' => (int) $row->id,
                'name' => trim((string) ($row->level_name ?: ('Level #' . $row->id))),
                'required_paid_amount' => $this->decimal($row->total_money ?? 0),
                'buy_discount_ratio' => $this->decimal($row->buy_ratio ?? 0, 4),
                'commission_ratio' => $this->decimal($row->commission_ratio ?? 0, 4),
                'cover_url' => $this->nullableString($row->cover ?? null),
                'remark' => $this->nullableString($row->remark ?? null),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->all();

        if ($rows !== []) {
            DB::table('member_levels')->upsert($rows, ['legacy_level_id'], [
                'name', 'required_paid_amount', 'buy_discount_ratio', 'commission_ratio', 'cover_url', 'remark', 'status', 'updated_at',
            ]);
        }

        $this->memberLevelIdMap = DB::table('member_levels')->whereNotNull('legacy_level_id')->pluck('id', 'legacy_level_id')->all();
        $this->line('Imported member_levels: ' . count($rows));
    }

    private function importFranchisees(): void
    {
        $rows = $this->legacy()->table('hy_com')->get()->map(function (object $row): array {
            return [
                'legacy_com_id' => (int) $row->id,
                'name' => trim((string) ($row->com_name ?: ('Franchisee #' . $row->id))),
                'status' => $this->mapFranchiseeStatus($row->status ?? null),
                'parent_franchisee_id' => $this->nullablePositiveInt($row->agent_id ?? null),
                'contact_name' => $this->nullableString($row->realname ?? null),
                'contact_mobile' => $this->nullableString($row->phone ?? null),
                'settlement_subject_name' => $this->nullableString($row->wx_name ?? $row->alipay_name ?? null),
                'remarks' => $this->nullableString($row->remark ?? null),
                'created_at' => $this->fromTimestamp($row->create_time ?? null),
                'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                'deleted_at' => null,
            ];
        })->all();

        if ($rows !== []) {
            DB::table('franchisees')->upsert($rows, ['legacy_com_id'], [
                'name', 'status', 'parent_franchisee_id', 'contact_name', 'contact_mobile',
                'settlement_subject_name', 'remarks', 'updated_at', 'deleted_at',
            ]);
        }

        $this->franchiseeIdMap = DB::table('franchisees')->whereNotNull('legacy_com_id')->pluck('id', 'legacy_com_id')->all();
        $this->line('Imported franchisees: ' . count($rows));
    }

    private function importStores(int $chunk): void
    {
        $legacyPictures = $this->legacy()->table('hy_store_pic')->get()->groupBy('store_id');

        $this->legacy()->table('hy_store')->orderBy('id')->chunk($chunk, function ($rows) use ($legacyPictures): void {
            $storeRows = [];
            $profileRows = [];
            $featureRows = [];
            $bindingRows = [];
            $imageRows = [];
            $hourRows = [];

            foreach ($rows as $row) {
                $aggregate = $this->legacyStoreMapper->mapAggregate(
                    (array) $row,
                    array_map(static fn (object $item): array => (array) $item, ($legacyPictures[$row->id] ?? collect())->all())
                );

                $mappedStore = $aggregate['store'];
                $mappedStore['franchisee_id'] = $this->franchiseeIdMap[(int) $row->com_id] ?? 0;
                $mappedStore['code'] = $mappedStore['legacy_store_id'] !== null ? 'store-' . $mappedStore['legacy_store_id'] : 'store-' . Str::uuid();
                $mappedStore['open_status'] = $mappedStore['status'] === 'active' ? 'open' : 'closed';
                $mappedStore['store_types'] = json_encode($mappedStore['store_types'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $mappedStore['published_at'] = null;
                $mappedStore['renewed_at'] = $this->normalizeDateTime($mappedStore['renewed_at'] ?? null);
                $mappedStore['expired_at'] = $this->normalizeDateTime($mappedStore['expired_at'] ?? null);
                $mappedStore['created_at'] = $this->fromTimestamp($row->create_time ?? null);
                $mappedStore['updated_at'] = $this->fromTimestamp($row->update_time ?? null) ?? now();
                $mappedStore['deleted_at'] = null;
                $mappedStore['meta'] = json_encode($mappedStore['meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $storeRows[] = $mappedStore;
            }

            if ($storeRows !== []) {
                DB::table('stores')->upsert($storeRows, ['legacy_store_id'], [
                    'franchisee_id', 'code', 'name', 'status', 'open_status', 'primary_business_type', 'store_types',
                    'contact_name', 'contact_mobile', 'geo_lat', 'geo_lng', 'published_at', 'renewed_at', 'expired_at', 'meta', 'updated_at',
                ]);
            }

            $this->storeIdMap = DB::table('stores')->whereNotNull('legacy_store_id')->pluck('id', 'legacy_store_id')->all();

            foreach ($rows as $row) {
                $storeId = $this->storeIdMap[(int) $row->id] ?? null;
                if ($storeId === null) {
                    continue;
                }

                $aggregate = $this->legacyStoreMapper->mapAggregate(
                    (array) $row,
                    array_map(static fn (object $item): array => (array) $item, ($legacyPictures[$row->id] ?? collect())->all())
                );

                $profileRows[] = [
                    'store_id' => $storeId,
                    'display_name' => $aggregate['profile']['display_name'] ?? null,
                    'short_name' => $aggregate['profile']['short_name'] ?? null,
                    'service_phone' => $aggregate['profile']['service_phone'] ?? null,
                    'province' => $aggregate['profile']['province'] ?? null,
                    'city' => $aggregate['profile']['city'] ?? null,
                    'district' => $aggregate['profile']['district'] ?? null,
                    'address_line' => $aggregate['profile']['address_line'] ?? null,
                    'description' => $aggregate['profile']['description'] ?? null,
                    'notice' => $aggregate['profile']['notice'] ?? null,
                    'meta' => null,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                    'deleted_at' => null,
                ];

                foreach ($aggregate['feature_flags'] as $feature) {
                    $featureRows[] = [
                        'store_id' => $storeId,
                        'business_type' => $feature['business_type'],
                        'feature_code' => $feature['feature_code'],
                        'enabled' => $feature['enabled'] ? 1 : 0,
                        'source' => (string) ($feature['source'] ?? 'legacy'),
                        'meta' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'deleted_at' => null,
                    ];
                }

                foreach ($aggregate['third_party_bindings'] as $binding) {
                    $bindingRows[] = [
                        'store_id' => $storeId,
                        'channel' => $binding['channel'],
                        'business_type' => $binding['business_type'],
                        'binding_status' => $binding['binding_status'],
                        'external_store_id' => $binding['external_store_id'],
                        'external_shop_id' => $binding['external_shop_id'],
                        'external_org_id' => $binding['external_org_id'],
                        'payload' => null,
                        'bound_at' => null,
                        'unbound_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'deleted_at' => null,
                    ];
                }

                foreach ($aggregate['images'] as $image) {
                    $imageRows[] = [
                        'store_id' => $storeId,
                        'legacy_store_pic_id' => $image['legacy_store_pic_id'] ?? null,
                        'business_type' => null,
                        'image_type' => $image['image_type'],
                        'image_url' => $image['image_url'],
                        'sort_order' => $image['sort_order'] ?? 0,
                        'is_cover' => ! empty($image['is_cover']) ? 1 : 0,
                        'meta' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'deleted_at' => null,
                    ];
                }

                foreach ($aggregate['business_hours'] as $hours) {
                    for ($weekday = 0; $weekday <= 6; $weekday++) {
                        $hourRows[] = [
                            'store_id' => $storeId,
                            'business_type' => $hours['business_type'],
                            'weekday' => $weekday,
                            'enabled' => $hours['enabled'] ? 1 : 0,
                            'start_time' => $hours['start_time'],
                            'end_time' => $hours['end_time'],
                            'cross_day' => $hours['cross_day'] ? 1 : 0,
                            'meta' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'deleted_at' => null,
                        ];
                    }
                }
            }

            if ($profileRows !== []) {
                DB::table('store_profiles')->upsert($profileRows, ['store_id'], [
                    'display_name', 'short_name', 'service_phone', 'province', 'city', 'district',
                    'address_line', 'description', 'notice', 'updated_at', 'deleted_at',
                ]);
            }

            if ($featureRows !== []) {
                DB::table('store_feature_flags')->upsert($featureRows, ['store_id', 'business_type', 'feature_code'], [
                    'enabled', 'source', 'updated_at', 'deleted_at',
                ]);
            }

            if ($bindingRows !== []) {
                DB::table('store_third_party_bindings')->upsert($bindingRows, ['store_id', 'channel', 'business_type', 'external_store_id'], [
                    'binding_status', 'external_shop_id', 'external_org_id', 'updated_at', 'deleted_at',
                ]);
            }

            if ($imageRows !== []) {
                DB::table('store_images')->upsert($imageRows, ['legacy_store_pic_id'], [
                    'store_id', 'business_type', 'image_type', 'image_url', 'sort_order', 'is_cover', 'updated_at', 'deleted_at',
                ]);
            }

            if ($hourRows !== []) {
                DB::table('store_business_hours')->upsert($hourRows, ['store_id', 'business_type', 'weekday'], [
                    'enabled', 'start_time', 'end_time', 'cross_day', 'updated_at', 'deleted_at',
                ]);
            }
        });

        $this->line('Imported stores and related aggregates.');
    }

    private function importRooms(int $chunk): void
    {
        $legacyCategories = $this->legacy()->table('hy_carport_cate')->get()->keyBy('id');

        $typeRows = [];
        foreach ($legacyCategories as $category) {
            $mappedType = $this->legacyCarportMapper->mapRoomTypeRow((array) $category);
            $mappedType['store_id'] = $this->storeIdMap[(int) $category->store_id] ?? 0;
            $mappedType['code'] = $mappedType['code'] ?: ('room-type-' . $mappedType['legacy_room_type_id']);
            $mappedType['display_meta'] = json_encode($mappedType['display_meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $mappedType['created_at'] = now();
            $mappedType['updated_at'] = now();
            $mappedType['deleted_at'] = null;
            $typeRows[] = $mappedType;
        }

        if ($typeRows !== []) {
            DB::table('room_types')->upsert($typeRows, ['legacy_room_type_id'], [
                'store_id', 'name', 'code', 'business_type', 'size_type', 'description',
                'sort', 'enabled_flag', 'display_meta', 'updated_at', 'deleted_at',
            ]);
        }

        $this->roomTypeIdMap = DB::table('room_types')->whereNotNull('legacy_room_type_id')->pluck('id', 'legacy_room_type_id')->all();

        $tagIdMap = DB::table('room_tags')->pluck('id', 'code')->all();

        $this->legacy()->table('hy_carport')->orderBy('id')->chunk($chunk, function ($rows) use ($legacyCategories, &$tagIdMap): void {
            $roomRows = [];
            $storeIds = [];

            foreach ($rows as $row) {
                $mappedStoreId = $this->storeIdMap[(int) ($row->store_id ?? 0)] ?? 0;
                if ($mappedStoreId > 0) {
                    $storeIds[] = $mappedStoreId;
                }
            }

            $occupiedNameKeys = [];
            $occupiedCodeKeys = [];
            if ($storeIds !== []) {
                $existingRooms = DB::table('rooms')
                    ->whereIn('store_id', array_values(array_unique($storeIds)))
                    ->get(['legacy_carport_id', 'store_id', 'name', 'code']);

                foreach ($existingRooms as $existingRoom) {
                    $legacyCarportId = (int) ($existingRoom->legacy_carport_id ?? 0);
                    $occupiedNameKeys[$this->composeScopedKey((int) $existingRoom->store_id, (string) $existingRoom->name)] = $legacyCarportId;
                    $occupiedCodeKeys[(string) $existingRoom->code] = $legacyCarportId;
                }
            }

            foreach ($rows as $row) {
                $mappedRoom = $this->legacyCarportMapper->mapRoomRow((array) $row);
                $mappedRoom['store_id'] = $this->storeIdMap[(int) $row->store_id] ?? 0;
                $mappedRoom['room_type_id'] = $this->roomTypeIdMap[(int) $row->carport_cate_id] ?? 0;
                $mappedRoom['code'] = $mappedRoom['code'] ?: sprintf('store-%s-room-%s', $mappedRoom['store_id'], $mappedRoom['legacy_carport_id']);
                $mappedRoom['name'] = $mappedRoom['name'] ?: ('Room #' . $mappedRoom['legacy_carport_id']);
                $mappedRoom['name'] = $this->uniquifyRoomName(
                    (string) $mappedRoom['name'],
                    (int) $mappedRoom['store_id'],
                    (int) $mappedRoom['legacy_carport_id'],
                    $occupiedNameKeys
                );
                $mappedRoom['code'] = $this->uniquifyRoomCode(
                    (string) $mappedRoom['code'],
                    (int) $mappedRoom['legacy_carport_id'],
                    $occupiedCodeKeys
                );
                unset($mappedRoom['business_type']);
                $mappedRoom['display_meta'] = json_encode($mappedRoom['display_meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $mappedRoom['decision_meta'] = json_encode($mappedRoom['decision_meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $mappedRoom['created_at'] = now();
                $mappedRoom['updated_at'] = now();
                $mappedRoom['deleted_at'] = null;
                $roomRows[] = $mappedRoom;
            }

            if ($roomRows !== []) {
                DB::table('rooms')->upsert($roomRows, ['legacy_carport_id'], [
                    'store_id', 'room_type_id', 'name', 'code', 'capacity', 'status', 'sort',
                    'enabled_flag', 'display_meta', 'decision_meta', 'updated_at', 'deleted_at',
                ]);
            }

            $this->roomIdMap = DB::table('rooms')->whereNotNull('legacy_carport_id')->pluck('id', 'legacy_carport_id')->all();

            $imageRows = [];
            $projectionRows = [];
            $stateLogRows = [];
            $relationRows = [];
            $newTags = [];

            foreach ($rows as $row) {
                $roomId = $this->roomIdMap[(int) $row->id] ?? null;
                if ($roomId === null) {
                    continue;
                }

                foreach ($this->legacyCarportMapper->mapImageRows((array) $row) as $image) {
                    $imageRows[] = [
                        'room_id' => $roomId,
                        'image_type' => $image['image_type'],
                        'image_url' => $image['image_url'],
                        'sort_order' => $image['sort_order'],
                        'is_primary' => ! empty($image['is_primary']) ? 1 : 0,
                        'meta' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'deleted_at' => null,
                    ];
                }

                $runtime = $this->legacyRoomStateMapper->map((array) $row);
                $currentOrderLegacyId = $runtime['current_order_id'];
                $projectionRows[] = [
                    'room_id' => $roomId,
                    'store_id' => $this->storeIdMap[(int) $row->store_id] ?? 0,
                    'current_state' => $runtime['state']->value,
                    'current_order_id' => null,
                    'state_version' => 1,
                    'last_action' => 'legacy_import',
                    'source' => 'legacy_import',
                    'last_operator_type' => 'system',
                    'last_operator_id' => null,
                    'last_changed_at' => now(),
                    'meta' => json_encode([
                        'legacy_current_order_id' => $currentOrderLegacyId,
                        'legacy_status_code' => $runtime['legacy_status_code'],
                        'legacy_state_code' => $runtime['legacy_state_code'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $stateLogRows[] = [
                    'room_id' => $roomId,
                    'store_id' => $this->storeIdMap[(int) $row->store_id] ?? 0,
                    'from_status' => 'UNKNOWN',
                    'to_status' => $runtime['state']->value,
                    'action' => 'legacy_import',
                    'action_type' => 'system',
                    'reason' => 'legacy room runtime snapshot import',
                    'current_order_id' => null,
                    'state_version' => 1,
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'source' => 'legacy_import',
                    'trace_id' => null,
                    'context' => json_encode([
                        'legacy_current_order_id' => $currentOrderLegacyId,
                        'legacy_status_code' => $runtime['legacy_status_code'],
                        'legacy_state_code' => $runtime['legacy_state_code'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'occurred_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $tagBundle = $this->legacyCarportMapper->mapTagBundle((array) $row);
                foreach ($tagBundle['tags'] as $tag) {
                    $newTags[$tag['code']] = [
                        'code' => $tag['code'],
                        'name' => $tag['name'],
                        'tag_group' => $tag['tag_group'],
                        'sort' => 0,
                        'enabled_flag' => 1,
                        'display_meta' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'deleted_at' => null,
                    ];
                }

                foreach ($tagBundle['relations'] as $relation) {
                    $relationRows[] = [
                        'room_legacy_carport_id' => (int) $row->id,
                        'tag_code' => $relation['tag_code'],
                        'sort' => $relation['sort'],
                    ];
                }
            }

            if ($newTags !== []) {
                DB::table('room_tags')->upsert(array_values($newTags), ['code'], ['name', 'tag_group', 'enabled_flag', 'updated_at', 'deleted_at']);
                $tagIdMap = DB::table('room_tags')->pluck('id', 'code')->all();
            }

            if ($imageRows !== []) {
                DB::table('room_images')->insert($imageRows);
            }

            if ($projectionRows !== []) {
                DB::table('room_status_projections')->upsert($projectionRows, ['room_id'], [
                    'store_id', 'current_state', 'current_order_id', 'state_version', 'last_action',
                    'source', 'last_operator_type', 'last_operator_id', 'last_changed_at', 'meta', 'updated_at',
                ]);
            }

            if ($stateLogRows !== []) {
                DB::table('room_state_logs')->insert($stateLogRows);
            }

            if ($relationRows !== []) {
                $rowsToInsert = [];
                foreach ($relationRows as $relation) {
                    $roomId = $this->roomIdMap[$relation['room_legacy_carport_id']] ?? null;
                    $tagId = $tagIdMap[$relation['tag_code']] ?? null;
                    if ($roomId === null || $tagId === null) {
                        continue;
                    }

                    $rowsToInsert[] = [
                        'room_id' => $roomId,
                        'room_tag_id' => $tagId,
                        'sort' => $relation['sort'],
                        'display_meta' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if ($rowsToInsert !== []) {
                    DB::table('room_tag_relations')->upsert($rowsToInsert, ['room_id', 'room_tag_id'], ['sort', 'updated_at']);
                }
            }
        });

        $this->line('Imported room_types, rooms and room projections.');
    }

    private function importUsers(int $chunk): void
    {
        $this->legacy()->table('hy_member')->orderBy('id')->chunk($chunk, function ($rows): void {
            $userRows = [];
            $identityRows = [];
            foreach ($rows as $row) {
                $legacyId = (int) $row->id;
                $mobile = $this->nullableString($row->mobile ?? null);
                $openid = $this->nullableString($row->openid ?? null);
                $email = sprintf('legacy-member-%d@supereggshell.local', $legacyId);

                $userRows[] = [
                    'legacy_member_id' => $legacyId,
                    'name' => trim((string) ($row->nickname ?: $row->realname ?: $mobile ?: ('会员#' . $legacyId))),
                    'email' => $email,
                    'mobile' => $mobile,
                    'nickname' => $this->nullableString($row->nickname ?? null),
                    'real_name' => $this->nullableString($row->realname ?? null),
                    'avatar_url' => $this->nullableString($row->headimg ?? null),
                    'openid' => $openid,
                    'unionid' => null,
                    'legacy_level_id' => $this->nullablePositiveInt($row->level_id ?? null),
                    'legacy_store_id' => $this->nullablePositiveInt($row->store_id ?? null),
                    'legacy_franchisee_id' => $this->nullablePositiveInt($row->com_id ?? null),
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                    'password' => $this->legacyPasswordHash,
                    'remember_token' => null,
                    'email_verified_at' => null,
                    'profile_meta' => json_encode([
                        'legacy_balance' => $row->balance ?? null,
                        'legacy_commission' => $row->commission ?? null,
                        'legacy_integral' => $row->integral ?? null,
                        'legacy_total_money' => $row->total_money ?? null,
                        'legacy_time_long' => $row->time_long ?? null,
                        'legacy_order_num' => $row->order_num ?? null,
                        'legacy_role' => $row->role ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];

                if ($mobile !== null) {
                    $identityRows[] = [
                        'legacy_member_id' => $legacyId,
                        'identity_type' => 'mobile',
                        'identity_value' => $mobile,
                        'credential_hash' => null,
                        'status' => 'active',
                        'is_primary' => $openid === null ? 1 : 0,
                        'meta' => null,
                        'bound_at' => null,
                        'unbound_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if ($openid !== null) {
                    $identityRows[] = [
                        'legacy_member_id' => $legacyId,
                        'identity_type' => 'openid',
                        'identity_value' => $openid,
                        'credential_hash' => null,
                        'status' => 'active',
                        'is_primary' => 1,
                        'meta' => null,
                        'bound_at' => $this->fromTimestamp($row->update_time ?? null),
                        'unbound_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if ($userRows !== []) {
                DB::table('users')->upsert($userRows, ['legacy_member_id'], [
                    'name', 'email', 'mobile', 'nickname', 'real_name', 'avatar_url', 'openid',
                    'unionid', 'legacy_level_id', 'legacy_store_id', 'legacy_franchisee_id', 'status',
                    'password', 'profile_meta', 'updated_at',
                ]);
            }

            $this->userIdMap = DB::table('users')->whereNotNull('legacy_member_id')->pluck('id', 'legacy_member_id')->all();

            if ($identityRows !== []) {
                $normalized = [];
                foreach ($identityRows as $identity) {
                    $userId = $this->userIdMap[$identity['legacy_member_id']] ?? null;
                    if ($userId === null) {
                        continue;
                    }
                    unset($identity['legacy_member_id']);
                    $identity['user_id'] = $userId;
                    $normalized[] = $identity;
                }

                if ($normalized !== []) {
                    DB::table('user_auth_identities')->upsert($normalized, ['identity_type', 'identity_value'], [
                        'user_id', 'credential_hash', 'status', 'is_primary', 'meta', 'bound_at', 'unbound_at', 'updated_at',
                    ]);
                }
            }
        });

        $this->line('Imported users and user_auth_identities.');
    }

    private function importMemberProfiles(int $chunk): void
    {
        $profileRows = [];
        $this->legacy()->table('hy_member')->orderBy('id')->chunk($chunk, function ($rows) use (&$profileRows): void {
            foreach ($rows as $row) {
                $userId = $this->userIdMap[(int) $row->id] ?? null;
                if ($userId === null) {
                    continue;
                }

                $profileRows[] = [
                    'user_id' => $userId,
                    'member_level_id' => $this->memberLevelIdMap[(int) ($row->level_id ?? 0)] ?? null,
                    'paid_amount_total' => $this->decimal($row->total_money ?? 0),
                    'order_count_total' => (int) ($row->order_num ?? 0),
                    'available_points' => max(0, (int) ($row->integral ?? 0)),
                    'time_long_total' => max(0, (int) ($row->time_long ?? 0)),
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                    'meta' => json_encode([
                        'legacy_store_id' => $row->store_id ?? null,
                        'legacy_com_id' => $row->com_id ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        if ($profileRows !== []) {
            $this->chunkedUpsert('member_profiles', $profileRows, ['user_id'], [
                'member_level_id', 'paid_amount_total', 'order_count_total', 'available_points',
                'time_long_total', 'status', 'meta', 'updated_at',
            ]);
        }

        $storeProfiles = [];
        $this->legacy()->table('hy_member_info')->orderBy('id')->chunk($chunk, function ($rows) use (&$storeProfiles): void {
            foreach ($rows as $row) {
                $userId = $this->userIdMap[(int) $row->member_id] ?? null;
                $storeId = $this->storeIdMap[(int) $row->store_id] ?? null;
                if ($userId === null || $storeId === null) {
                    continue;
                }

                $storeProfiles[] = [
                    'user_id' => $userId,
                    'store_id' => $storeId,
                    'nick_name' => $this->nullableString($row->nick_name ?? null),
                    'meta' => null,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        if ($storeProfiles !== []) {
            $this->chunkedUpsert('member_store_profiles', $storeProfiles, ['user_id', 'store_id'], [
                'nick_name', 'updated_at',
            ]);
        }

        $this->line('Imported member_profiles and member_store_profiles.');
    }

    private function importWalletAccounts(int $chunk): void
    {
        $rowsToUpsert = [];
        $this->legacy()->table('hy_balance')->orderBy('id')->chunk($chunk, function ($rows) use (&$rowsToUpsert): void {
            foreach ($rows as $row) {
                $userId = $this->userIdMap[(int) $row->member_id] ?? null;
                if ($userId === null) {
                    continue;
                }

                $legacyComId = $this->resolveMemberFranchiseeLegacyId((int) $row->member_id, (int) ($row->com_id ?? 0));
                $franchiseeId = $this->franchiseeIdMap[$legacyComId] ?? 0;
                $principal = $this->decimal($row->balance ?? 0);
                $gift = $this->decimal($row->gift_balance ?? 0);
                $total = $this->decimal($row->total_money ?? 0);

                if ((float) $total === 0.0) {
                    $total = $this->decimal((float) $principal + (float) $gift);
                }

                $rowsToUpsert[] = [
                    'legacy_balance_id' => (int) $row->id,
                    'user_id' => $userId,
                    'franchisee_id' => $franchiseeId,
                    'principal_balance' => $principal,
                    'gift_balance' => $gift,
                    'total_balance' => $total,
                    'frozen_principal_balance' => 0,
                    'frozen_gift_balance' => 0,
                    'total_recharged_amount' => 0,
                    'total_gift_amount' => 0,
                    'total_consumed_amount' => 0,
                    'total_refunded_amount' => 0,
                    'recharge_count' => (int) ($row->num ?? 0),
                    'status' => 'active',
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                    'deleted_at' => null,
                ];
            }
        });

        if ($rowsToUpsert !== []) {
            $this->chunkedUpsert('wallet_accounts', $rowsToUpsert, ['legacy_balance_id'], [
                'user_id', 'franchisee_id', 'principal_balance', 'gift_balance', 'total_balance',
                'frozen_principal_balance', 'frozen_gift_balance', 'total_recharged_amount',
                'total_gift_amount', 'total_consumed_amount', 'total_refunded_amount',
                'recharge_count', 'status', 'updated_at', 'deleted_at',
            ]);
        }

        $this->walletAccountIdMap = DB::table('wallet_accounts')->whereNotNull('legacy_balance_id')->pluck('id', 'legacy_balance_id')->all();
        $this->line('Imported wallet_accounts.');
    }

    private function importWalletTransactions(int $chunk): void
    {
        $rowsToInsert = [];
        $this->legacy()->table('hy_member_balance')->orderBy('id')->chunk($chunk, function ($rows) use (&$rowsToInsert): void {
            foreach ($rows as $row) {
                $memberId = (int) ($row->member_id ?? 0);
                $userId = $this->userIdMap[$memberId] ?? null;
                if ($userId === null) {
                    continue;
                }

                $legacyBalanceId = $this->findLegacyBalanceIdForMember($memberId);
                $walletAccountId = $legacyBalanceId !== null ? ($this->walletAccountIdMap[$legacyBalanceId] ?? null) : null;
                if ($walletAccountId === null) {
                    continue;
                }

                $beforePrincipal = $this->decimal($row->old ?? 0);
                $afterPrincipal = $this->decimal($row->surplus ?? 0);
                $giftBalance = $this->decimal($row->gift_balance ?? 0);
                $principalAmount = $this->decimal(abs((float) ($row->number ?? 0)));
                $isCredit = (float) ($row->number ?? 0) >= 0;
                $legacyComId = $this->resolveMemberFranchiseeLegacyId($memberId, (int) ($row->com_id ?? 0));
                $franchiseeId = $this->franchiseeIdMap[$legacyComId] ?? 0;
                $storeId = $this->storeIdMap[(int) ($row->store_id ?? 0)] ?? null;
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->orders_id ?? 0));

                $rowsToInsert[] = [
                    'transaction_no' => 'legacy-wallet-' . $row->id,
                    'wallet_account_id' => $walletAccountId,
                    'user_id' => $userId,
                    'franchisee_id' => $franchiseeId,
                    'store_id' => $storeId,
                    'direction' => $isCredit ? 'credit' : 'debit',
                    'transaction_type' => $this->mapWalletTransactionType((int) ($row->cate ?? 0), $isCredit),
                    'principal_amount' => $principalAmount,
                    'gift_amount' => '0.00',
                    'total_amount' => $principalAmount,
                    'before_principal_balance' => $beforePrincipal,
                    'before_gift_balance' => $giftBalance,
                    'before_total_balance' => $this->decimal((float) $beforePrincipal + (float) $giftBalance),
                    'after_principal_balance' => $afterPrincipal,
                    'after_gift_balance' => $giftBalance,
                    'after_total_balance' => $this->decimal((float) $afterPrincipal + (float) $giftBalance),
                    'order_no' => $orderNo,
                    'renewal_no' => null,
                    'payment_transaction_no' => null,
                    'refund_transaction_no' => null,
                    'summary_amount' => $principalAmount,
                    'source_module' => 'legacy_import',
                    'source_type' => 'hy_member_balance',
                    'source_id' => (string) $row->id,
                    'idempotency_key' => 'legacy-wallet-' . $row->id,
                    'related_transaction_id' => null,
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'remark' => $this->nullableString($row->remark ?? null) ?? '',
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                ];
            }
        });

        foreach (array_chunk($rowsToInsert, 1000) as $chunkRows) {
            DB::table('wallet_transactions')->upsert($chunkRows, ['transaction_no'], [
                'wallet_account_id', 'user_id', 'franchisee_id', 'store_id', 'direction', 'transaction_type',
                'principal_amount', 'gift_amount', 'total_amount', 'before_principal_balance',
                'before_gift_balance', 'before_total_balance', 'after_principal_balance',
                'after_gift_balance', 'after_total_balance', 'order_no', 'remark', 'occurred_at',
            ]);
        }

        $this->line('Imported wallet_transactions: ' . count($rowsToInsert));
    }

    private function importPointsAccounts(int $chunk): void
    {
        $rowsToUpsert = [];
        $this->legacy()->table('hy_member')->orderBy('id')->chunk($chunk, function ($rows) use (&$rowsToUpsert): void {
            foreach ($rows as $row) {
                $userId = $this->userIdMap[(int) $row->id] ?? null;
                if ($userId === null) {
                    continue;
                }

                $points = max(0, (int) ($row->integral ?? 0));
                $rowsToUpsert[] = [
                    'user_id' => $userId,
                    'scope_type' => 'platform',
                    'scope_id' => 0,
                    'available_points' => $points,
                    'frozen_points' => 0,
                    'expiring_points' => 0,
                    'total_earned_points' => $points,
                    'total_spent_points' => 0,
                    'total_expired_points' => 0,
                    'next_expire_at' => null,
                    'version' => 1,
                    'status' => 'active',
                    'legacy_member_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                    'deleted_at' => null,
                ];
            }
        });

        if ($rowsToUpsert !== []) {
            $this->chunkedUpsert('points_accounts', $rowsToUpsert, ['user_id', 'scope_type', 'scope_id'], [
                'available_points', 'frozen_points', 'expiring_points', 'total_earned_points',
                'total_spent_points', 'total_expired_points', 'next_expire_at', 'version', 'status',
                'legacy_member_id', 'updated_at', 'deleted_at',
            ]);
        }

        $this->line('Imported points_accounts.');
    }

    private function importPointsTransactions(int $chunk): void
    {
        $accountMap = DB::table('points_accounts')->pluck('id', 'legacy_member_id')->all();
        $rowsToInsert = [];
        $this->legacy()->table('hy_member_integral')->orderBy('id')->chunk($chunk, function ($rows) use (&$rowsToInsert, $accountMap): void {
            foreach ($rows as $row) {
                $memberId = (int) ($row->member_id ?? 0);
                $userId = $this->userIdMap[$memberId] ?? null;
                $pointsAccountId = $accountMap[$memberId] ?? null;
                if ($userId === null || $pointsAccountId === null) {
                    continue;
                }

                $points = max(0, (int) abs((float) ($row->number ?? 0)));
                $before = max(0, (int) ($row->old ?? 0));
                $after = max(0, (int) ($row->surplus ?? 0));
                $isCredit = (float) ($row->number ?? 0) >= 0;

                $rowsToInsert[] = [
                    'transaction_no' => 'legacy-points-' . $row->id,
                    'points_account_id' => $pointsAccountId,
                    'user_id' => $userId,
                    'scope_type' => 'platform',
                    'scope_id' => 0,
                    'direction' => $isCredit ? 'credit' : 'debit',
                    'transaction_type' => $this->mapPointsTransactionType((int) ($row->cate ?? 0), $isCredit),
                    'points' => $points,
                    'before_points' => $before,
                    'after_points' => $after,
                    'frozen_points_delta' => 0,
                    'source_module' => 'legacy_import',
                    'source_type' => 'hy_member_integral',
                    'source_id' => (string) $row->id,
                    'source_no' => null,
                    'idempotency_key' => 'legacy-points-' . $row->id,
                    'expire_at' => null,
                    'related_transaction_id' => null,
                    'operator_type' => 'system',
                    'operator_id' => null,
                    'remark' => $this->nullableString($row->remark ?? null) ?? '',
                    'occurred_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                ];
            }
        });

        foreach (array_chunk($rowsToInsert, 1000) as $chunkRows) {
            DB::table('points_transactions')->upsert($chunkRows, ['transaction_no'], [
                'points_account_id', 'user_id', 'direction', 'transaction_type', 'points',
                'before_points', 'after_points', 'remark', 'occurred_at',
            ]);
        }

        $this->line('Imported points_transactions: ' . count($rowsToInsert));
    }

    private function importBenefitTemplates(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_card')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $benefitType = $this->mapBenefitType((int) ($row->card_type ?? 0), (int) ($row->type ?? 0));
                $validFrom = $this->fromTimestamp($row->start_time ?? null);
                $validUntil = $this->fromTimestamp($row->end_time ?? null);
                $rows[] = [
                    'template_no' => 'benefit-template-' . $row->id,
                    'benefit_type' => $benefitType,
                    'name' => trim((string) ($row->card_name ?: ('Card #' . $row->id))),
                    'status' => ((int) ($row->status ?? 1)) === 1 ? 'active' : 'disabled',
                    'stock_total' => max(0, (int) ($row->sku ?? 0)),
                    'stock_used' => 0,
                    'claim_limit_per_user' => max(0, (int) ($row->get_max ?? 0)),
                    'rule_snapshot' => json_encode([
                        'card_intro' => $row->card_intro ?? null,
                        'card_notice' => $row->card_notice ?? null,
                        'free_time' => $row->free_time ?? null,
                        'price' => $row->price ?? null,
                        'time_long' => $row->time_long ?? null,
                        'use_num' => $row->use_num ?? null,
                        'use_type' => $row->use_type ?? null,
                        'carport_cate_ids' => $row->carport_cate_ids ?? null,
                        'use_start' => $row->use_start ?? null,
                        'use_end' => $row->use_end ?? null,
                        'weekend_no_play' => $row->weekend_no_play ?? null,
                        'holiday_no_play' => $row->holiday_no_play ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'valid_from' => $validFrom,
                    'valid_until' => $validUntil,
                    'legacy_card_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        if ($rows !== []) {
            $this->chunkedUpsert('benefit_templates', $rows, ['legacy_card_id'], [
                'template_no', 'benefit_type', 'name', 'status', 'stock_total',
                'claim_limit_per_user', 'rule_snapshot', 'valid_from', 'valid_until', 'updated_at',
            ]);
        }

        $this->benefitTemplateIdMap = DB::table('benefit_templates')->whereNotNull('legacy_card_id')->pluck('id', 'legacy_card_id')->all();
        $this->line('Imported benefit_templates.');
    }

    private function importMemberBenefits(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_member_card')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $userId = $this->userIdMap[(int) ($row->member_id ?? 0)] ?? null;
                if ($userId === null) {
                    continue;
                }

                $legacyCardId = (int) ($row->card_id ?? 0);
                $rows[] = [
                    'benefit_no' => 'member-card-' . $row->id,
                    'template_id' => $this->benefitTemplateIdMap[$legacyCardId] ?? null,
                    'user_id' => $userId,
                    'benefit_type' => 'member_card',
                    'source_type' => 'legacy_import',
                    'source_id' => (string) $row->id,
                    'source_no' => null,
                    'franchisee_id' => $this->franchiseeIdMap[$this->resolveMemberFranchiseeLegacyId((int) $row->member_id, (int) ($row->com_id ?? 0))] ?? 0,
                    'store_id' => $this->storeIdMap[(int) ($row->store_id ?? 0)] ?? null,
                    'name' => trim((string) ($row->card_name ?: 'Legacy Member Card')),
                    'status' => $this->mapBenefitStatus((int) ($row->status ?? 1), (int) ($row->end ?? 0)),
                    'total_quantity' => max(1, (int) ($row->free_time ?? $row->surplus ?? 1)),
                    'remaining_quantity' => max(0, (int) ($row->surplus ?? 0)),
                    'remaining_minutes' => max(0, (int) ($row->free_time ?? 0)),
                    'remaining_amount' => $this->decimal($row->price ?? 0),
                    'valid_from' => null,
                    'valid_until' => $this->fromTimestamp($row->end ?? null),
                    'source_order_no' => $this->resolveOrderNoByLegacyOrderId((int) ($row->order_game_id ?? 0)),
                    'third_channel_type' => $this->nullableString($row->dy_certificate_id ?? $row->mt_order_id ?? null) !== null ? 'third_party' : null,
                    'third_voucher_code' => $this->nullableString($row->dy_code ?? $row->mt_code ?? null),
                    'third_verify_id' => $this->nullableString($row->dy_verify_id ?? null),
                    'third_payload' => json_encode([
                        'dy_certificate_id' => $row->dy_certificate_id ?? null,
                        'dy_encrypted_code' => $row->dy_encrypted_code ?? null,
                        'mt_order_id' => $row->mt_order_id ?? null,
                        'mt_deal_id' => $row->mt_deal_id ?? null,
                        'hx_success_res' => $row->hx_success_res ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'rule_snapshot' => json_encode([
                        'use_type' => $row->use_type ?? null,
                        'pay_type' => $row->pay_type ?? null,
                        'carport_cate_ids' => $row->carport_cate_ids ?? null,
                        'use_start' => $row->use_start ?? null,
                        'use_end' => $row->use_end ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'legacy_card_id' => (int) $row->id,
                    'created_at' => now(),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->legacy()->table('hy_member_coupon')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $userId = $this->userIdMap[(int) ($row->member_id ?? 0)] ?? null;
                if ($userId === null) {
                    continue;
                }

                $legacyCardId = (int) ($row->coupon_id ?? 0);
                $rows[] = [
                    'benefit_no' => 'member-coupon-' . $row->id,
                    'template_id' => $this->benefitTemplateIdMap[$legacyCardId] ?? null,
                    'user_id' => $userId,
                    'benefit_type' => 'coupon',
                    'source_type' => 'legacy_import',
                    'source_id' => (string) $row->id,
                    'source_no' => null,
                    'franchisee_id' => $this->franchiseeIdMap[$this->resolveMemberFranchiseeLegacyId((int) $row->member_id, (int) ($row->com_id ?? 0))] ?? 0,
                    'store_id' => null,
                    'name' => 'Legacy Coupon #' . $row->id,
                    'status' => $this->mapBenefitStatus((int) ($row->status ?? 1), (int) ($row->end ?? 0)),
                    'total_quantity' => 1,
                    'remaining_quantity' => ((int) ($row->status ?? 0)) === 2 ? 1 : 0,
                    'remaining_minutes' => 0,
                    'remaining_amount' => $this->decimal($row->money ?? 0),
                    'valid_from' => null,
                    'valid_until' => $this->fromTimestamp($row->end ?? null),
                    'source_order_no' => $this->resolveOrderNoByLegacyOrderId((int) ($row->orders_id ?? 0)),
                    'third_channel_type' => null,
                    'third_voucher_code' => null,
                    'third_verify_id' => null,
                    'third_payload' => null,
                    'rule_snapshot' => json_encode([
                        'need_money' => $row->need_money ?? null,
                        'type' => $row->type ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'legacy_card_id' => (int) $row->id,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->create_time ?? null) ?? now(),
                ];
            }
        });

        foreach (array_chunk($rows, 1000) as $chunkRows) {
            DB::table('member_benefits')->upsert($chunkRows, ['benefit_no'], [
                'template_id', 'user_id', 'benefit_type', 'source_type', 'source_id', 'franchisee_id', 'store_id',
                'name', 'status', 'total_quantity', 'remaining_quantity', 'remaining_minutes', 'remaining_amount',
                'valid_until', 'source_order_no', 'third_channel_type', 'third_voucher_code', 'third_verify_id',
                'third_payload', 'rule_snapshot', 'legacy_card_id', 'updated_at',
            ]);
        }

        $this->line('Imported member_benefits: ' . count($rows));
    }

    private function importMerchantUsers(int $chunk): void
    {
        $rowsToUpsert = [];
        $identityRows = [];
        $sessionRows = [];
        $loginLogRows = [];

        $this->legacy()->table('hy_staff')->whereNull('delete_time')->orderBy('id')->chunk($chunk, function ($rows) use (&$rowsToUpsert, &$identityRows, &$sessionRows, &$loginLogRows): void {
            foreach ($rows as $row) {
                $user = $this->legacyStaffMapper->mapUser((array) $row)->toArray();
                $rowsToUpsert[] = [
                    'legacy_staff_id' => $user['legacy_staff_id'],
                    'display_name' => $user['display_name'],
                    'status' => $user['status'],
                    'default_franchisee_id' => $this->franchiseeIdMap[(int) ($row->com_id ?? 0)] ?? null,
                    'default_store_id' => $this->storeIdMap[(int) ($row->wx_last_store_id ?? 0)] ?? null,
                    'account_type_hint' => $user['account_type_hint'],
                    'mobile' => $user['mobile'],
                    'last_login_at' => $this->fromTimestamp($row->wx_last_login_time ?? $row->last_login_time ?? null),
                    'password_upgraded_at' => null,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                    'deleted_at' => null,
                ];
            }
        });

        if ($rowsToUpsert !== []) {
            $this->chunkedUpsert('merchant_users', $rowsToUpsert, ['legacy_staff_id'], [
                'display_name', 'status', 'default_franchisee_id', 'default_store_id',
                'account_type_hint', 'mobile', 'last_login_at', 'updated_at', 'deleted_at',
            ]);
        }

        $this->merchantUserIdMap = DB::table('merchant_users')->whereNotNull('legacy_staff_id')->pluck('id', 'legacy_staff_id')->all();

        $this->legacy()->table('hy_staff')->whereNull('delete_time')->orderBy('id')->chunk($chunk, function ($rows) use (&$identityRows, &$sessionRows, &$loginLogRows): void {
            foreach ($rows as $row) {
                $legacyStaffId = (int) $row->id;
                $merchantUserId = $this->merchantUserIdMap[$legacyStaffId] ?? null;
                if ($merchantUserId === null) {
                    continue;
                }

                foreach ($this->legacyStaffMapper->mapIdentities((array) $row) as $identity) {
                    $payload = $identity->toArray();
                    $identityRows[] = [
                        'merchant_user_id' => $merchantUserId,
                        'identity_type' => $payload['identity_type'],
                        'identifier' => $payload['identifier'],
                        'credential_hash' => $payload['credential_hash'],
                        'identity_status' => $payload['status'],
                        'is_primary' => $payload['is_primary'] ? 1 : 0,
                        'legacy_session_key' => $payload['metadata']['legacy_session_key'] ?? null,
                        'legacy_account_type' => $payload['metadata']['legacy_account_type'] ?? null,
                        'bound_at' => $this->normalizeDateTime($payload['bound_at'] ?? null),
                        'unbound_at' => $this->normalizeDateTime($payload['unbound_at'] ?? null),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                $sessionDraft = $this->legacyStaffMapper->mapLoginSessionDraft((array) $row)->toArray();
                $sessionRows[] = [
                    'merchant_user_id' => $merchantUserId,
                    'session_id' => $this->nullableString($row->session_id ?? null) ?? $sessionDraft['session_id'],
                    'membership_identifier' => sprintf('legacy-%d-franchisee-%d', $legacyStaffId, (int) ($row->com_id ?? 0)),
                    'current_franchisee_id' => $this->franchiseeIdMap[(int) ($row->com_id ?? 0)] ?? null,
                    'current_store_id' => $this->storeIdMap[(int) ($row->wx_last_store_id ?? 0)] ?? null,
                    'data_scope_version' => 1,
                    'wechat_openid' => $this->nullableString($row->openid ?? null),
                    'session_key' => $this->nullableString($row->session_key ?? null),
                    'status' => 'active',
                    'replaced_by_session_id' => null,
                    'last_used_at' => $this->fromTimestamp($row->wx_last_login_time ?? $row->last_login_time ?? null),
                    'expires_at' => null,
                    'revoked_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $logDraft = $this->legacyStaffMapper->mapLoginLogDraft((array) $row)->toArray();
                $loginLogRows[] = [
                    'merchant_user_id' => $merchantUserId,
                    'legacy_staff_id' => $legacyStaffId,
                    'account_input' => $this->nullableString($row->account ?? null) ?? ('legacy-' . $legacyStaffId),
                    'login_channel' => 'account_password',
                    'selected_franchisee_id' => $this->franchiseeIdMap[(int) ($row->com_id ?? 0)] ?? null,
                    'selected_store_id' => $this->storeIdMap[(int) ($row->wx_last_store_id ?? 0)] ?? null,
                    'wechat_openid' => $this->nullableString($row->openid ?? null),
                    'successful' => 1,
                    'failure_reason' => null,
                    'request_ip' => $this->nullableString($row->ip ?? null),
                    'user_agent' => null,
                    'occurred_at' => $this->normalizeDateTime($logDraft['occurred_at'] ?? null) ?? now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        if ($identityRows !== []) {
            $this->chunkedUpsert('merchant_user_identities', $identityRows, ['identity_type', 'identifier'], [
                'merchant_user_id', 'credential_hash', 'identity_status', 'is_primary',
                'legacy_session_key', 'legacy_account_type', 'bound_at', 'unbound_at', 'updated_at',
            ]);
        }

        if ($sessionRows !== []) {
            $this->chunkedUpsert('merchant_sessions', $sessionRows, ['session_id'], [
                'merchant_user_id', 'membership_identifier', 'current_franchisee_id', 'current_store_id',
                'data_scope_version', 'wechat_openid', 'session_key', 'status', 'last_used_at', 'updated_at',
            ]);
        }

        if ($loginLogRows !== []) {
            DB::table('merchant_login_logs')->insert($loginLogRows);
        }

        $this->line('Imported merchant_users, identities, sessions and login logs.');
    }

    private function importMerchantPermissionsAndRoles(): void
    {
        $permissions = [];
        foreach ($this->legacyAuthCodeMapper->all() as $entry) {
            foreach ($entry['permission_codes'] as $permissionCode) {
                $permissions[$permissionCode] = [
                    'permission_code' => $permissionCode,
                    'permission_name' => $entry['label'] . ' / ' . $permissionCode,
                    'permission_scope' => str_starts_with($permissionCode, 'merchant.menu.') ? 'menu' : 'action',
                    'resource_domain' => explode('.', preg_replace('/^merchant\.menu\./', '', $permissionCode))[0] ?? 'merchant',
                    'status' => 'active',
                    'description' => 'Imported from legacy auth code ' . $entry['legacy_code'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($permissions !== []) {
            DB::table('merchant_permissions')->upsert(array_values($permissions), ['permission_code'], [
                'permission_name', 'permission_scope', 'resource_domain', 'status', 'description', 'updated_at',
            ]);
        }

        $roles = [
            ['role_code' => 'agent_admin', 'role_name' => '加盟商', 'role_scope' => 'merchant', 'status' => 'active', 'is_system' => 1, 'description' => 'Legacy imported agent admin', 'created_at' => now(), 'updated_at' => now()],
            ['role_code' => 'store_manager', 'role_name' => '店长', 'role_scope' => 'merchant', 'status' => 'active', 'is_system' => 1, 'description' => 'Legacy imported store manager', 'created_at' => now(), 'updated_at' => now()],
            ['role_code' => 'staff', 'role_name' => '员工', 'role_scope' => 'merchant', 'status' => 'active', 'is_system' => 1, 'description' => 'Legacy imported staff', 'created_at' => now(), 'updated_at' => now()],
            ['role_code' => 'cleaner', 'role_name' => '保洁', 'role_scope' => 'merchant', 'status' => 'active', 'is_system' => 1, 'description' => 'Legacy imported cleaner', 'created_at' => now(), 'updated_at' => now()],
        ];
        DB::table('merchant_roles')->upsert($roles, ['role_code'], ['role_name', 'role_scope', 'status', 'is_system', 'description', 'updated_at']);

        $roleIdMap = DB::table('merchant_roles')->pluck('id', 'role_code')->all();
        $permissionIdMap = DB::table('merchant_permissions')->pluck('id', 'permission_code')->all();

        $rolePermissionRows = [];
        foreach ($this->legacyAuthCodeMapper->all() as $entry) {
            foreach ($entry['permission_codes'] as $permissionCode) {
                $permissionId = $permissionIdMap[$permissionCode] ?? null;
                if ($permissionId === null) {
                    continue;
                }
                foreach (array_keys($roleIdMap) as $roleCode) {
                    $rolePermissionRows[] = [
                        'role_id' => $roleIdMap[$roleCode],
                        'permission_id' => $permissionId,
                        'grant_source' => 'migrated',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        if ($rolePermissionRows !== []) {
            DB::table('merchant_role_permissions')->upsert($rolePermissionRows, ['role_id', 'permission_id'], ['grant_source', 'updated_at']);
        }

        $this->line('Imported merchant_permissions and merchant_roles.');
    }

    private function importMerchantScopes(int $chunk): void
    {
        $roleIdMap = DB::table('merchant_roles')->pluck('id', 'role_code')->all();
        $rowsToInsert = [];
        $roleRows = [];

        $staffStoreRowsByStaff = $this->legacy()->table('hy_staff_store')->get()->groupBy('staff_id');
        $staffAuthRowsByStaff = $this->legacy()->table('hy_staff_auth')->get()->groupBy('staff_id');
        $staffRows = $this->legacy()->table('hy_staff')->whereNull('delete_time')->get();

        foreach ($staffRows as $staffRow) {
            $legacyStaffId = (int) $staffRow->id;
            $merchantUserId = $this->merchantUserIdMap[$legacyStaffId] ?? null;
            if ($merchantUserId === null) {
                continue;
            }

            $context = [
                'merchant_user_id' => $merchantUserId,
                'membership_identifier' => sprintf('legacy-%d-franchisee-%d', $legacyStaffId, (int) ($staffRow->com_id ?? 0)),
                'franchisee_id' => $this->franchiseeIdMap[(int) ($staffRow->com_id ?? 0)] ?? null,
            ];

            $authRows = array_map(static fn (object $item): array => (array) $item, ($staffAuthRowsByStaff[$legacyStaffId] ?? collect())->all());
            $storeRows = array_map(static fn (object $item): array => (array) $item, ($staffStoreRowsByStaff[$legacyStaffId] ?? collect())->all());
            $scopes = $this->legacyStaffStoreMapper->mapLegacyScopeRows($authRows, $storeRows, $context);

            foreach ($scopes as $scope) {
                $payload = $scope->toArray();
                $resolvedStoreIds = array_values(array_unique(array_filter(array_map(
                    fn (int $legacyStoreId): ?int => $this->storeIdMap[$legacyStoreId] ?? null,
                    $payload['store_ids']
                ))));
                $rowsToInsert[] = [
                    'merchant_user_id' => $merchantUserId,
                    'membership_identifier' => $payload['membership_identifier'],
                    'franchisee_id' => $payload['franchisee_id'],
                    'store_id' => $payload['store_id'] !== null ? ($this->storeIdMap[$payload['store_id']] ?? null) : null,
                    'scope_mode' => $payload['scope_mode'],
                    'scope_group_key' => $payload['membership_identifier'] . ':' . $payload['scope_mode'],
                    'store_ids_snapshot' => $resolvedStoreIds === [] ? null : json_encode($resolvedStoreIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'authorized_by_type' => 'migration',
                    'authorized_by_id' => null,
                    'legacy_staff_id' => $legacyStaffId,
                    'legacy_auth_store_id' => $payload['legacy_auth_store_id'],
                    'legacy_rate_snapshot' => isset($payload['metadata']['legacy_rate_snapshot'][0]) ? (float) $payload['metadata']['legacy_rate_snapshot'][0] : null,
                    'data_scope_version' => 1,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $roleCode = $this->mapLegacyMerchantRoleCode($staffRow->account_type ?? null);
            $roleId = $roleIdMap[$roleCode] ?? null;
            if ($roleId !== null) {
                $roleRows[] = [
                    'merchant_user_id' => $merchantUserId,
                    'role_id' => $roleId,
                    'membership_identifier' => sprintf('legacy-%d-franchisee-%d', $legacyStaffId, (int) ($staffRow->com_id ?? 0)),
                    'franchisee_id' => $this->franchiseeIdMap[(int) ($staffRow->com_id ?? 0)] ?? null,
                    'store_id' => $this->storeIdMap[(int) ($staffRow->wx_last_store_id ?? 0)] ?? null,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($rowsToInsert !== []) {
            DB::table('merchant_user_store_scopes')->insert($rowsToInsert);
        }

        if ($roleRows !== []) {
            DB::table('merchant_user_roles')->upsert($roleRows, ['merchant_user_id', 'role_id', 'membership_identifier'], [
                'franchisee_id', 'store_id', 'status', 'updated_at',
            ]);
        }

        $this->line('Imported merchant scopes and user roles.');
    }

    private function importReservations(int $chunk): void
    {
        $this->legacy()->table('hy_prebook')->orderBy('id')->chunk($chunk, function ($records): void {
            $rowsToUpsert = [];
            foreach ($records as $row) {
                $mapped = $this->legacyPrebookMapper->mapPrebook((array) $row);
                $rowsToUpsert[] = [
                    'legacy_source_id' => (int) $mapped['legacy_source_id'],
                    'legacy_reservation_id' => (int) $mapped['legacy_reservation_id'],
                    'legacy_source_table' => $mapped['legacy_source_table'],
                    'reservation_no' => $mapped['reservation_no'] ?: ('reservation-' . $mapped['legacy_source_id']),
                    'member_id' => $this->userIdMap[(int) ($mapped['member_id'] ?? 0)] ?? null,
                    'store_id' => $this->storeIdMap[(int) ($mapped['store_id'] ?? 0)] ?? null,
                    'room_id' => $this->roomIdMap[(int) ($mapped['room_id'] ?? 0)] ?? null,
                    'origin_room_id' => $this->roomIdMap[(int) ($mapped['origin_room_id'] ?? 0)] ?? null,
                    'status' => $mapped['status'],
                    'order_type' => $this->normalizeLegacyOrderType($mapped['order_type'] ?? null),
                    'pay_type' => $this->normalizeLegacyPayType($mapped['pay_type'] ?? null),
                    'start_at' => $this->normalizeDateTime($mapped['start_at'] ?? null),
                    'end_at' => $this->normalizeDateTime($mapped['end_at'] ?? null),
                    'original_end_at' => $this->normalizeDateTime($mapped['original_end_at'] ?? null),
                    'paid_at' => $this->normalizeDateTime($mapped['paid_at'] ?? null),
                    'converted_at' => $this->normalizeDateTime($mapped['converted_at'] ?? null),
                    'price_snapshot' => $this->jsonValue($mapped['price_snapshot'] ?? null),
                    'active_price_rule_snapshot' => $this->jsonValue($mapped['active_price_rule_snapshot'] ?? null),
                    'payment_snapshot' => $this->jsonValue($mapped['payment_snapshot'] ?? null),
                    'meta' => $this->jsonValue($mapped['meta'] ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $this->chunkedUpsert('reservations', $rowsToUpsert, ['legacy_source_id'], [
                'legacy_reservation_id', 'legacy_source_table', 'reservation_no', 'member_id', 'store_id',
                'room_id', 'origin_room_id', 'status', 'order_type', 'pay_type', 'start_at',
                'end_at', 'original_end_at', 'paid_at', 'converted_at', 'price_snapshot',
                'active_price_rule_snapshot', 'payment_snapshot', 'meta', 'updated_at',
            ], 100);
        });

        $reservationIdMap = DB::table('reservations')->pluck('id', 'legacy_source_id')->all();

        $this->legacy()->table('hy_prebook_sub')->orderBy('id')->chunk($chunk, function ($records) use ($reservationIdMap): void {
            $slotRows = [];
            foreach ($records as $row) {
                $mapped = $this->legacyPrebookMapper->mapPrebookSub((array) $row);
                $slotRows[] = [
                    'legacy_source_id' => (int) $mapped['legacy_source_id'],
                    'legacy_parent_id' => (int) ($mapped['legacy_parent_id'] ?? 0),
                    'reservation_id' => $reservationIdMap[(int) ($mapped['reservation_id'] ?? 0)] ?? null,
                    'reservation_no' => $mapped['reservation_no'],
                    'room_id' => $this->roomIdMap[(int) ($mapped['room_id'] ?? 0)] ?? null,
                    'package_plan_id' => $this->nullablePositiveInt($mapped['package_plan_id'] ?? null),
                    'status' => $mapped['status'],
                    'start_at' => $this->normalizeDateTime($mapped['start_at'] ?? null),
                    'end_at' => $this->normalizeDateTime($mapped['end_at'] ?? null),
                    'duration_seconds' => $mapped['duration_seconds'],
                    'amount_snapshot' => $this->jsonValue($mapped['amount_snapshot'] ?? null),
                    'meta' => $this->jsonValue($mapped['meta'] ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $this->chunkedUpsert('reservation_slots', $slotRows, ['legacy_source_id'], [
                'legacy_parent_id', 'reservation_id', 'reservation_no', 'room_id', 'package_plan_id',
                'status', 'start_at', 'end_at', 'duration_seconds', 'amount_snapshot', 'meta', 'updated_at',
            ], 200);
        });

        $this->line('Imported reservations and reservation_slots.');
    }

    private function importOrders(int $chunk): void
    {
        $this->legacy()->table('hy_order_game')->orderBy('id')->chunk($chunk, function ($records): void {
            $rowsToUpsert = [];
            foreach ($records as $row) {
                $legacyOrderId = (int) $row->id;
                $rowsToUpsert[] = [
                    'order_no' => $this->nullableString($row->out_trade_no ?? null) ?? ('legacy-order-' . $legacyOrderId),
                    'order_type' => $this->normalizeLegacyOrderType($row->order_type ?? null),
                    'status' => $this->mapLegacyOrderStatus($row->status ?? null),
                    'member_id' => $this->userIdMap[(int) ($row->member_id ?? 0)] ?? null,
                    'merchant_id' => $this->merchantUserIdMap[(int) ($row->staff_id ?? 0)] ?? null,
                    'store_id' => $this->storeIdMap[(int) ($row->store_id ?? 0)] ?? null,
                    'room_id' => $this->roomIdMap[(int) ($row->carport_id ?? 0)] ?? null,
                    'reservation_no' => $this->resolveReservationNoByLegacyId((int) ($row->prebook_id ?? 0)),
                    'source_no' => $this->nullableString($row->pay_out_trade_no ?? null),
                    'source_channel' => $this->normalizeLegacyPayType($row->pay_type ?? null),
                    'idempotency_key' => 'legacy-order-' . $legacyOrderId,
                    'original_amount' => $this->decimal($row->order_money ?? 0),
                    'final_amount' => $this->decimal($row->total_money ?? $row->pay_money ?? 0),
                    'ordered_at' => $this->fromTimestamp($row->create_time ?? null),
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? $row->pay_pay_time ?? null),
                    'completed_at' => $this->fromTimestamp($row->finish_time ?? null),
                    'legacy_source_table' => 'hy_order_game',
                    'legacy_source_id' => $legacyOrderId,
                    'meta' => json_encode([
                        'play_type' => $row->play_type ?? null,
                        'pay_type' => $row->pay_type ?? null,
                        'balance' => $row->balance ?? null,
                        'pay_balance' => $row->pay_balance ?? null,
                        'refund_money' => $row->refund_money ?? null,
                        'origin_carport_id' => $row->origin_carport_id ?? null,
                        'is_change_room' => $row->is_change_room ?? null,
                        'member_card_id' => $row->member_card_id ?? null,
                        'member_coupon_id' => $row->member_coupon_id ?? null,
                        'price_content' => $row->price_content ?? null,
                        'in_wash_price' => $row->in_wash_price ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->migrate_time ?? $row->finish_time ?? $row->pay_time ?? null) ?? now(),
                ];
            }

            $this->chunkedUpsert('orders', $rowsToUpsert, ['order_no'], [
                'order_type', 'status', 'member_id', 'merchant_id', 'store_id', 'room_id', 'reservation_no',
                'source_no', 'source_channel', 'idempotency_key', 'original_amount', 'final_amount',
                'ordered_at', 'paid_at', 'completed_at', 'legacy_source_table', 'legacy_source_id', 'meta', 'updated_at',
            ], 100);
        });

        $this->line('Imported orders.');
    }

    private function importOrderRenewals(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_order_game_sub')
            ->where(function ($query): void {
                $query->where('is_renew', 1)->orWhere('order_type', 3);
            })
            ->orderBy('id')
            ->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $legacyId = (int) $row->id;
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->order_id ?? 0));
                $rows[] = [
                    'legacy_source_id' => $legacyId,
                    'legacy_order_id' => (int) ($row->order_id ?? 0),
                    'renewal_no' => $this->nullableString($row->out_trade_no ?? null) ?? ('renewal-' . $legacyId),
                    'order_no' => $orderNo,
                    'member_id' => $this->userIdMap[(int) ($row->member_id ?? 0)] ?? null,
                    'store_id' => $this->storeIdMap[(int) ($row->store_id ?? 0)] ?? null,
                    'room_id' => $this->roomIdMap[(int) ($row->carport_id ?? 0)] ?? null,
                    'status' => $this->mapLegacyOrderStatus($row->status ?? null),
                    'duration_seconds' => max(0, (int) ($row->time_long ?? 0)) * 60,
                    'requested_amount' => $this->decimal($row->pay_money ?? 0),
                    'paid_amount' => $this->decimal($row->actual_online_money ?? $row->pay_money ?? 0),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? $row->pay_pay_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->pay_time ?? null) ?? now(),
                    'price_snapshot' => $this->jsonValue([
                        'price_content' => $row->price_content ?? null,
                        'in_wash_price' => $row->in_wash_price ?? null,
                        'plan_time' => $row->plan_time ?? null,
                    ]),
                    'meta' => $this->jsonValue([
                        'store_price_id' => $row->store_price_id ?? null,
                        'wash_price_id' => $row->wash_price_id ?? null,
                        'remark' => $row->remark ?? null,
                        'origin_carport_id' => $row->origin_carport_id ?? null,
                        'is_change_room' => $row->is_change_room ?? null,
                    ]),
                ];
            }
        });

        $this->chunkedUpsert('order_renewals', $rows, ['legacy_source_id'], [
            'legacy_order_id', 'renewal_no', 'order_no', 'member_id', 'store_id', 'room_id', 'status',
            'duration_seconds', 'requested_amount', 'paid_amount', 'paid_at', 'updated_at', 'price_snapshot', 'meta',
        ], 200);

        $this->line('Imported order_renewals: ' . count($rows));
    }

    private function importOrderRoomChanges(int $chunk): void
    {
        if (! $this->legacyHasTable('hy_order_change_room_log')) {
            $this->warn('Skipped order_room_changes import: legacy table hy_order_change_room_log not found.');

            return;
        }

        $rows = [];
        $this->legacy()->table('hy_order_change_room_log')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $legacyOrderId = (int) ($row->order_id ?? 0);
                $orderNo = $this->resolveOrderNoByLegacyOrderId($legacyOrderId);
                $rows[] = [
                    'order_id' => $legacyOrderId > 0 ? $legacyOrderId : null,
                    'order_no' => $orderNo,
                    'from_room_id' => $this->roomIdMap[(int) ($row->from_carport_id ?? 0)] ?? null,
                    'to_room_id' => $this->roomIdMap[(int) ($row->to_carport_id ?? 0)] ?? null,
                    'status' => 'completed',
                    'reason' => 'legacy_change_room',
                    'changed_at' => $this->fromTimestamp($row->create_time ?? null),
                    'meta' => $this->jsonValue([
                        'legacy_change_room_id' => $row->id ?? null,
                        'legacy_prebook_id' => $row->prebook_id ?? null,
                        'legacy_store_id' => $row->store_id ?? null,
                        'legacy_com_id' => $row->com_id ?? null,
                        'legacy_origin_carport_id' => $row->origin_carport_id ?? null,
                        'legacy_operator_id' => $row->operator_id ?? null,
                        'legacy_member_id' => $row->member_id ?? null,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        });

        $rows = collect($rows)
            ->unique(static fn (array $row): string => (string) ($row['order_no'] ?? '') . '|' . (string) ($row['changed_at'] ?? ''))
            ->values()
            ->all();

        $this->chunkedUpsert('order_room_changes', $rows, ['order_no', 'changed_at'], [
            'order_id', 'from_room_id', 'to_room_id', 'status', 'reason', 'meta', 'updated_at',
        ], 100);

        $this->line('Imported order_room_changes: ' . count($rows));
    }

    private function importOrderStateLogs(int $chunk): void
    {
        $rows = [];
        $importedCount = 0;
        $flushRows = function () use (&$rows, &$importedCount): void {
            if ($rows === []) {
                return;
            }

            $importedCount += count($rows);
            $this->chunkedUpsert('order_state_logs', $rows, ['log_no'], [
                'order_no', 'state_machine', 'from_state', 'to_state', 'action', 'context', 'meta', 'occurred_at', 'updated_at',
            ], 200);
            $rows = [];
        };
        $historyCount = $this->legacyHasTable('hy_order_game_history')
            ? (int) $this->legacy()->table('hy_order_game_history')->count()
            : 0;
        if ($historyCount > 0) {
            $this->legacy()->table('hy_order_game_history')->orderBy('origin_id')->chunk($chunk, function ($records) use (&$rows, $flushRows): void {
                foreach ($records as $row) {
                    $orderNo = $this->nullableString($row->out_trade_no ?? null) ?? $this->resolveOrderNoByLegacyOrderId((int) ($row->origin_id ?? 0));
                    if ($orderNo === null) {
                        continue;
                    }

                    $toState = $this->mapLegacyOrderStatus($row->status ?? null);
                    $rows[] = [
                        'log_no' => 'legacy-order-log-' . $row->origin_id . '-' . ($row->create_time ?? time()) . '-' . Str::random(6),
                        'order_no' => $orderNo,
                        'state_machine' => 'legacy_order_game',
                        'from_state' => 'unknown',
                        'to_state' => $toState,
                        'action' => 'legacy_import',
                        'context' => json_encode([
                            'legacy_origin_id' => $row->origin_id ?? null,
                            'legacy_status' => $row->status ?? null,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'meta' => json_encode([
                            'refund_money' => $row->refund_money ?? null,
                            'actual_online_money' => $row->actual_online_money ?? null,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'occurred_at' => $this->fromTimestamp($row->create_time ?? null),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (count($rows) >= 500) {
                        $flushRows();
                    }
                }
            });
        } else {
            $this->legacy()->table('hy_order_game')->orderBy('id')->chunk($chunk, function ($records) use (&$rows, $flushRows): void {
                foreach ($records as $row) {
                    $legacyOrderId = (int) $row->id;
                    $orderNo = $this->nullableString($row->out_trade_no ?? null) ?? $this->resolveOrderNoByLegacyOrderId($legacyOrderId);
                    if ($orderNo === null) {
                        continue;
                    }

                    $status = (int) ($row->status ?? 0);
                    $createdAt = $this->fromTimestamp($row->create_time ?? null) ?? now();
                    $paidAt = $this->fromTimestamp($row->pay_time ?? $row->pay_pay_time ?? null) ?? $createdAt;
                    $completedAt = $this->fromTimestamp($row->finish_time ?? null) ?? $paidAt;

                    $rows[] = $this->buildOrderStateLogRow(
                        'legacy-order-created-' . $legacyOrderId,
                        $orderNo,
                        'legacy_order_game',
                        'unknown',
                        'pending',
                        'order_created',
                        $createdAt,
                        [
                            'legacy_order_id' => $legacyOrderId,
                            'legacy_status' => $status,
                        ],
                        [
                            'original_amount' => $row->order_money ?? null,
                            'final_amount' => $row->total_money ?? null,
                        ]
                    );

                    if ($status >= 1 || (int) ($row->pay_time ?? 0) > 0 || (int) ($row->pay_pay_time ?? 0) > 0) {
                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-paid-' . $legacyOrderId,
                            $orderNo,
                            'legacy_order_game',
                            'pending',
                            'paid',
                            'payment_confirmed',
                            $paidAt,
                            [
                                'legacy_order_id' => $legacyOrderId,
                                'legacy_status' => $status,
                            ],
                            [
                                'pay_type' => $row->pay_type ?? null,
                                'pay_money' => $row->pay_money ?? null,
                            ]
                        );
                    }

                    if ($status >= 2) {
                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-in-use-' . $legacyOrderId,
                            $orderNo,
                            'legacy_order_game',
                            'paid',
                            'in_use',
                            'occupancy_started',
                            $paidAt,
                            [
                                'legacy_order_id' => $legacyOrderId,
                                'legacy_status' => $status,
                            ],
                            [
                                'room_id' => $row->carport_id ?? null,
                            ]
                        );
                    }

                    if ($status === 3 || (int) ($row->finish_time ?? 0) > 0) {
                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-completed-' . $legacyOrderId,
                            $orderNo,
                            'legacy_order_game',
                            'in_use',
                            'completed',
                            'order_completed',
                            $completedAt,
                            [
                                'legacy_order_id' => $legacyOrderId,
                                'legacy_status' => $status,
                            ],
                            [
                                'finish_time' => $row->finish_time ?? null,
                            ]
                        );
                    }

                    if ($status === 4) {
                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-cancelled-' . $legacyOrderId,
                            $orderNo,
                            'legacy_order_game',
                            'pending',
                            'cancelled',
                            'order_cancelled',
                            $completedAt,
                            [
                                'legacy_order_id' => $legacyOrderId,
                                'legacy_status' => $status,
                            ],
                            [
                                'remark' => $row->remark ?? null,
                            ]
                        );
                    }

                    if (count($rows) >= 500) {
                        $flushRows();
                    }
                }
            });

            $this->legacy()->table('hy_order_game_sub')
                ->where(function ($query): void {
                    $query->where('is_renew', 1)->orWhere('order_type', 3);
                })
                ->orderBy('id')
                ->chunk($chunk, function ($records) use (&$rows, $flushRows): void {
                    foreach ($records as $row) {
                        $legacyOrderId = (int) ($row->order_id ?? 0);
                        $orderNo = $this->resolveOrderNoByLegacyOrderId($legacyOrderId);
                        if ($orderNo === null) {
                            continue;
                        }

                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-renewal-' . $row->id,
                            $orderNo,
                            'legacy_order_game_sub',
                            'in_use',
                            'in_use',
                            'order_renewed',
                            $this->fromTimestamp($row->create_time ?? null) ?? now(),
                            [
                                'legacy_sub_order_id' => $row->id ?? null,
                                'legacy_order_id' => $legacyOrderId,
                            ],
                            [
                                'pay_money' => $row->pay_money ?? null,
                                'time_long' => $row->time_long ?? null,
                            ]
                        );

                        if (count($rows) >= 500) {
                            $flushRows();
                        }
                    }
                });

            if ($this->legacyHasTable('hy_order_change_room_log')) {
                $this->legacy()->table('hy_order_change_room_log')->orderBy('id')->chunk($chunk, function ($records) use (&$rows, $flushRows): void {
                    foreach ($records as $row) {
                        $legacyOrderId = (int) ($row->order_id ?? 0);
                        $orderNo = $this->resolveOrderNoByLegacyOrderId($legacyOrderId);
                        if ($orderNo === null) {
                            continue;
                        }

                        $rows[] = $this->buildOrderStateLogRow(
                            'legacy-order-room-change-' . $row->id,
                            $orderNo,
                            'legacy_order_change_room',
                            'in_use',
                            'in_use',
                            'change_room',
                            $this->fromTimestamp($row->create_time ?? null) ?? now(),
                            [
                                'legacy_change_room_id' => $row->id ?? null,
                                'legacy_order_id' => $legacyOrderId,
                            ],
                            [
                                'from_carport_id' => $row->from_carport_id ?? null,
                                'to_carport_id' => $row->to_carport_id ?? null,
                            ]
                        );

                        if (count($rows) >= 500) {
                            $flushRows();
                        }
                    }
                });
            }
        }

        $flushRows();

        $this->line('Imported order_state_logs: ' . $importedCount);
    }

    private function importPaymentOrders(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_order_pay_record')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $paymentOrderNo = $this->nullableString($row->out_trade_no ?? null) ?? ('payment-order-' . $row->id);
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->order_id ?? 0));
                $rows[] = [
                    'payment_order_no' => $paymentOrderNo,
                    'business_type' => ((int) ($row->ref_type ?? 1)) === 2 ? 'reservation' : 'order',
                    'business_no' => $orderNo,
                    'order_no' => $orderNo,
                    'reservation_no' => $this->resolveReservationNoByLegacyId((int) ($row->sub_order_id ?? 0)),
                    'channel_code' => $this->normalizeLegacyPayType($row->pay_channel ?? null),
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'paid' : 'pending',
                    'requested_amount' => $this->decimal($row->pay_amount ?? 0),
                    'paid_amount' => $this->decimal($row->pay_amount ?? 0),
                    'currency' => 'CNY',
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? null),
                    'updated_at' => now(),
                    'meta' => json_encode([
                        'coupon_amount' => $row->coupon_amount ?? null,
                        'refund_amount' => $row->refund_amount ?? null,
                        'refund_no' => $row->refund_no ?? null,
                        'coupon_id' => $row->coupon_id ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            }
        });

        foreach (array_chunk($rows, 1000) as $chunkRows) {
            DB::table('payment_orders')->upsert($chunkRows, ['payment_order_no'], [
                'business_type', 'business_no', 'order_no', 'reservation_no', 'channel_code',
                'status', 'requested_amount', 'paid_amount', 'paid_at', 'meta', 'updated_at',
            ]);
        }

        $this->line('Imported payment_orders: ' . count($rows));
    }

    private function importPaymentTransactions(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_order_pay_record')->orderBy('id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $paymentOrderNo = $this->nullableString($row->out_trade_no ?? null) ?? ('payment-order-' . $row->id);
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->order_id ?? 0));
                $rows[] = [
                    'payment_transaction_no' => 'pay-txn-' . $row->id,
                    'payment_order_no' => $paymentOrderNo,
                    'business_type' => ((int) ($row->ref_type ?? 1)) === 2 ? 'reservation' : 'order',
                    'business_no' => $orderNo,
                    'order_no' => $orderNo,
                    'renewal_no' => null,
                    'transaction_no' => $this->nullableString($row->channel_trade_no ?? null) ?? ('legacy-channel-' . $row->id),
                    'out_trade_no' => $paymentOrderNo,
                    'channel_code' => $this->normalizeLegacyPayType($row->pay_channel ?? null),
                    'channel_trade_no' => $this->nullableString($row->channel_trade_no ?? null),
                    'status' => ((int) ($row->status ?? 0)) === 1 ? 'SUCCESS' : 'PENDING',
                    'currency' => 'CNY',
                    'requested_amount' => $this->decimal($row->pay_amount ?? 0),
                    'confirmed_amount' => $this->decimal($row->pay_amount ?? 0),
                    'summary_amount' => $this->decimal($row->pay_amount ?? 0),
                    'pay_scene' => 'legacy',
                    'payer_id' => (string) ($row->member_id ?? ''),
                    'idempotency_key' => 'legacy-payment-' . $row->id,
                    'raw_request' => null,
                    'raw_response' => json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'paid_at' => $this->fromTimestamp($row->pay_time ?? null),
                    'reconciled_at' => null,
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => now(),
                ];
            }
        });

        foreach (array_chunk($rows, 1000) as $chunkRows) {
            DB::table('payment_transactions')->upsert($chunkRows, ['payment_transaction_no'], [
                'payment_order_no', 'business_type', 'business_no', 'order_no', 'transaction_no', 'out_trade_no',
                'channel_code', 'channel_trade_no', 'status', 'requested_amount', 'confirmed_amount',
                'summary_amount', 'payer_id', 'paid_at', 'raw_response', 'updated_at',
            ]);
        }

        $this->line('Imported payment_transactions: ' . count($rows));
    }

    private function importRefundOrders(int $chunk): void
    {
        $rows = [];
        $this->legacy()->table('hy_refund')->orderBy('orders_id')->chunk($chunk, function ($records) use (&$rows): void {
            foreach ($records as $row) {
                $orderNo = $this->resolveOrderNoByLegacyOrderId((int) ($row->orders_id ?? 0));
                $refundNo = $this->nullableString($row->out_refund_no ?? null) ?? ('refund-' . $row->orders_id);
                $rows[] = [
                    'refund_no' => $refundNo,
                    'business_order_no' => $orderNo ?? ('legacy-order-' . (int) ($row->orders_id ?? 0)),
                    'business_type' => 'order',
                    'status' => $this->mapLegacyRefundStatus((int) ($row->status ?? 0)),
                    'channel_type' => 'legacy',
                    'requested_amount' => $this->decimal($row->refund_money ?? 0),
                    'approved_amount' => $this->decimal($row->refund_money ?? 0),
                    'succeeded_amount' => ((int) ($row->status ?? 0)) === 1 ? $this->decimal($row->refund_money ?? 0) : '0.00',
                    'currency' => 'CNY',
                    'reason' => $this->nullableString($row->refund_error ?? null),
                    'rejection_reason' => null,
                    'needs_manual_compensation' => ((int) ($row->status ?? 0)) === 2 ? 1 : 0,
                    'reviewed_at' => $this->fromTimestamp($row->update_time ?? null),
                    'executed_at' => ((int) ($row->status ?? 0)) === 1 ? $this->fromTimestamp($row->update_time ?? null) : null,
                    'closed_at' => ((int) ($row->status ?? 0)) === 1 ? $this->fromTimestamp($row->update_time ?? null) : null,
                    'metadata' => json_encode([
                        'refund_id' => $row->refund_id ?? null,
                        'order_type' => $row->order_type ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $this->fromTimestamp($row->create_time ?? null),
                    'updated_at' => $this->fromTimestamp($row->update_time ?? null) ?? now(),
                ];
            }
        });

        $this->legacy()->table('hy_order_game')
            ->where(function ($query): void {
                $query->where('refund_money', '>', 0)
                    ->orWhere('refund_balance', '>', 0)
                    ->orWhere('refund_online', '>', 0)
                    ->orWhere('orig_refund_balance_status', '>', 0)
                    ->orWhere('orig_refund_online_status', '>', 0);
            })
            ->orderBy('id')
            ->chunk($chunk, function ($records) use (&$rows): void {
                foreach ($records as $row) {
                    $legacyOrderId = (int) ($row->id ?? 0);
                    $refundAmount = max(
                        (float) ($row->refund_money ?? 0),
                        (float) ($row->refund_balance ?? 0),
                        (float) ($row->refund_online ?? 0)
                    );
                    if ($refundAmount <= 0) {
                        continue;
                    }

                    $orderNo = $this->resolveOrderNoByLegacyOrderId($legacyOrderId);
                    $refundNo = $this->nullableString($row->pay_out_trade_no ?? null) ?? ('derived-refund-' . $legacyOrderId);
                    $rows[] = [
                        'refund_no' => $refundNo,
                        'business_order_no' => $orderNo ?? ('legacy-order-' . $legacyOrderId),
                        'business_type' => 'order',
                        'status' => 'succeeded',
                        'channel_type' => 'legacy_derived',
                        'requested_amount' => $this->decimal($refundAmount),
                        'approved_amount' => $this->decimal($refundAmount),
                        'succeeded_amount' => $this->decimal($refundAmount),
                        'currency' => 'CNY',
                        'reason' => $this->nullableString($row->remark ?? null),
                        'rejection_reason' => null,
                        'needs_manual_compensation' => 0,
                        'reviewed_at' => $this->fromTimestamp($row->refund_balance_time ?? $row->refund_online_time ?? null),
                        'executed_at' => $this->fromTimestamp($row->refund_balance_time ?? $row->refund_online_time ?? null),
                        'closed_at' => $this->fromTimestamp($row->refund_balance_time ?? $row->refund_online_time ?? null),
                        'metadata' => json_encode([
                            'derived_from' => 'hy_order_game',
                            'legacy_order_id' => $legacyOrderId,
                            'refund_balance' => $row->refund_balance ?? null,
                            'refund_online' => $row->refund_online ?? null,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $this->fromTimestamp($row->create_time ?? null),
                        'updated_at' => $this->fromTimestamp($row->refund_balance_time ?? $row->refund_online_time ?? null) ?? now(),
                    ];
                }
            });

        $this->chunkedUpsert('refund_orders', $rows, ['refund_no'], [
            'business_order_no', 'business_type', 'status', 'channel_type', 'requested_amount',
            'approved_amount', 'succeeded_amount', 'reason', 'needs_manual_compensation',
            'reviewed_at', 'executed_at', 'closed_at', 'metadata', 'updated_at',
        ], 200);

        $this->line('Imported refund_orders: ' . count($rows));
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function buildOrderStateLogRow(
        string $logNo,
        string $orderNo,
        string $stateMachine,
        string $fromState,
        string $toState,
        string $action,
        \Illuminate\Support\Carbon $occurredAt,
        array $context = [],
        array $meta = []
    ): array {
        return [
            'log_no' => $logNo,
            'order_no' => $orderNo,
            'state_machine' => $stateMachine,
            'from_state' => $fromState,
            'to_state' => $toState,
            'action' => $action,
            'context' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'occurred_at' => $occurredAt,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function legacy()
    {
        return DB::connection('legacy_mysql');
    }

    private function legacyHasTable(string $table): bool
    {
        return Schema::connection('legacy_mysql')->hasTable($table);
    }

    private function resolveMemberFranchiseeLegacyId(int $legacyMemberId, int $fallbackLegacyComId): int
    {
        $user = $this->legacy()->table('hy_member')->where('id', $legacyMemberId)->first(['com_id']);
        $legacyComId = (int) ($user->com_id ?? $fallbackLegacyComId);

        return $legacyComId > 0 ? $legacyComId : $fallbackLegacyComId;
    }

    private function findLegacyBalanceIdForMember(int $legacyMemberId): ?int
    {
        $legacyBalanceId = $this->legacy()->table('hy_balance')
            ->where('member_id', $legacyMemberId)
            ->value('id');

        return $legacyBalanceId !== null ? (int) $legacyBalanceId : null;
    }

    private function resolveOrderNoByLegacyOrderId(int $legacyOrderId): ?string
    {
        if ($legacyOrderId <= 0) {
            return null;
        }

        $orderNo = DB::table('orders')->where('legacy_source_id', $legacyOrderId)->value('order_no');

        return $orderNo !== null ? (string) $orderNo : null;
    }

    private function resolveReservationNoByLegacyId(int $legacyReservationId): ?string
    {
        if ($legacyReservationId <= 0) {
            return null;
        }

        $reservationNo = DB::table('reservations')->where('legacy_source_id', $legacyReservationId)->value('reservation_no');

        return $reservationNo !== null ? (string) $reservationNo : null;
    }

    private function mapFranchiseeStatus(mixed $legacyStatus): string
    {
        return match ((int) $legacyStatus) {
            1 => 'active',
            2 => 'paused',
            default => 'draft',
        };
    }

    private function mapLegacyOrderStatus(mixed $legacyStatus): string
    {
        return match ((int) $legacyStatus) {
            0 => 'pending',
            1 => 'paid',
            2 => 'in_use',
            3 => 'completed',
            4 => 'cancelled',
            default => 'unknown',
        };
    }

    private function mapLegacyRefundStatus(int $legacyStatus): string
    {
        return match ($legacyStatus) {
            1 => 'succeeded',
            2 => 'failed',
            default => 'pending',
        };
    }

    private function mapWalletTransactionType(int $legacyCate, bool $isCredit): string
    {
        return match ($legacyCate) {
            1 => $isCredit ? 'recharge' : 'consume',
            2 => 'refund',
            3 => 'merchant_adjust',
            default => $isCredit ? 'credit_adjust' : 'debit_adjust',
        };
    }

    private function mapPointsTransactionType(int $legacyCate, bool $isCredit): string
    {
        return match ($legacyCate) {
            1 => $isCredit ? 'earn' : 'spend',
            2 => 'sign_in',
            3 => 'expire',
            default => $isCredit ? 'credit_adjust' : 'debit_adjust',
        };
    }

    private function mapBenefitType(int $legacyCardType, int $legacyType): string
    {
        if ($legacyCardType === 2) {
            return 'coupon';
        }

        return match ($legacyType) {
            1 => 'member_card',
            2 => 'time_card',
            default => 'coupon',
        };
    }

    private function mapBenefitStatus(int $legacyStatus, int $legacyEndTimestamp): string
    {
        if ($legacyStatus !== 1) {
            return 'used';
        }

        if ($legacyEndTimestamp > 0 && $legacyEndTimestamp < time()) {
            return 'expired';
        }

        return 'active';
    }

    private function mapLegacyMerchantRoleCode(mixed $legacyAccountType): string
    {
        $normalized = strtolower(trim((string) $legacyAccountType));

        return match ($normalized) {
            '1', 'manager', 'store_manager', 'shop_manager' => 'store_manager',
            '3', 'cleaner', 'cleaning', 'housekeeping' => 'cleaner',
            '4', '5', 'agent', 'agent_admin', 'agent_manager' => 'agent_admin',
            default => 'staff',
        };
    }

    private function normalizeLegacyOrderType(mixed $legacyType): string
    {
        return match ((int) $legacyType) {
            1 => 'room',
            2 => 'reservation',
            3 => 'renewal',
            default => 'legacy',
        };
    }

    private function normalizeLegacyPayType(mixed $legacyPayType): string
    {
        return match ((int) $legacyPayType) {
            1 => 'wechat',
            2 => 'balance',
            3 => 'mixed',
            4 => 'alipay',
            default => 'legacy',
        };
    }

    private function decimal(mixed $value, int $scale = 2): string
    {
        return number_format((float) $value, $scale, '.', '');
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        $int = (int) $value;

        return $int > 0 ? $int : null;
    }

    private function fromTimestamp(mixed $value): ?\Illuminate\Support\Carbon
    {
        $timestamp = (int) $value;

        if ($timestamp <= 0) {
            return null;
        }

        return now()->createFromTimestamp($timestamp);
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_numeric($value)) {
            return $this->fromTimestamp($value)?->format('Y-m-d H:i:s');
        }

        return date('Y-m-d H:i:s', strtotime((string) $value));
    }

    private function jsonValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $value;
            }

            return json_encode(['raw' => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<string, int> $occupiedNameKeys
     */
    private function uniquifyRoomName(string $baseName, int $storeId, int $legacyCarportId, array &$occupiedNameKeys): string
    {
        $normalizedBaseName = trim($baseName) !== '' ? trim($baseName) : ('Room #' . $legacyCarportId);
        $candidate = $normalizedBaseName;
        $suffix = 0;

        while (true) {
            $key = $this->composeScopedKey($storeId, $candidate);
            $occupiedBy = $occupiedNameKeys[$key] ?? null;
            if ($occupiedBy === null || $occupiedBy === $legacyCarportId) {
                $occupiedNameKeys[$key] = $legacyCarportId;

                return $candidate;
            }

            $suffix++;
            $candidate = sprintf('%s#%d', $normalizedBaseName, $suffix === 1 ? $legacyCarportId : $legacyCarportId . '-' . $suffix);
        }
    }

    /**
     * @param array<string, int> $occupiedCodeKeys
     */
    private function uniquifyRoomCode(string $baseCode, int $legacyCarportId, array &$occupiedCodeKeys): string
    {
        $normalizedBaseCode = trim($baseCode) !== '' ? trim($baseCode) : ('room-' . $legacyCarportId);
        $candidate = $normalizedBaseCode;
        $suffix = 0;

        while (true) {
            $occupiedBy = $occupiedCodeKeys[$candidate] ?? null;
            if ($occupiedBy === null || $occupiedBy === $legacyCarportId) {
                $occupiedCodeKeys[$candidate] = $legacyCarportId;

                return $candidate;
            }

            $suffix++;
            $candidate = sprintf('%s-%d', $normalizedBaseCode, $suffix === 1 ? $legacyCarportId : $legacyCarportId . '-' . $suffix);
        }
    }

    private function composeScopedKey(int $scopeId, string $value): string
    {
        return $scopeId . '|' . $value;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, string>|string $uniqueBy
     * @param array<int, string> $updateColumns
     */
    private function chunkedUpsert(string $table, array $rows, array|string $uniqueBy, array $updateColumns, int $batchSize = 200): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, max(1, $batchSize)) as $batchRows) {
            DB::table($table)->upsert($batchRows, $uniqueBy, $updateColumns);
        }
    }
}
