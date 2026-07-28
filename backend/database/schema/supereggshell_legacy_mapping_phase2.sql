-- ============================================================================
-- SuperEggshell New - Legacy Mapping Phase 2 (P1 + P2 Full Supplement)
-- 精简版：只包含确认存在的目标表的映射
-- 生成时间: 2026-07-22
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- Step 1: 操作日志映射（仅映射到已确认存在的表）
-- ============================================================================

-- 1a. hy_com_log (商家操作日志, 3740条) → merchant_login_logs
INSERT IGNORE INTO `merchant_login_logs` (`merchant_user_id`, `legacy_staff_id`,
    `account_input`, `login_channel`, `successful`, `request_ip`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    COALESCE(mu.id, 0) AS merchant_user_id,
    cl.staff_id AS legacy_staff_id,
    COALESCE((SELECT mobile FROM hy_user WHERE id = cl.staff_id), CAST(cl.staff_id AS CHAR)) AS account_input,
    'operation' AS login_channel,
    1 AS successful,
    cl.ip AS request_ip,
    FROM_UNIXTIME(COALESCE(cl.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(cl.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(cl.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_com_log cl
LEFT JOIN franchisees f ON f.legacy_com_id = cl.com_id COLLATE utf8mb4_general_ci
LEFT JOIN merchant_users mu ON mu.default_franchisee_id = f.id
WHERE cl.create_time IS NOT NULL AND cl.create_time > 0;

-- 1b. hy_log (通用操作日志, 785条) → order_operation_logs
INSERT IGNORE INTO `order_operation_logs` (`operation_no`, `order_no`,
    `operation_type`, `operator_type`, `operator_id`, `payload`, `meta`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    CONCAT('OP-LOG-', l.id) AS operation_no,
    NULL AS order_no,
    COALESCE(l.action, 'unknown') AS operation_type,
    CASE WHEN l.uid > 0 THEN 'admin' ELSE 'system' END AS operator_type,
    COALESCE(l.uid, 0) AS operator_id,
    JSON_OBJECT(
        'query', SUBSTRING(COALESCE(l.query, ''), 1, 500),
        'url', l.url,
        'method', COALESCE(l.method, 'GET'),
        'msg', COALESCE(l.msg, '')
    ) AS payload,
    JSON_OBJECT('legacy_log_id', l.id, 'ip', l.ip) AS meta,
    FROM_UNIXTIME(COALESCE(l.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(l.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(l.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_log l
WHERE l.create_time IS NOT NULL AND l.create_time > 0;

-- 1c. hy_order_change_room_log (换房日志, 3条) → order_room_changes
INSERT IGNORE INTO `order_room_changes` (`order_no`, `from_room_id`, `to_room_id`,
    `reason`, `changed_at`, `created_at`, `updated_at`)
SELECT
    CONCAT('ORD-', crl.order_id) AS order_no,
    COALESCE(crl.from_carport_id, 0) AS from_room_id,
    COALESCE(crl.to_carport_id, 0) AS to_room_id,
    '用户换房' AS reason,
    FROM_UNIXTIME(COALESCE(crl.create_time, UNIX_TIMESTAMP())) AS changed_at,
    FROM_UNIXTIME(COALESCE(crl.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(crl.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_order_change_room_log crl
WHERE crl.create_time IS NOT NULL AND crl.create_time > 0;

-- 1d. hy_store_scanopen_log (扫码开门日志, 12条) → device_access_records
INSERT IGNORE INTO `device_access_records` (`device_id`, `store_id`, `room_id`,
    `credential_type`, `credential_value`, `result_status`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    NULL AS device_id,
    COALESCE(s.store_id, 0) AS store_id,
    NULL AS room_id,
    'openid' AS credential_type,
    CONCAT('member-', s.member_id) AS credential_value,
    CASE s.status WHEN 1 THEN 'success' ELSE 'failed' END AS result_status,
    FROM_UNIXTIME(COALESCE(s.create_time, UNIX_TIMESTAMP())) AS occurred_at,
    FROM_UNIXTIME(COALESCE(s.create_time, UNIX_TIMESTAMP())) AS created_at,
    FROM_UNIXTIME(COALESCE(s.create_time, UNIX_TIMESTAMP())) AS updated_at
FROM hy_store_scanopen_log s
WHERE s.create_time IS NOT NULL AND s.create_time > 0;


-- ============================================================================
-- Step 2: 分享订单映射（暂存到 legacy_row_mappings，待新系统支持）
-- ============================================================================

INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_order_share',
    CAST(os.id AS CHAR),
    CONCAT('SHR-', os.id),
    'order_shares_pending',
    NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_order_share os
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell',
    'hy_order_share_visitor',
    CAST(osv.id AS CHAR),
    CONCAT('SHRV-', osv.id),
    'order_share_visitors_pending',
    NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_order_share_visitor osv
WHERE osv.visit_time IS NOT NULL AND osv.visit_time > 0;


-- ============================================================================
-- Step 3: RBAC 权限体系迁移（只迁移到已确认存在的表）
-- ============================================================================

-- 3a. hy_role (角色定义, 2条) → merchant_roles
INSERT IGNORE INTO `merchant_roles` (`role_code`, `role_name`, `description`,
    `is_system`, `status`, `created_at`, `updated_at`)
SELECT
    CONCAT('role-', r.id), r.name, r.description, 1, 'active', NOW(), NOW()
FROM hy_role r;

-- 3b. hy_permission (权限定义, 133条) → merchant_permissions
INSERT IGNORE INTO `merchant_permissions` (`permission_code`, `permission_name`,
    `permission_scope`, `status`, `description`, `created_at`, `updated_at`)
SELECT
    CONCAT('perm-', p.id), p.name, 'other', 'active', p.description, NOW(), NOW()
FROM hy_permission p;

-- 3c. hy_role_permission (角色-权限关联, 91条) → merchant_role_permissions
INSERT IGNORE INTO `merchant_role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT
    COALESCE(r2.id, 0), COALESCE(p2.id, 0), NOW(), NOW()
FROM hy_role_permission rp
LEFT JOIN merchant_roles r2 ON r2.role_code = CONCAT('role-', rp.role_id)
LEFT JOIN merchant_permissions p2 ON p2.permission_code = CONCAT('perm-', rp.permission_id);

-- 3d. hy_user_role (用户-角色关联, 3条) → merchant_user_roles
INSERT IGNORE INTO `merchant_user_roles` (`merchant_user_id`, `role_id`, `created_at`, `updated_at`)
SELECT
    COALESCE(mu.id, 0), COALESCE(r2.id, 0), NOW(), NOW()
FROM hy_user_role ur
LEFT JOIN merchant_users mu ON mu.legacy_staff_id = ur.user_id COLLATE utf8mb4_general_ci
LEFT JOIN merchant_roles r2 ON r2.role_code = CONCAT('role-', ur.role_id);

-- 3e. hy_staff_auth (店员权限, 7条) → merchant_permission_logs
INSERT IGNORE INTO `merchant_permission_logs` (`merchant_user_id`, `action`, `change_snapshot`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    COALESCE(mu.id, 0), 'grant',
    JSON_OBJECT('legacy_staff_id', sa.staff_id, 'store_id', sa.store_id),
    FROM_UNIXTIME(COALESCE(sa.create_time, UNIX_TIMESTAMP())),
    FROM_UNIXTIME(COALESCE(sa.create_time, UNIX_TIMESTAMP())), NOW()
FROM hy_staff_auth sa
LEFT JOIN merchant_users mu ON mu.legacy_staff_id = sa.staff_id COLLATE utf8mb4_general_ci
WHERE sa.create_time IS NOT NULL AND sa.create_time > 0;


-- ============================================================================
-- Step 4: 配置数据迁移（暂存到 legacy_row_mappings，目标表待创建）
-- ============================================================================

INSERT IGNORE INTO `legacy_row_mappings` (`migration_batch_id`, `source_system`, `legacy_table`,
    `legacy_pk`, `legacy_code`, `target_table`, `target_pk`, `target_code`,
    `migration_status`, `created_at`, `updated_at`)
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_config', CAST(id AS CHAR), CONCAT('CFG-', id),
    'system_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_config WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_holiday', CAST(id AS CHAR), CONCAT('HOL-', id),
    'holiday_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_holiday WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_wechat', CAST(id AS CHAR), CONCAT('WX-', id),
    'wechat_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_wechat WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_wx_config', CAST(id AS CHAR), CONCAT('WXC-', id),
    'wechat_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_wx_config WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_third_config', CAST(id AS CHAR), CONCAT('TPC-', id),
    'third_party_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_third_config WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_store_pay_config_fy', CAST(id AS CHAR), CONCAT('SPC-', id),
    'store_payment_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_store_pay_config_fy WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_commission_config', CONCAT(`group`, '-', var_name), CONCAT('COM-', `group`, '-', var_name),
    'commission_configs_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_commission_config WHERE 1=1
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_banner', CAST(id AS CHAR), CONCAT('BAN-', id),
    'banners_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_banner WHERE cover IS NOT NULL AND cover != ''
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_articles', CAST(id AS CHAR), CONCAT('ART-', id),
    'articles_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_articles WHERE title IS NOT NULL AND title != ''
UNION ALL
SELECT
    (SELECT id FROM legacy_migration_batches WHERE batch_no = 'baseline-supereggshell-v1' LIMIT 1),
    'super_eggshell', 'hy_message', CAST(id AS CHAR), CONCAT('MSG-', id),
    'messages_pending', NULL, NULL, 'pending_target_table', NOW(), NOW()
FROM hy_message WHERE title IS NOT NULL;


-- ============================================================================
-- Step 5: IoT & 设备辅助数据（映射到已确认存在的表）
-- ============================================================================

-- 5a. hy_store_control (设备注册信息, 568条) → device_operation_logs (作为设备注册记录)
INSERT IGNORE INTO `device_operation_logs` (`operator_type`, `operator_id`, `operator_name`,
    `device_id`, `store_id`, `room_id`, `command_no`, `action_code`,
    `target_type`, `target_id`, `status`, `note`, `payload_json`,
    `occurred_at`, `created_at`, `updated_at`)
SELECT
    'system', 0, sc.name,
    sc.device_id,
    COALESCE(s.id, 0), NULL,
    CONCAT('REG-', sc.id),
    'register',
    'device', sc.id,
    CASE sc.status WHEN 1 THEN 'active' ELSE 'inactive' END,
    sc.remark,
    JSON_OBJECT('legacy_control_id', sc.id, 'device_no', sc.device_no, 'token', sc.token, 'prd_type', sc.prd_type),
    FROM_UNIXTIME(COALESCE(sc.register_time, UNIX_TIMESTAMP())),
    FROM_UNIXTIME(COALESCE(sc.register_time, UNIX_TIMESTAMP())),
    NOW()
FROM hy_store_control sc
LEFT JOIN stores s ON s.legacy_store_id = sc.store_id COLLATE utf8mb4_general_ci
WHERE sc.id IS NOT NULL;

-- 5b. hy_store_device_queue (设备任务队列, 21条) → device_commands
INSERT IGNORE INTO `device_commands` (`command_no`, `device_id`, `command_type`,
    `gateway_code`, `request_source`, `status`,
    `business_payload_json`, `command_payload_json`,
    `created_at`, `updated_at`)
SELECT
    CONCAT('Q-', q.id),
    NULL,
    CASE q.action WHEN 1 THEN 'power_on' WHEN 2 THEN 'power_off' WHEN 3 THEN 'restart' ELSE 'unknown' END,
    'unknown', 'legacy_migration',
    CASE q.status WHEN 0 THEN 'pending' WHEN 1 THEN 'sent' WHEN 2 THEN 'executed' ELSE 'failed' END,
    JSON_OBJECT('legacy_queue_id', q.id, 'store_device_id', q.store_device_id, 'content', q.content, 'lock_no', (SELECT lock_no FROM hy_store_device WHERE id = q.store_device_id LIMIT 1)),
    JSON_OBJECT('task_date', q.task_date, 'task_start_time', q.task_start_time, 'task_end_time', q.task_end_time),
    FROM_UNIXTIME(COALESCE(q.task_date, UNIX_TIMESTAMP())),
    FROM_UNIXTIME(COALESCE(q.action_time, q.task_date, UNIX_TIMESTAMP()))
FROM hy_store_device_queue q
WHERE q.id IS NOT NULL;

-- 5c. hy_com_huifu_account (汇付账户, 1条) → huifu_accounts
INSERT IGNORE INTO `huifu_accounts` (`franchisee_id`, `account_no`, `merchant_no`,
    `channel_type`, `subject_type`, `subject_name`,
    `status`, `channel_status`, `last_channel_balance`,
    `created_at`, `updated_at`)
SELECT
    COALESCE(f.id, 0), ha.huifu_id, ha.huifu_id,
    'huifu',
    CASE ha.cert_type WHEN '1' THEN 'personal' WHEN '2' THEN 'enterprise' ELSE 'other' END,
    ha.name,
    CASE ha.status WHEN 1 THEN 'active' ELSE 'inactive' END,
    'unknown', 0.00,
    FROM_UNIXTIME(COALESCE(ha.create_time, UNIX_TIMESTAMP())),
    FROM_UNIXTIME(COALESCE(ha.update_time, ha.create_time, UNIX_TIMESTAMP()))
FROM hy_com_huifu_account ha
LEFT JOIN franchisees f ON f.legacy_com_id = ha.com_id COLLATE utf8mb4_general_ci;


-- ============================================================================
-- 完成统计
-- ============================================================================
SELECT '=== Phase 2 数据补充映射完成 ===' AS info;

SELECT 'merchant_login_logs' AS tbl, COUNT(*) AS cnt FROM merchant_login_logs
UNION ALL SELECT 'order_operation_logs', COUNT(*) FROM order_operation_logs
UNION ALL SELECT 'order_room_changes', COUNT(*) FROM order_room_changes
UNION ALL SELECT 'device_access_records', COUNT(*) FROM device_access_records
UNION ALL SELECT 'merchant_roles', COUNT(*) FROM merchant_roles
UNION ALL SELECT 'merchant_permissions', COUNT(*) FROM merchant_permissions
UNION ALL SELECT 'merchant_role_permissions', COUNT(*) FROM merchant_role_permissions
UNION ALL SELECT 'merchant_user_roles', COUNT(*) FROM merchant_user_roles
UNION ALL SELECT 'merchant_permission_logs', COUNT(*) FROM merchant_permission_logs
UNION ALL SELECT 'device_operation_logs', COUNT(*) FROM device_operation_logs
UNION ALL SELECT 'device_commands', COUNT(*) FROM device_commands
UNION ALL SELECT 'huifu_accounts', COUNT(*) FROM huifu_accounts
UNION ALL SELECT 'legacy_row_mappings', COUNT(*) FROM legacy_row_mappings;

SET FOREIGN_KEY_CHECKS = 1;
