<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Application\Mappers;

class LegacyGenerateStoreMapper
{
    /**
     * GenerateStoreService compatibility notes:
     * - createStaff() currently hard-codes password 123456 via ph('123456'); new system must replace this with password_setup_required/invite flow
     * - createStore() infers default store types from taiqiu_list / qipai_list
     * - createCarport() auto-creates categories: 台球(type=1), 棋牌(type=2)
     * - billiards room names: A01, A02...
     * - chess room names: Q01, Q02...
     * - default device names follow room label + device suffix, for example A01锁球器 / A01无影灯 / Q01门锁 / Q01设备
     * - default wash-price template creates two segments: 00:00-12:00 and 12:00-00:00
     * - default price values: price=30, price_per_second=0.8333, yajin=100, min_spend=30, min_spend_time=3600, second_interval=43200, no_deposit_list=[1..9]
     *
     * @param array<string, mixed> $legacyParams
     * @return array<string, mixed>
     */
    public function map(array $legacyParams = []): array
    {
        $hasBilliards = count($legacyParams['taiqiu_list'] ?? []) > 0;
        $hasChess = count($legacyParams['qipai_list'] ?? []) > 0;

        $storeTypes = [];
        if ($hasBilliards) {
            $storeTypes[] = 'billiards';
        }
        if ($hasChess) {
            $storeTypes[] = 'chess_card';
        }

        return [
            'store_template' => [
                'template_no' => 'LEGACY-GENERATE-STORE',
                'name' => 'Legacy GenerateStore Default',
                'store_types' => $storeTypes,
                'store_status' => 'maintenance_upgrade',
                'enabled' => true,
                'staff_credential_mode' => 'password_setup_required',
                'meta' => [
                    'legacy_password_mode' => 'fixed_123456_removed',
                    'battery_warning_value' => 10,
                ],
            ],
            'room_templates' => [
                [
                    'category_name' => '台球',
                    'business_type' => 'billiards',
                    'room_prefix' => 'A',
                    'room_count' => count($legacyParams['taiqiu_list'] ?? []),
                    'start_sequence' => 1,
                    'requires_separate_category' => true,
                ],
                [
                    'category_name' => '棋牌',
                    'business_type' => 'chess_card',
                    'room_prefix' => 'Q',
                    'room_count' => count($legacyParams['qipai_list'] ?? []),
                    'start_sequence' => 1,
                    'requires_separate_category' => true,
                ],
            ],
            'device_templates' => [
                [
                    'business_type' => 'billiards',
                    'device_type' => 1,
                    'name_pattern' => '{room_name}锁球器',
                    'per_room' => true,
                    'enabled' => true,
                ],
                [
                    'business_type' => 'billiards',
                    'device_type' => 2,
                    'name_pattern' => '{room_name}无影灯',
                    'per_room' => true,
                    'enabled' => true,
                ],
                [
                    'business_type' => 'chess_card',
                    'device_type' => 4,
                    'name_pattern' => '{room_name}门锁',
                    'per_room' => true,
                    'enabled' => true,
                ],
                [
                    'business_type' => 'chess_card',
                    'device_type' => 2,
                    'name_pattern' => '{room_name}设备',
                    'per_room' => true,
                    'enabled' => true,
                ],
            ],
            'price_rule_templates' => [
                [
                    'business_type' => 'billiards',
                    'scope_type' => 'category',
                    'rule_name' => '台球默认价格模板',
                    'segments' => $this->defaultSegments(),
                ],
                [
                    'business_type' => 'chess_card',
                    'scope_type' => 'category',
                    'rule_name' => '棋牌默认价格模板',
                    'segments' => $this->defaultSegments(),
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultSegments(): array
    {
        return [
            [
                'start' => '00:00:00',
                'end' => '12:00:00',
                'price' => '30.00',
                'price_per_second' => '0.8333',
                'deposit_amount' => '100.00',
                'minimum_charge_amount' => '30.00',
                'minimum_charge_duration_seconds' => 3600,
                'second_interval' => 43200,
                'waiver_hours' => [1, 2, 3, 4, 5, 6, 7, 8, 9],
            ],
            [
                'start' => '12:00:00',
                'end' => '00:00:00',
                'price' => '30.00',
                'price_per_second' => '0.8333',
                'deposit_amount' => '100.00',
                'minimum_charge_amount' => '30.00',
                'minimum_charge_duration_seconds' => 3600,
                'second_interval' => 43200,
                'waiver_hours' => [1, 2, 3, 4, 5, 6, 7, 8, 9],
            ],
        ];
    }
}
