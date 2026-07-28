<?php

declare(strict_types=1);

namespace App\Modules\LegacyMigration\Application\Services;

final class LegacyMigrationDomainRegistry
{
    /**
     * @return array<string, array{label:string,order:int,tables:array<int, array<string, mixed>>,notes:string}>
     */
    public function all(): array
    {
        return [
            'core' => [
                'label' => 'Core org/member/room/order/payment import',
                'order' => 10,
                'notes' => 'Delegates to legacy:import and then syncs legacy_row_mappings.',
                'tables' => [
                    $this->row('hy_com', 'org', 'franchisees', 10, 'id', 'franchisee master'),
                    $this->row('hy_store', 'org', 'stores', 20, 'id', 'store master'),
                    $this->row('hy_member', 'user', 'users', 30, 'id', 'user master'),
                    $this->row('hy_member', 'user', 'member_profiles', 31, 'id', 'member profile'),
                    $this->row('hy_carport_cate', 'room', 'room_types', 40, 'id', 'room type'),
                    $this->row('hy_carport', 'room', 'rooms', 50, 'id', 'room master'),
                    $this->row('hy_card', 'benefit', 'benefit_templates', 60, 'id', 'benefit template'),
                    $this->row('hy_member_card', 'benefit', 'member_benefits', 61, 'id', 'owned member benefit'),
                    $this->row('hy_prebook', 'booking', 'reservations', 70, 'id', 'reservation master'),
                    $this->row('hy_prebook_sub', 'booking', 'reservation_slots', 71, 'id', 'reservation slot'),
                    $this->row('hy_order_game', 'order', 'orders', 80, 'id', 'room order'),
                    $this->row('hy_order_game_sub', 'order', 'order_items', 81, 'id', 'order item'),
                    $this->row('hy_order_pay_record', 'payment', 'payment_orders', 90, 'id', 'payment order'),
                    $this->row('hy_order_pay_record', 'payment', 'payment_transactions', 91, 'id', 'payment transaction'),
                    $this->row('hy_member_balance', 'wallet', 'wallet_transactions', 95, 'id', 'member wallet transaction'),
                    $this->row('hy_member_integral', 'points', 'points_transactions', 96, 'id', 'points transaction'),
                    $this->row('hy_staff', 'merchant', 'merchant_users', 97, 'id', 'merchant account'),
                ],
            ],
            'finance_benefit' => [
                'label' => 'Recharge/coupon/settlement/withdraw extensions',
                'order' => 20,
                'notes' => 'Migrates coupon, recharge, settlement and withdraw history.',
                'tables' => [
                    $this->row('hy_recharge', 'benefit', 'recharge_plans', 110, 'id', 'recharge plan'),
                    $this->row('hy_coupon', 'benefit', 'benefit_templates', 111, 'id', 'coupon template'),
                    $this->row('hy_card_store', 'benefit', 'benefit_templates', 112, 'id', 'benefit store scope'),
                    $this->row('hy_member_coupon', 'benefit', 'member_benefits', 113, 'id', 'owned coupon'),
                    $this->row('hy_order_card', 'benefit', 'benefit_orders', 114, 'id', 'benefit purchase order'),
                    $this->row('hy_order_recharge', 'wallet', 'recharge_orders', 115, 'id', 'recharge order'),
                    $this->row('hy_card_exchange_log', 'benefit', 'benefit_usage_logs', 116, 'id', 'coupon exchange log'),
                    $this->row('hy_com', 'settlement', 'franchisee_wallets', 117, 'id', 'franchisee opening wallet'),
                    $this->row('hy_com_balance', 'settlement', 'franchisee_wallet_transactions', 118, 'id', 'franchisee wallet transaction'),
                    $this->row('hy_balance_detail', 'settlement', 'settlement_entries', 119, 'id', 'settlement detail'),
                    $this->row('hy_com_commission', 'settlement', 'settlement_entries', 120, 'id', 'franchisee commission'),
                    $this->row('hy_hx_commission', 'settlement', 'settlement_entries', 121, 'id', 'verification commission'),
                    $this->row('hy_com_withdraw', 'settlement', 'withdraw_requests', 122, 'id', 'franchisee withdraw'),
                    $this->row('hy_member_commission', 'member', 'user_commission_transactions', 123, 'id', 'member commission'),
                    $this->row('hy_member_withdraw', 'member', 'user_withdraw_requests', 124, 'id', 'member withdraw'),
                ],
            ],
            'member_extension' => [
                'label' => 'Member addresses, sign-in and activity history',
                'order' => 30,
                'notes' => 'Migrates non-core member growth and activity records.',
                'tables' => [
                    $this->row('hy_member_address', 'member', 'member_addresses', 130, 'id', 'address book'),
                    $this->row('hy_member_login', 'member', 'member_login_logs', 131, 'member_id', 'login snapshot'),
                    $this->row('hy_member_online_record', 'member', 'member_activity_records', 132, 'id', 'online income activity'),
                    $this->row('hy_member_sign', 'member', 'sign_in_records', 133, 'id', 'sign in'),
                ],
            ],
            'content_config' => [
                'label' => 'Content, message, feedback and config',
                'order' => 40,
                'notes' => 'Migrates articles/banner/faq/message/config/sms.',
                'tables' => [
                    $this->row('hy_article_classify', 'content', 'content_items', 140, 'article_classify_id', 'article category'),
                    $this->row('hy_articles', 'content', 'content_items', 141, 'id', 'article content'),
                    $this->row('hy_banner', 'content', 'content_items', 142, 'id', 'banner content'),
                    $this->row('hy_notice', 'content', 'content_items', 143, 'id', 'notice content'),
                    $this->row('hy_faq', 'content', 'content_items', 144, 'id', 'faq content'),
                    $this->row('hy_config', 'config', 'system_config_entries', 145, 'id', 'system config'),
                    $this->row('hy_message', 'content', 'notification_records', 146, 'id', 'system message'),
                    $this->row('hy_feedback', 'content', 'feedback_records', 147, 'id', 'feedback'),
                    $this->row('hy_sms_logs', 'content', 'sms_delivery_logs', 148, 'id', 'sms log'),
                    $this->row('hy_sms_validate', 'content', 'sms_code_records', 149, 'id', 'sms code'),
                ],
            ],
            'merchant_rbac' => [
                'label' => 'Legacy permission and role model',
                'order' => 50,
                'notes' => 'Migrates legacy platform role and permission trees into merchant permission module.',
                'tables' => [
                    $this->row('hy_permission', 'merchant', 'merchant_permissions', 150, 'id', 'legacy permission'),
                    $this->row('hy_role', 'merchant', 'merchant_roles', 151, 'id', 'legacy role'),
                    $this->row('hy_role_permission', 'merchant', 'merchant_role_permissions', 152, 'id', 'legacy role permission'),
                ],
            ],
            'coach' => [
                'label' => 'Coach and assistant domain',
                'order' => 60,
                'notes' => 'Migrates coach profiles, schedules, orders, refunds and wallet history.',
                'tables' => [
                    $this->row('hy_coach_user', 'coach', 'coach_profiles', 160, 'id', 'coach profile'),
                    $this->row('hy_coach_user_drawing', 'coach', 'coach_profile_images', 161, 'id', 'coach image'),
                    $this->row('hy_coach_user_store', 'coach', 'coach_store_bindings', 162, 'id', 'coach store binding'),
                    $this->row('hy_coach_user_time', 'coach', 'coach_schedule_slots', 163, 'id', 'coach slot'),
                    $this->row('hy_coach_user_account', 'coach', 'coach_wallet_transactions', 164, 'id', 'coach wallet transaction'),
                    $this->row('hy_coach_order', 'coach', 'coach_service_orders', 165, 'id', 'coach order'),
                    $this->row('hy_coach_refund', 'coach', 'coach_refunds', 166, 'orders_id', 'coach refund'),
                ],
            ],
            'commerce' => [
                'label' => 'Goods and logistics domain',
                'order' => 70,
                'notes' => 'Migrates goods, sku and logistics history.',
                'tables' => [
                    $this->row('hy_goods', 'commerce', 'goods_spus', 170, 'id', 'goods spu'),
                    $this->row('hy_spec', 'commerce', 'goods_skus', 171, 'id', 'goods sku'),
                    $this->row('hy_order_goods', 'commerce', 'goods_order_items', 172, 'id', 'goods order item'),
                    $this->row('hy_logistics', 'commerce', 'logistics_companies', 173, 'id', 'logistics company'),
                    $this->row('hy_order_logistics', 'commerce', 'logistics_records', 174, 'orders_id', 'goods logistics'),
                ],
            ],
            'device_extension' => [
                'label' => 'Device extension and cleaning domain',
                'order' => 80,
                'notes' => 'Migrates monitor, access control, cupboard, face and capture records.',
                'tables' => [
                    $this->row('hy_store_monitor', 'device', 'device_store_monitors', 180, 'id', 'store monitor'),
                    $this->row('hy_store_control', 'device', 'device_access_controllers', 181, 'id', 'door access controller'),
                    $this->row('hy_store_control_log', 'device', 'device_access_logs', 182, 'id', 'door access log'),
                    $this->row('hy_store_cupboard_device', 'device', 'device_cupboards', 183, 'id', 'cupboard device'),
                    $this->row('hy_store_cupboard_door', 'device', 'device_cupboard_doors', 184, 'id', 'cupboard door'),
                    $this->row('hy_store_face', 'device', 'device_face_bindings', 185, 'id', 'face binding'),
                    $this->row('hy_aircon_resend', 'device', 'device_aircon_resend_jobs', 186, 'id', 'aircon resend job'),
                    $this->row('hy_carport_capture', 'device', 'carport_capture_records', 187, 'id', 'capture record'),
                    $this->row('hy_cleaning', 'device', 'cleaning_tasks', 188, 'id', 'cleaning task'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $legacyTable, string $moduleCode, string $targetTable, int $order, string $pkField, string $remark): array
    {
        return [
            'source_system' => 'super_eggshell',
            'legacy_table' => $legacyTable,
            'module_code' => $moduleCode,
            'target_table' => $targetTable,
            'migration_order' => $order,
            'pk_field' => $pkField,
            'remark' => $remark,
        ];
    }
}
