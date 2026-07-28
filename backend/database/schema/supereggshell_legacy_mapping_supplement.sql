-- ============================================================================
-- SuperEggshell New - Legacy Data Mapping Supplement
-- 补充映射脚本：覆盖已有脚本中缺失的表和未完全迁移的数据
-- 源数据库: super_eggshell (hy_ 前缀表)
-- 目标数据库: super_eggshell_test (新Schema表)
-- 生成时间: 2026-07-22
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- 14. Devices 补充映射（hy_store_device → devices）
-- 已有197条，源568条，约371条待补充
-- 匹配条件：通过 device_sn/lock_no 在 devices.serial_no/device_no 中不存在的记录
-- ============================================================================
INSERT IGNORE INTO `devices` (`device_no`, `store_id`, `device_protocol_id`, `name`,
    `device_kind`, `device_type`, `device_type_code`, `status`, `online_status`,
    `gateway_type_code`, `protocol_profile_code`, `gateway_id`, `gateway_device_id`,
    `serial_no`, `external_device_id`, `metadata`, `created_at`, `updated_at`)
SELECT
    COALESCE(NULLIF(d.device_sn, ''), CONCAT('DEV-', d.id)) AS device_no,
    COALESCE(new_s.id, 0) AS store_id,
    NULL AS device_protocol_id,
    COALESCE(d.name, CONCAT('设备-', d.id)) AS name,
    CASE d.type
        WHEN 1 THEN 'lock_ball'       -- 锁球器
        WHEN 2 THEN 'light'           -- 灯
        WHEN 3 THEN 'ac'              -- 空调
        WHEN 4 THEN 'smart_lock'      -- 智能门锁
        WHEN 5 THEN 'fresh_air'       -- 新风机
        WHEN 9 THEN 'controller_k500' -- K500控制器
        WHEN 10 THEN 'projector'      -- 投影仪
        WHEN 11 THEN 'curtain'        -- 窗帘
        WHEN 12 THEN 'socket'         -- 插座
        WHEN 13 THEN 'light_left'     -- 左照明
        WHEN 14 THEN 'light_right'    -- 右照明
        WHEN 19 THEN 'downlight'      -- 筒灯
        ELSE 'unknown'
    END AS device_kind,
    CASE d.type
        WHEN 1 THEN 'lock'
        WHEN 2 THEN 'light_bulb'
        WHEN 3 THEN 'hvac_ac'
        WHEN 4 THEN 'access_control'
        WHEN 5 THEN 'ventilation'
        WHEN 9 THEN 'controller'
        WHEN 10 THEN 'display'
        WHEN 11 THEN 'curtain'
        WHEN 12 THEN 'power_socket'
        WHEN 13 THEN 'light_bulb'
        WHEN 14 THEN 'light_bulb'
        WHEN 19 THEN 'light_bulb'
        ELSE 'unknown'
    END AS device_type,
    CASE d.type
        WHEN 1 THEN 'lock.ball'
        WHEN 2 THEN 'light.bulb'
        WHEN 3 THEN 'hvac.ac'
        WHEN 4 THEN 'access_control.smart_lock'
        WHEN 5 THEN 'ventilation.fresh_air'
        WHEN 9 THEN 'controller.k500'
        WHEN 10 THEN 'display.projector'
        WHEN 11 THEN 'curtain.electric'
        WHEN 12 THEN 'power.socket'
        WHEN 13 THEN 'light.bulb.left'
        WHEN 14 THEN 'light.bulb.right'
        WHEN 19 THEN 'light.downlight'
        ELSE 'unknown'
    END AS device_type_code,
    CASE d.status
        WHEN 0 THEN 'inactive'
        WHEN 1 THEN 'active'
        WHEN 2 THEN 'fault'
        ELSE 'inactive'
    END AS status,
    CASE d.net_statu
        WHEN 0 THEN 'offline'
        WHEN 1 THEN 'online'
        ELSE 'unknown'
    END AS online_status,
    'none' AS gateway_type_code,
    'none' AS protocol_profile_code,
    NULL AS gateway_id,
    NULL AS gateway_device_id,
    d.device_sn AS serial_no,
    CAST(d.id AS CHAR) AS external_device_id,
    JSON_OBJECT(
        'legacy_device_id', d.id,
        'legacy_store_id', d.store_id,
        'legacy_carport_id', d.carport_id,
        'lock_no', d.lock_no,
        'lock_type', d.lock_type,
        'lock_sn', d.lock_sn,
        'k500_device_id', d.k500_device_id,
        'relay_no', d.relay_no,
        'type', d.type,
        'battery', d.battery,
        'on_off', d.on_off,
        'air_mode', d.air_mode,
        'air_temp', d.air_temp,
        'air_wind', d.air_wind,
        'remark', d.remark,
        'is_ai', d.is_ai,
        'sub_type', d.sub_type
    ) AS metadata,
    FROM_UNIXTIME(COALESCE(d.update_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(d.update_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_store_device d
LEFT JOIN stores new_s ON new_s.legacy_store_id = d.store_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    SELECT 1 FROM devices dev
    WHERE dev.serial_no COLLATE utf8mb4_general_ci = d.device_sn
)
AND NOT EXISTS (
    SELECT 1 FROM devices dev
    WHERE dev.device_no COLLATE utf8mb4_general_ci = d.lock_no AND d.lock_no IS NOT NULL AND d.lock_no != ''
);

-- 记录devices补充映射到legacy_row_mappings
INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_store_device',
    CAST(d.id AS CHAR),
    d.device_sn,
    'devices',
    CAST(dev.id AS CHAR),
    dev.device_no,
    'mapped',
    NOW(),
    NOW()
FROM hy_store_device d
JOIN devices dev ON JSON_EXTRACT(dev.metadata, '$.legacy_device_id') COLLATE utf8mb4_general_ci = CAST(d.id AS CHAR) COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    SELECT 1 FROM legacy_row_mappings lrm
    WHERE lrm.source_system = 'super_eggshell' COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
      AND lrm.legacy_table = 'hy_store_device' COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
      AND lrm.legacy_pk = CAST(d.id AS CHAR) COLLATE utf8mb4_general_ci
      AND lrm.target_table = 'devices' COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
);


-- ============================================================================
-- 15. Store Images 映射（hy_store_pic → store_images）
-- 源75条，目标0条
-- ============================================================================
INSERT IGNORE INTO `store_images` (`store_id`, `legacy_store_pic_id`, `business_type`,
    `image_type`, `image_url`, `sort_order`, `is_cover`, `meta`,
    `created_at`, `updated_at`)
SELECT
    COALESCE(new_s.id, 0) AS store_id,
    p.id AS legacy_store_pic_id,
    NULL AS business_type,
    CASE p.type
        WHEN 0 THEN 'environment'
        WHEN 1 THEN 'cover'
        WHEN 2 THEN 'license'
        WHEN 3 THEN 'environment'
        ELSE 'environment'
    END AS image_type,
    p.path AS image_url,
    p.id AS sort_order,
    p.is_cover AS is_cover,
    JSON_OBJECT(
        'legacy_pic_id', p.id,
        'legacy_type', p.type,
        'legacy_create_time', p.create_time
    ) AS meta,
    FROM_UNIXTIME(COALESCE(p.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(p.update_time, UNIX_TIMESTAMP(), p.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_store_pic p
LEFT JOIN stores new_s ON new_s.legacy_store_id = p.store_id COLLATE utf8mb4_general_ci;

-- 记录store_images映射
INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_store_pic',
    CAST(p.id AS CHAR),
    p.path,
    'store_images',
    CAST(si.id AS CHAR),
    si.image_url,
    'mapped',
    NOW(),
    NOW()
FROM hy_store_pic p
JOIN store_images si ON si.legacy_store_pic_id = p.i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci;


-- ============================================================================
-- 16. Recharge Orders 映射（hy_order_recharge → recharge_orders）
-- 源33条，目标0条
-- ============================================================================
INSERT IGNORE INTO `recharge_orders` (`recharge_order_no`, `user_id`, `franchisee_id`,
    `store_id`, `recharge_plan_id`, `pay_amount`, `gift_amount`,
    `credited_total_amount`, `payable_amount`, `status`, `payment_order_no`,
    `payment_transaction_no`, `out_trade_no`, `paid_at`, `legacy_order_recharge_id`,
    `created_at`, `updated_at`)
SELECT
    CONCAT('RCG-', LPAD(r.id, 8, '0')) AS recharge_order_no,
    COALESCE(u.id, 0) AS user_id,
    COALESCE(f.id, 0) AS franchisee_id,
    COALESCE(s.id, 0) AS store_id,
    NULL AS recharge_plan_id,
    r.pay_money AS pay_amount,
    r.sale_money AS gift_amount,
    (r.pay_money + IFNULL(r.sale_money, 0)) AS credited_total_amount,
    r.pay_money AS payable_amount,
    CASE r.status
        WHEN 0 THEN 'wait_pay'
        WHEN 1 THEN 'paid'
        WHEN 2 THEN 'cancelled'
        WHEN 3 THEN 'refunded'
        ELSE 'wait_pay'
    END AS status,
    r.out_trade_no AS payment_order_no,
    r.transaction_id AS payment_transaction_no,
    r.out_trade_no AS out_trade_no,
    FROM_UNIXTIME(r.pay_time) AS paid_at,
    r.id AS legacy_order_recharge_id,
    FROM_UNIXTIME(COALESCE(r.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(r.pay_time, r.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_order_recharge r
LEFT JOIN users u ON u.legacy_member_id = r.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN franchisees f ON f.legacy_com_id = r.com_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN stores s ON s.legacy_store_id = r.store_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci;

-- 记录recharge_orders映射
INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_order_recharge',
    CAST(r.id AS CHAR),
    r.out_trade_no,
    'recharge_orders',
    CAST(ro.id AS CHAR),
    ro.recharge_order_no,
    'mapped',
    NOW(),
    NOW()
FROM hy_order_recharge r
JOIN recharge_orders ro ON ro.legacy_order_recharge_id = r.id COLLATE utf8mb4_general_ci;


-- ============================================================================
-- 17. Benefit Orders 卡券订单映射（hy_order_card → benefit_orders）
-- 源464条，目标0条
-- ============================================================================
INSERT IGNORE INTO `benefit_orders` (`benefit_order_no`, `user_id`, `template_id`,
    `benefit_type`, `status`, `source_type`, `source_id`, `source_no`,
    `source_channel`, `payment_order_no`, `payment_transaction_no`,
    `out_trade_no`, `franchisee_id`, `store_id`, `paid_at`, `metadata`,
    `created_at`, `updated_at`)
SELECT
    CONCAT('BORD-', LPAD(oc.id, 8, '0')) AS benefit_order_no,
    COALESCE(u.id, 0) AS user_id,
    COALESCE(bt.id, oc.card_id) AS template_id,
    CASE oc.order_type
        WHEN 1 THEN 'membership_card'
        WHEN 2 THEN 'time_card'
        WHEN 3 THEN 'coupon'
        WHEN 4 THEN 'stored_value'
        ELSE 'membership_card'
    END AS benefit_type,
    CASE oc.status
        WHEN 0 THEN 'wait_pay'
        WHEN 1 THEN 'paid'
        WHEN 2 THEN 'cancelled'
        WHEN 3 THEN 'refunded'
        ELSE 'wait_pay'
    END AS status,
    'legacy_hy_order_card' AS source_type,
    CAST(oc.id AS CHAR) AS source_id,
    oc.out_trade_no AS source_no,
    CASE oc.pay_type
        WHEN 1 THEN 'wechat'
        WHEN 2 THEN 'alipay'
        WHEN 3 THEN 'balance'
        WHEN 4 THEN 'card'
        ELSE 'unknown'
    END AS source_channel,
    oc.out_trade_no AS payment_order_no,
    oc.transaction_id AS payment_transaction_no,
    oc.out_trade_no AS out_trade_no,
    COALESCE(f.id, 0) AS franchisee_id,
    COALESCE(s.id, 0) AS store_id,
    FROM_UNIXTIME(oc.pay_time) AS paid_at,
    JSON_OBJECT(
        'legacy_order_card_id', oc.id,
        'legacy_card_id', oc.card_id,
        'legacy_coupon_id', oc.coupon_id,
        'legacy_member_card_id', oc.member_card_id,
        'pay_type', oc.pay_type,
        'pt_fund', oc.pt_fund,
        'com_fund', oc.com_fund,
        'agent_fund', oc.agent_fund,
        'order_game_id', oc.order_game_id,
        'order_renew_id', oc.order_renew_id,
        'prebook_id', oc.prebook_id,
        'cd', oc.cd
    ) AS metadata,
    FROM_UNIXTIME(COALESCE(oc.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(oc.pay_time, oc.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_order_card oc
LEFT JOIN users u ON u.legacy_member_id = oc.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN franchisees f ON f.legacy_com_id = oc.com_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN stores s ON s.legacy_store_id = oc.store_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN benefit_templates bt ON bt.legacy_card_id = oc.card_id COLLATE utf8mb4_general_ci;

-- 记录benefit_orders映射
INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_order_card',
    CAST(oc.id AS CHAR),
    oc.out_trade_no,
    'benefit_orders',
    CAST(bo.id AS CHAR),
    bo.benefit_order_no,
    'mapped',
    NOW(),
    NOW()
FROM hy_order_card oc
JOIN benefit_orders bo ON JSON_EXTRACT(bo.metadata, '$.legacy_order_card_id') = oc.id;


-- ============================================================================
-- 18. Benefit Usage Logs 卡券核销映射（hy_card_exchange_log → benefit_usage_logs）
-- 源315条，目标0条
-- ============================================================================
INSERT IGNORE INTO `benefit_usage_logs` (`usage_no`, `member_benefit_id`, `benefit_no`,
    `template_id`, `user_id`, `action_type`, `quantity`, `before_balance`,
    `after_balance`, `source_module`, `source_type`, `source_id`, `source_no`,
    `remark`, `occurred_at`, `created_at`, `updated_at`)
SELECT
    CONCAT('BUL-', LPAD(cel.id, 8, '0')) AS usage_no,
    COALESCE(mb.id, 0) AS member_benefit_id,
    NULL AS benefit_no,
    COALESCE(bt.id, cel.card_id) AS template_id,
    COALESCE(u.id, 0) AS user_id,
    CASE cel.use_type
        WHEN 0 THEN 'consume'
        WHEN 1 THEN 'consume'
        WHEN 2 THEN 'expire'
        WHEN 3 THEN 'refund'
        ELSE 'consume'
    END AS action_type,
    1 AS quantity,
    GREATEST(cel.free_time + cel.time_long, 0) AS before_balance,
    GREATEST(cel.free_time + cel.time_long - cel.time_long, 0) AS after_balance,
    'card_exchange' AS source_module,
    'hy_card_exchange_log' AS source_type,
    CAST(cel.id AS CHAR) AS source_id,
    CONCAT('CEL-', cel.id) AS source_no,
    CONCAT(
        CASE cel.card_type WHEN 1 THEN '次卡' WHEN 2 THEN '时长卡' ELSE '未知' END,
        ' 核销, 时长:', cel.time_long, ', 价格:', cel.price
    ) AS remark,
    FROM_UNIXTIME(COALESCE(cel.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(cel.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(cel.update_time, cel.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_card_exchange_log cel
LEFT JOIN users u ON u.legacy_member_id = cel.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN member_benefits mb ON mb.user_id = u.id COLLATE utf8mb4_general_ci AND mb.template_id = COALESCE((SELECT id FROM benefit_templates bt2 WHERE bt2.legacy_card_id = cel.card_id LIMIT 1), cel.card_id)
LEFT JOIN benefit_templates bt ON bt.legacy_card_id = cel.card_id COLLATE utf8mb4_general_ci;

-- 记录benefit_usage_logs映射
INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_card_exchange_log',
    CAST(cel.id AS CHAR),
    CONCAT('CEL-', cel.id),
    'benefit_usage_logs',
    CAST(bul.id AS CHAR),
    bul.usage_no,
    'mapped',
    NOW(),
    NOW()
FROM hy_card_exchange_log cel
JOIN benefit_usage_logs bul ON bul.source_id COLLATE utf8mb4_general_ci = CAST(cel.id AS CHAR);


-- ============================================================================
-- 19. Withdraw Requests 提现记录映射（hy_com_withdraw + hy_member_withdraw → withdraw_requests）
-- 源: hy_com_withdraw=1, hy_member_withdraw≈0
-- ============================================================================
-- 19a. 商家提现 (hy_com_withdraw)
INSERT IGNORE INTO `withdraw_requests` (`request_no`, `franchisee_id`, `wallet_id`,
    `wallet_type`, `channel_account_id`, `amount`, `fee_amount`, `net_amount`,
    `status`, `requested_at`, `approved_at`, `remark`,
    `created_at`, `updated_at`)
SELECT
    CONCAT('WDR-CW-', LPAD(cw.id, 8, '0')) AS request_no,
    COALESCE(f.id, 0) AS franchisee_id,
    COALESCE(fw.id, 0) AS wallet_id,
    'settlement' AS wallet_type,
    cw.card AS channel_account_id,
    cw.money AS amount,
    COALESCE(cw.fee, 0) AS fee_amount,
    cw.arrival_money AS net_amount,
    CASE cw.status
        WHEN 0 THEN 'pending_review'
        WHEN 1 THEN 'approved'
        WHEN 2 THEN 'processing'
        WHEN 3 THEN 'completed'
        WHEN 4 THEN 'rejected'
        WHEN 5 THEN 'failed'
        ELSE 'pending_review'
    END AS status,
    FROM_UNIXTIME(COALESCE(cw.create_time, UNIX_TIMESTAMP())) AS requested_at,
    FROM_UNIXTIME(IF(cw.success_time > 0, cw.success_time, NULL)) AS approved_at,
    CONCAT(
        IFNULL(cw.des, ''),
        IF(cw.fail_reason IS NOT NULL AND cw.fail_reason != '', CONCAT(' 失败原因:', cw.fail_reason), '')
    ) AS remark,
    FROM_UNIXTIME(COALESCE(cw.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(GREATEST(cw.success_time, cw.create_time), UNIX_TIMESTAMP())) AS updated_at
FROM hy_com_withdraw cw
LEFT JOIN franchisees f ON f.legacy_com_id = cw.com_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN franchisee_wallets fw ON fw.franchisee_id = f.id COLLATE utf8mb4_general_ci;

-- 19b. 会员提现 (hy_member_withdraw)
INSERT IGNORE INTO `withdraw_requests` (`request_no`, `franchisee_id`, `wallet_id`,
    `wallet_type`, `channel_account_id`, `amount`, `fee_amount`, `net_amount`,
    `status`, `requested_at`, `remark`,
    `created_at`, `updated_at`)
SELECT
    CONCAT('WDR-MW-', LPAD(mw.id, 8, '0')) AS request_no,
    0 AS franchisee_id,
    COALESCE(wa.id, 0) AS wallet_id,
    'balance' AS wallet_type,
    mw.account AS channel_account_id,
    mw.money AS amount,
    COALESCE(mw.fee, 0) AS fee_amount,
    mw.arrival_money AS net_amount,
    CASE mw.status
        WHEN 0 THEN 'pending_review'
        WHEN 1 THEN 'approved'
        WHEN 2 THEN 'processing'
        WHEN 3 THEN 'completed'
        WHEN 4 THEN 'rejected'
        WHEN 5 THEN 'failed'
        ELSE 'pending_review'
    END AS status,
    FROM_UNIXTIME(COALESCE(mw.create_time, UNIX_TIMESTAMP())) AS requested_at,
    CONCAT(IFNULL(mw.des, ''), IFNULL(mw.realname, '')) AS remark,
    FROM_UNIXTIME(COALESCE(mw.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(GREATEST(mw.success_time, mw.create_time), UNIX_TIMESTAMP())) AS updated_at
FROM hy_member_withdraw mw
LEFT JOIN users u ON u.legacy_member_id = mw.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN wallet_accounts wa ON wa.user_id = u.id COLLATE utf8mb4_general_ci;


-- ============================================================================
-- 20. Merchant Login Logs 补充映射（hy_login_log → merchant_login_logs）
-- 源125条，目标已有30条，补充~95条
-- 注意: hy_login_log.uid 对应 hy_user.id (B端管理员)
-- ============================================================================
INSERT IGNORE INTO `merchant_login_logs` (`merchant_user_id`, `legacy_staff_id`,
    `account_input`, `login_channel`, `successful`, `request_ip`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    COALESCE(mu.id, 0) AS merchant_user_id,
    ll.uid AS legacy_staff_id,
    COALESCE((SELECT mobile FROM hy_user WHERE id = ll.uid), CAST(ll.uid AS CHAR)) AS account_input,
    'account_password' AS login_channel,
    1 AS successful,
    ll.ip AS request_ip,
    FROM_UNIXTIME(COALESCE(ll.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(ll.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(ll.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_login_log ll
LEFT JOIN merchant_users mu ON mu.legacy_staff_id = ll.ui COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    -- 避免重复导入已有的登录日志
    SELECT 1 FROM merchant_login_logs mll
    WHERE mll.legacy_staff_id = ll.uid
      AND mll.occurred_at = FROM_UNIXTIME(ll.create_time)
);


-- ============================================================================
-- 21. User Sessions 映射（hy_member_login → user_sessions）
-- 源564条，目标0条（sessions有8条但格式不同）
-- ============================================================================
INSERT IGNORE INTO `user_sessions` (`user_id`, `session_id`, `client_type`,
    `status`, `request_ip`, `last_used_at`, `expires_at`,
    `created_at`, `updated_at`)
SELECT
    COALESCE(u.id, 0) AS user_id,
    CONCAT('sess-ml-', ml.member_id, '-', COALESCE(ml.last_login_time, 0)) AS session_id,
    'miniapp' AS client_type,
    'active' AS status,
    NULL AS request_ip,
    FROM_UNIXTIME(COALESCE(ml.last_login_time, UNIX_TIMESTAMP())) AS last_used_at,
    DATE_ADD(FROM_UNIXTIME(COALESCE(ml.last_login_time, UNIX_TIMESTAMP())), INTERVAL 30 DAY) AS expires_at,
    FROM_UNIXTIME(COALESCE(ml.last_login_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(GREATEST(ml.last_handle_time, ml.last_login_time), UNIX_TIMESTAMP())) AS updated_at
FROM hy_member_login ml
LEFT JOIN users u ON u.legacy_member_id = ml.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
WHERE ml.last_login_time IS NOT NULL AND ml.last_login_time > 0;


-- ============================================================================
-- 22. Franchisee Wallet Transactions 补充（hy_com_balance → franchisee_wallet_transactions）
-- 源124条，目标已有1279条（可能已部分映射），检查并补充
-- ============================================================================
INSERT IGNORE INTO `franchisee_wallet_transactions` (`transaction_no`, `wallet_id`,
    `franchisee_id`, `wallet_type`, `transaction_type`, `amount`,
    `before_available_balance`, `after_available_balance`,
    `before_frozen_balance`, `after_frozen_balance`,
    `source_module`, `source_type`, `source_id`, `remark`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    CONCAT('FWT-CB-', cb.id, '-', cb.create_time) AS transaction_no,
    COALESCE(fw.id, 0) AS wallet_id,
    COALESCE(f.id, 0) AS franchisee_id,
    'settlement' AS wallet_type,
    CASE cb.type
        WHEN 1 THEN 'income'
        WHEN 2 THEN 'expense'
        WHEN 3 THEN 'freeze'
        WHEN 4 THEN 'unfreeze'
        WHEN 5 THEN 'withdraw'
        WHEN 6 THEN 'withdraw_cancel'
        ELSE 'income'
    END AS transaction_type,
    cb.number AS amount,
    cb.old AS before_available_balance,
    cb.surplus AS after_available_balance,
    0 AS before_frozen_balance,
    0 AS after_frozen_balance,
    'legacy_com_balance' AS source_module,
    CASE cb.cate
        WHEN 1 THEN 'order_settlement'
        WHEN 2 THEN 'withdraw'
        WHEN 3 THEN 'adjustment'
        WHEN 4 THEN 'refund'
        WHEN 5 THEN 'commission'
        ELSE 'other'
    END AS source_type,
    CAST(cb.orders_id AS CHAR) AS source_id,
    cb.remark AS remark,
    FROM_UNIXTIME(COALESCE(cb.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(cb.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(cb.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_com_balance cb
LEFT JOIN franchisees f ON f.legacy_com_id = cb.com_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN franchisee_wallets fw ON fw.franchisee_id = f.id COLLATE utf8mb4_general_ci AND fw.wallet_type = 'settlement'
WHERE NOT EXISTS (
    SELECT 1 FROM franchisee_wallet_transactions fwt
    WHERE fwt.source_module = 'legacy_com_balance'
      AND fwt.source_id = CAST(cb.orders_id AS CHAR)
      AND fwt.amount = cb.number
);


-- ============================================================================
-- 23. Wallet Transactions 用户余额流水补充（hy_member_balance → wallet_transactions）
-- 源1291条，目标已有4348条，检查并补充差异
-- 注意: hy_member_balance 是余额变动明细（每次变动一条记录）
-- ============================================================================
INSERT IGNORE INTO `wallet_transactions` (`transaction_no`, `wallet_id`, `user_id`,
    `wallet_type`, `transaction_type`, `amount`, `before_balance`, `after_balance`,
    `source_module`, `source_type`, `source_id`, `remark`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    CONCAT('WLT-MB-', mb.id, '-', mb.create_time) AS transaction_no,
    COALESCE(wa.id, 0) AS wallet_id,
    COALESCE(u.id, 0) AS user_id,
    'balance' AS wallet_type,
    CASE
        WHEN mb.number > 0 THEN 'income'
        WHEN mb.number < 0 THEN 'expense'
        ELSE 'adjustment'
    END AS transaction_type,
    ABS(mb.number) AS amount,
    mb.old AS before_balance,
    mb.surplus AS after_balance,
    'legacy_member_balance' AS source_module,
    CASE mb.type
        WHEN 1 THEN 'recharge'
        WHEN 2 THEN 'consume'
        WHEN 3 THEN 'refund'
        WHEN 4 THEN 'adjustment'
        WHEN 5 THEN 'gift'
        WHEN 6 THEN 'withdraw'
        WHEN 7 THEN 'card_purchase'
        WHEN 8 THEN 'card_consume'
        ELSE 'other'
    END AS source_type,
    CAST(mb.orders_id AS CHAR) AS source_id,
    mb.remark AS remark,
    FROM_UNIXTIME(COALESCE(mb.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(mb.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(mb.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_member_balance mb
LEFT JOIN users u ON u.legacy_member_id = mb.member_i COLLATE utf8mb4_general_ci COLLATE utf8mb4_general_ci
LEFT JOIN wallet_accounts wa ON wa.user_id = u.id COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    SELECT 1 FROM wallet_transactions wt
    WHERE wt.source_module = 'legacy_member_balance'
      AND wt.source_id = CAST(mb.orders_id AS CHAR)
      AND wt.amount = ABS(mb.number)
      AND wt.occurred_at = FROM_UNIXTIME(mb.create_time)
);


-- ============================================================================
-- 完成统计
-- ============================================================================
SELECT '=== 数据补充映射完成 ===' AS info;

SELECT 'devices' AS tbl, COUNT(*) AS cnt FROM devices
UNION ALL SELECT 'store_images', COUNT(*) FROM store_images
UNION ALL SELECT 'recharge_orders', COUNT(*) FROM recharge_orders
UNION ALL SELECT 'benefit_orders', COUNT(*) FROM benefit_orders
UNION ALL SELECT 'benefit_usage_logs', COUNT(*) FROM benefit_usage_logs
UNION ALL SELECT 'withdraw_requests', COUNT(*) FROM withdraw_requests
UNION ALL SELECT 'merchant_login_logs', COUNT(*) FROM merchant_login_logs
UNION ALL SELECT 'user_sessions', COUNT(*) FROM user_sessions
UNION ALL SELECT 'franchisee_wallet_transactions', COUNT(*) FROM franchisee_wallet_transactions
UNION ALL SELECT 'wallet_transactions', COUNT(*) FROM wallet_transactions;

SET FOREIGN_KEY_CHECKS = 1;
