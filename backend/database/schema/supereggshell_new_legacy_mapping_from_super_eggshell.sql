USE supereggshell_new_test;

-- =====================================================================
-- Super Eggshell legacy -> current Laravel schema baseline mapping script
-- Source schema: super_eggshell
-- Target schema: supereggshell_new_test
--
-- Scope
-- 1. Seed legacy migration batch and registry metadata.
-- 2. Import first-wave baseline business data into the CURRENT Laravel
--    tables that already exist in supereggshell_new_test.
-- 3. Write legacy_row_mappings for traceability.
-- 4. Record a small set of deterministic reconciliation issues/checkpoints.
--
-- Notes
-- 1. This script is idempotent: it uses ON DUPLICATE KEY UPDATE / stable keys.
-- 2. It is aligned to the CURRENT migrated schema, not to the older
--    greenfield draft columns that no longer exist.
-- 3. Merchant password migration still uses a fixed imported password hash,
--    consistent with local legacy-import behavior.
-- =====================================================================

SET NAMES utf8mb4;
SET collation_connection = 'utf8mb4_unicode_ci';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 0. Migration batch seed
-- ---------------------------------------------------------------------

INSERT INTO `legacy_migration_batches`
(
  `batch_no`,
  `source_system`,
  `batch_name`,
  `migration_scope`,
  `status`,
  `started_at`,
  `source_snapshot_ref`,
  `summary_payload`,
  `created_at`,
  `updated_at`
)
VALUES
(
  'LEGACY-SUPER-EGGSHELL-SQL-BASELINE-20260716',
  'super_eggshell',
  'Legacy baseline migration from super_eggshell via executable SQL',
  'baseline',
  'prepared',
  NOW(),
  'super_eggshell.sql',
  JSON_OBJECT(
    'source_schema', 'super_eggshell',
    'target_schema', 'supereggshell_new_test',
    'script', 'supereggshell_new_legacy_mapping_from_super_eggshell.sql',
    'mode', 'sql-baseline-compatible-with-current-laravel-schema'
  ),
  NOW(),
  NOW()
)
ON DUPLICATE KEY UPDATE
  `batch_name` = VALUES(`batch_name`),
  `migration_scope` = VALUES(`migration_scope`),
  `status` = VALUES(`status`),
  `started_at` = VALUES(`started_at`),
  `source_snapshot_ref` = VALUES(`source_snapshot_ref`),
  `summary_payload` = VALUES(`summary_payload`),
  `updated_at` = CURRENT_TIMESTAMP;

SET @migration_batch_id := (
  SELECT `id`
  FROM `legacy_migration_batches`
  WHERE `batch_no` = 'LEGACY-SUPER-EGGSHELL-SQL-BASELINE-20260716'
  LIMIT 1
);

-- ---------------------------------------------------------------------
-- 1. Legacy table registry seed
-- ---------------------------------------------------------------------

INSERT INTO `legacy_table_registry`
(
  `source_system`,
  `legacy_table`,
  `module_code`,
  `target_table`,
  `migration_order`,
  `pk_field`,
  `remark`,
  `created_at`,
  `updated_at`
)
VALUES
('super_eggshell', 'hy_com',              'org',        'franchisees',                    10, 'id', 'franchisee master',                     NOW(), NOW()),
('super_eggshell', 'hy_store',            'org',        'stores',                         20, 'id', 'store master',                          NOW(), NOW()),
('super_eggshell', 'hy_member',           'user',       'users',                          30, 'id', 'user master',                           NOW(), NOW()),
('super_eggshell', 'hy_member',           'user',       'member_profiles',                31, 'id', 'member profile',                        NOW(), NOW()),
('super_eggshell', 'hy_carport_cate',     'room',       'room_types',                     40, 'id', 'room type',                             NOW(), NOW()),
('super_eggshell', 'hy_carport',          'room',       'rooms',                          50, 'id', 'room master',                           NOW(), NOW()),
('super_eggshell', 'hy_card',             'benefit',    'benefit_templates',              60, 'id', 'benefit template',                      NOW(), NOW()),
('super_eggshell', 'hy_member_card',      'benefit',    'member_benefits',                70, 'id', 'member benefit instance',               NOW(), NOW()),
('super_eggshell', 'hy_prebook',          'booking',    'reservations',                   80, 'id', 'reservation master',                    NOW(), NOW()),
('super_eggshell', 'hy_prebook_sub',      'booking',    'reservation_slots',              81, 'id', 'reservation slot',                      NOW(), NOW()),
('super_eggshell', 'hy_order_game',       'order',      'orders',                         90, 'id', 'order master',                          NOW(), NOW()),
('super_eggshell', 'hy_order_game_sub',   'order',      'order_items',                    91, 'id', 'order item',                            NOW(), NOW()),
('super_eggshell', 'hy_order_pay_record', 'payment',    'payment_orders',                100, 'id', 'payment order',                        NOW(), NOW()),
('super_eggshell', 'hy_order_pay_record', 'payment',    'payment_transactions',          101, 'id', 'payment transaction',                  NOW(), NOW()),
('super_eggshell', 'hy_balance',          'wallet',     'wallet_accounts',               110, 'id', 'member wallet account',                NOW(), NOW()),
('super_eggshell', 'hy_member_balance',   'wallet',     'wallet_transactions',           111, 'id', 'member wallet transaction',            NOW(), NOW()),
('super_eggshell', 'hy_com',              'wallet',     'franchisee_wallets',            112, 'id', 'franchisee settlement wallet',         NOW(), NOW()),
('super_eggshell', 'hy_com_balance',      'wallet',     'franchisee_wallet_transactions',113, 'id', 'franchisee settlement transaction',    NOW(), NOW()),
('super_eggshell', 'hy_store_monitor_log','device',     'devices',                       120, 'id', 'device asset snapshot',                NOW(), NOW()),
('super_eggshell', 'hy_store_monitor_log','device',     'device_logs',                   121, 'id', 'device raw log',                       NOW(), NOW())
ON DUPLICATE KEY UPDATE
  `module_code` = VALUES(`module_code`),
  `migration_order` = VALUES(`migration_order`),
  `pk_field` = VALUES(`pk_field`),
  `remark` = VALUES(`remark`),
  `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 2. Franchisees <- hy_com
-- ---------------------------------------------------------------------

INSERT INTO `franchisees`
(
  `legacy_com_id`,
  `name`,
  `status`,
  `parent_franchisee_id`,
  `contact_name`,
  `contact_mobile`,
  `settlement_subject_name`,
  `remarks`,
  `created_at`,
  `updated_at`,
  `deleted_at`
)
SELECT
  c.`id` AS `legacy_com_id`,
  COALESCE(NULLIF(TRIM(c.`com_name`), ''), CONCAT('Franchisee #', c.`id`)) AS `name`,
  CASE
    WHEN COALESCE(c.`status`, 0) = 1 THEN 'active'
    WHEN COALESCE(c.`status`, 0) = 0 THEN 'draft'
    ELSE 'disabled'
  END AS `status`,
  NULL AS `parent_franchisee_id`,
  NULLIF(TRIM(c.`realname`), '') AS `contact_name`,
  NULLIF(TRIM(c.`phone`), '') AS `contact_mobile`,
  COALESCE(NULLIF(TRIM(c.`wx_name`), ''), NULLIF(TRIM(c.`alipay_name`), '')) AS `settlement_subject_name`,
  NULLIF(TRIM(c.`remark`), '') AS `remarks`,
  FROM_UNIXTIME(NULLIF(c.`create_time`, 0)) AS `created_at`,
  COALESCE(FROM_UNIXTIME(NULLIF(c.`update_time`, 0)), NOW()) AS `updated_at`,
  NULL AS `deleted_at`
FROM `super_eggshell`.`hy_com` c
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `status` = VALUES(`status`),
  `contact_name` = VALUES(`contact_name`),
  `contact_mobile` = VALUES(`contact_mobile`),
  `settlement_subject_name` = VALUES(`settlement_subject_name`),
  `remarks` = VALUES(`remarks`),
  `updated_at` = VALUES(`updated_at`),
  `deleted_at` = VALUES(`deleted_at`);

UPDATE `franchisees` f
LEFT JOIN `franchisees` parent_f ON parent_f.`legacy_com_id` = (
  SELECT c2.`agent_id`
  FROM `super_eggshell`.`hy_com` c2
  WHERE c2.`id` = f.`legacy_com_id`
  LIMIT 1
)
SET f.`parent_franchisee_id` = parent_f.`id`
WHERE f.`legacy_com_id` IS NOT NULL;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,
  `source_system`,
  `legacy_table`,
  `legacy_pk`,
  `legacy_code`,
  `target_table`,
  `target_pk`,
  `target_code`,
  `migration_status`,
  `created_at`,
  `updated_at`
)
SELECT
  @migration_batch_id,
  'super_eggshell',
  'hy_com',
  CAST(f.`legacy_com_id` AS CHAR),
  CONCAT('HYCOM-', f.`legacy_com_id`),
  'franchisees',
  CAST(f.`id` AS CHAR),
  CONCAT('franchisee-', f.`legacy_com_id`),
  'mapped',
  NOW(),
  NOW()
FROM `franchisees` f
WHERE f.`legacy_com_id` IS NOT NULL
ON DUPLICATE KEY UPDATE
  `target_pk` = VALUES(`target_pk`),
  `target_code` = VALUES(`target_code`),
  `migration_status` = 'mapped',
  `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 3. Stores <- hy_store
-- ---------------------------------------------------------------------

INSERT INTO `stores`
(
  `legacy_store_id`,
  `franchisee_id`,
  `code`,
  `name`,
  `status`,
  `open_status`,
  `primary_business_type`,
  `store_types`,
  `contact_name`,
  `contact_mobile`,
  `geo_lat`,
  `geo_lng`,
  `published_at`,
  `renewed_at`,
  `expired_at`,
  `meta`,
  `created_at`,
  `updated_at`,
  `deleted_at`
)
SELECT
  s.`id` AS `legacy_store_id`,
  f.`id` AS `franchisee_id`,
  CONCAT('store-', s.`id`) AS `code`,
  COALESCE(NULLIF(TRIM(s.`store_name`), ''), CONCAT('Store #', s.`id`)) AS `name`,
  CASE
    WHEN COALESCE(s.`status`, 0) = 1 THEN 'active'
    WHEN COALESCE(s.`status`, 0) = 0 THEN 'draft'
    ELSE 'disabled'
  END AS `status`,
  CASE
    WHEN COALESCE(s.`status`, 0) = 1 THEN 'open'
    ELSE 'closed'
  END AS `open_status`,
  'general' AS `primary_business_type`,
  JSON_ARRAY(COALESCE(NULLIF(TRIM(s.`type`), ''), 'legacy')) AS `store_types`,
  NULLIF(TRIM(s.`nickname`), '') AS `contact_name`,
  NULLIF(TRIM(s.`phone`), '') AS `contact_mobile`,
  NULLIF(s.`lat`, 0) AS `geo_lat`,
  NULLIF(s.`lng`, 0) AS `geo_lng`,
  NULL AS `published_at`,
  FROM_UNIXTIME(NULLIF(s.`last_renew_time`, 0)) AS `renewed_at`,
  FROM_UNIXTIME(NULLIF(s.`expired_time`, 0)) AS `expired_at`,
  JSON_OBJECT(
    'address', s.`address`,
    'description', s.`description`,
    'hot_tel', s.`hot_tel`,
    'wifi_name', s.`wifi_name`,
    'wifi_password', s.`wifi_password`,
    'province_code', s.`province_code`,
    'city_code', s.`city_code`,
    'town_code', s.`town_code`,
    'douyin_store_id', s.`douyin_store_id`,
    'mt_store_id', s.`mt_store_id`
  ) AS `meta`,
  FROM_UNIXTIME(NULLIF(s.`create_time`, 0)) AS `created_at`,
  COALESCE(FROM_UNIXTIME(NULLIF(s.`update_time`, 0)), NOW()) AS `updated_at`,
  NULL AS `deleted_at`
FROM `super_eggshell`.`hy_store` s
INNER JOIN `franchisees` f ON f.`legacy_com_id` = s.`com_id`
ON DUPLICATE KEY UPDATE
  `franchisee_id` = VALUES(`franchisee_id`),
  `code` = VALUES(`code`),
  `name` = VALUES(`name`),
  `status` = VALUES(`status`),
  `open_status` = VALUES(`open_status`),
  `primary_business_type` = VALUES(`primary_business_type`),
  `store_types` = VALUES(`store_types`),
  `contact_name` = VALUES(`contact_name`),
  `contact_mobile` = VALUES(`contact_mobile`),
  `geo_lat` = VALUES(`geo_lat`),
  `geo_lng` = VALUES(`geo_lng`),
  `renewed_at` = VALUES(`renewed_at`),
  `expired_at` = VALUES(`expired_at`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`),
  `deleted_at` = VALUES(`deleted_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT
  @migration_batch_id,
  'super_eggshell',
  'hy_store',
  CAST(s.`legacy_store_id` AS CHAR),
  CONCAT('HYSTORE-', s.`legacy_store_id`),
  'stores',
  CAST(s.`id` AS CHAR),
  s.`code`,
  'mapped',
  NOW(),
  NOW()
FROM `stores` s
WHERE s.`legacy_store_id` IS NOT NULL
ON DUPLICATE KEY UPDATE
  `target_pk` = VALUES(`target_pk`),
  `target_code` = VALUES(`target_code`),
  `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 4. Users + member_profiles <- hy_member
-- ---------------------------------------------------------------------

INSERT INTO `users`
(
  `legacy_member_id`,
  `name`,
  `email`,
  `mobile`,
  `nickname`,
  `real_name`,
  `avatar_url`,
  `openid`,
  `unionid`,
  `legacy_level_id`,
  `legacy_store_id`,
  `legacy_franchisee_id`,
  `password`,
  `status`,
  `profile_meta`,
  `created_at`,
  `updated_at`
)
SELECT
  m.`id` AS `legacy_member_id`,
  COALESCE(NULLIF(TRIM(m.`realname`), ''), NULLIF(TRIM(m.`nickname`), ''), CONCAT('Member #', m.`id`)) AS `name`,
  CONCAT('legacy-member-', m.`id`, '@local.supereggshell') AS `email`,
  NULLIF(TRIM(m.`mobile`), '') AS `mobile`,
  NULLIF(TRIM(m.`nickname`), '') AS `nickname`,
  NULLIF(TRIM(m.`realname`), '') AS `real_name`,
  NULLIF(TRIM(m.`headimg`), '') AS `avatar_url`,
  NULLIF(TRIM(m.`openid`), '') AS `openid`,
  NULL AS `unionid`,
  NULLIF(m.`level_id`, 0) AS `legacy_level_id`,
  NULLIF(m.`store_id`, 0) AS `legacy_store_id`,
  NULLIF(m.`com_id`, 0) AS `legacy_franchisee_id`,
  '$2y$10$DbL6Q1f1x.znWCN9kpONh.C1hn1G4L/6B8BQrajP3zuw5ez/DYjP6' AS `password`,
  CASE
    WHEN COALESCE(m.`status`, 0) = 1 THEN 'active'
    ELSE 'disabled'
  END AS `status`,
  JSON_OBJECT(
    'balance', COALESCE(m.`balance`, 0),
    'commission', COALESCE(m.`commission`, 0),
    'integral', COALESCE(m.`integral`, 0),
    'role', COALESCE(m.`role`, 0),
    'agent_id', COALESCE(m.`agent_id`, 0),
    'is_operator', COALESCE(m.`is_operator`, 0)
  ) AS `profile_meta`,
  FROM_UNIXTIME(NULLIF(m.`create_time`, 0)) AS `created_at`,
  COALESCE(FROM_UNIXTIME(NULLIF(m.`update_time`, 0)), NOW()) AS `updated_at`
FROM `super_eggshell`.`hy_member` m
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `mobile` = VALUES(`mobile`),
  `nickname` = VALUES(`nickname`),
  `real_name` = VALUES(`real_name`),
  `avatar_url` = VALUES(`avatar_url`),
  `openid` = VALUES(`openid`),
  `legacy_level_id` = VALUES(`legacy_level_id`),
  `legacy_store_id` = VALUES(`legacy_store_id`),
  `legacy_franchisee_id` = VALUES(`legacy_franchisee_id`),
  `status` = VALUES(`status`),
  `profile_meta` = VALUES(`profile_meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `member_profiles`
(
  `user_id`,
  `member_level_id`,
  `paid_amount_total`,
  `order_count_total`,
  `available_points`,
  `time_long_total`,
  `status`,
  `meta`,
  `created_at`,
  `updated_at`
)
SELECT
  u.`id` AS `user_id`,
  ml.`id` AS `member_level_id`,
  COALESCE(m.`total_money`, 0) AS `paid_amount_total`,
  COALESCE(m.`order_num`, 0) AS `order_count_total`,
  COALESCE(m.`integral`, 0) AS `available_points`,
  COALESCE(m.`time_long`, 0) AS `time_long_total`,
  CASE
    WHEN COALESCE(m.`status`, 0) = 1 THEN 'active'
    ELSE 'disabled'
  END AS `status`,
  JSON_OBJECT(
    'legacy_store_id', NULLIF(m.`store_id`, 0),
    'legacy_franchisee_id', NULLIF(m.`com_id`, 0)
  ) AS `meta`,
  COALESCE(u.`created_at`, NOW()),
  COALESCE(u.`updated_at`, NOW())
FROM `super_eggshell`.`hy_member` m
INNER JOIN `users` u ON u.`legacy_member_id` = m.`id`
LEFT JOIN `member_levels` ml ON ml.`legacy_level_id` = m.`level_id`
ON DUPLICATE KEY UPDATE
  `member_level_id` = VALUES(`member_level_id`),
  `paid_amount_total` = VALUES(`paid_amount_total`),
  `order_count_total` = VALUES(`order_count_total`),
  `available_points` = VALUES(`available_points`),
  `time_long_total` = VALUES(`time_long_total`),
  `status` = VALUES(`status`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT
  @migration_batch_id,'super_eggshell','hy_member',
  CAST(u.`legacy_member_id` AS CHAR), CONCAT('HYMEMBER-', u.`legacy_member_id`),
  'users', CAST(u.`id` AS CHAR), CONCAT('user-', u.`legacy_member_id`),
  'mapped', NOW(), NOW()
FROM `users` u
WHERE u.`legacy_member_id` IS NOT NULL
ON DUPLICATE KEY UPDATE
  `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT
  @migration_batch_id,'super_eggshell','hy_member',
  CAST(u.`legacy_member_id` AS CHAR), CONCAT('HYMEMBER-', u.`legacy_member_id`),
  'member_profiles', CAST(mp.`id` AS CHAR), CONCAT('member-profile-', u.`legacy_member_id`),
  'mapped', NOW(), NOW()
FROM `member_profiles` mp
INNER JOIN `users` u ON u.`id` = mp.`user_id`
WHERE u.`legacy_member_id` IS NOT NULL
ON DUPLICATE KEY UPDATE
  `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 5. Room types + rooms
-- ---------------------------------------------------------------------

INSERT INTO `room_types`
(
  `legacy_room_type_id`,
  `store_id`,
  `name`,
  `code`,
  `business_type`,
  `size_type`,
  `description`,
  `sort`,
  `enabled_flag`,
  `display_meta`,
  `created_at`,
  `updated_at`,
  `deleted_at`
)
SELECT
  rtc.`id`,
  s.`id`,
  COALESCE(NULLIF(TRIM(rtc.`name`), ''), CONCAT('Room Type #', rtc.`id`)),
  CONCAT('room-type-', rtc.`id`),
  'entertainment_space',
  'standard',
  NULL,
  0,
  CASE WHEN COALESCE(rtc.`status`, 0) = 1 THEN 1 ELSE 0 END,
  JSON_OBJECT(
    'legacy_type', rtc.`type`,
    'legacy_room_type', rtc.`room_type`,
    'base_price', rtc.`base_price`,
    'over_price', rtc.`over_price`,
    'base_time', rtc.`base_time`,
    'deposit', rtc.`yajin`
  ),
  NOW(),
  NOW(),
  NULL
FROM `super_eggshell`.`hy_carport_cate` rtc
INNER JOIN `stores` s ON s.`legacy_store_id` = rtc.`store_id`
ON DUPLICATE KEY UPDATE
  `store_id` = VALUES(`store_id`),
  `name` = VALUES(`name`),
  `code` = VALUES(`code`),
  `business_type` = VALUES(`business_type`),
  `size_type` = VALUES(`size_type`),
  `description` = VALUES(`description`),
  `enabled_flag` = VALUES(`enabled_flag`),
  `display_meta` = VALUES(`display_meta`),
  `updated_at` = VALUES(`updated_at`),
  `deleted_at` = VALUES(`deleted_at`);

INSERT INTO `rooms`
(
  `legacy_carport_id`,
  `store_id`,
  `room_type_id`,
  `name`,
  `code`,
  `capacity`,
  `status`,
  `sort`,
  `enabled_flag`,
  `display_meta`,
  `decision_meta`,
  `created_at`,
  `updated_at`,
  `deleted_at`
)
SELECT
  cp.`id`,
  s.`id`,
  rt.`id`,
  COALESCE(NULLIF(TRIM(cp.`carport_name`), ''), CONCAT('Room #', cp.`id`)),
  CONCAT('room-', cp.`id`),
  1,
  CASE
    WHEN cp.`delete_time` IS NOT NULL AND cp.`delete_time` > 0 THEN 'disabled'
    WHEN COALESCE(cp.`status`, 0) = 1 THEN 'active'
    ELSE 'draft'
  END,
  0,
  CASE
    WHEN cp.`delete_time` IS NOT NULL AND cp.`delete_time` > 0 THEN 0
    ELSE 1
  END,
  JSON_OBJECT(
    'cover', cp.`cover`,
    'covers', cp.`covers`,
    'detail', cp.`detail`,
    'client', cp.`client`,
    'relay', cp.`relay`,
    'store_device_id', cp.`store_device_id`,
    'scene_id', cp.`scene_id`
  ),
  JSON_OBJECT(
    'legacy_state', cp.`state`,
    'legacy_status', cp.`status`,
    'legacy_orders_id', cp.`orders_id`,
    'base_price', cp.`base_price`,
    'over_price', cp.`over_price`,
    'base_time', cp.`base_time`,
    'deposit', cp.`yajin`
  ),
  FROM_UNIXTIME(NULLIF(cp.`create_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(cp.`update_time`, 0)), NOW()),
  CASE
    WHEN cp.`delete_time` IS NOT NULL AND cp.`delete_time` > 0 THEN FROM_UNIXTIME(cp.`delete_time`)
    ELSE NULL
  END
FROM `super_eggshell`.`hy_carport` cp
INNER JOIN `stores` s ON s.`legacy_store_id` = cp.`store_id`
INNER JOIN `room_types` rt ON rt.`legacy_room_type_id` = cp.`carport_cate_id`
ON DUPLICATE KEY UPDATE
  `store_id` = VALUES(`store_id`),
  `room_type_id` = VALUES(`room_type_id`),
  `name` = VALUES(`name`),
  `code` = VALUES(`code`),
  `capacity` = VALUES(`capacity`),
  `status` = VALUES(`status`),
  `enabled_flag` = VALUES(`enabled_flag`),
  `display_meta` = VALUES(`display_meta`),
  `decision_meta` = VALUES(`decision_meta`),
  `updated_at` = VALUES(`updated_at`),
  `deleted_at` = VALUES(`deleted_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_carport_cate',CAST(rt.`legacy_room_type_id` AS CHAR),CONCAT('HYCARPORTCATE-', rt.`legacy_room_type_id`),
       'room_types',CAST(rt.`id` AS CHAR),rt.`code`,'mapped',NOW(),NOW()
FROM `room_types` rt
WHERE rt.`legacy_room_type_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_carport',CAST(r.`legacy_carport_id` AS CHAR),CONCAT('HYCARPORT-', r.`legacy_carport_id`),
       'rooms',CAST(r.`id` AS CHAR),r.`code`,'mapped',NOW(),NOW()
FROM `rooms` r
WHERE r.`legacy_carport_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 6. Benefit templates + member benefits
-- ---------------------------------------------------------------------

INSERT INTO `benefit_templates`
(
  `template_no`,
  `benefit_type`,
  `name`,
  `status`,
  `stock_total`,
  `stock_used`,
  `claim_limit_per_user`,
  `rule_snapshot`,
  `valid_from`,
  `valid_until`,
  `legacy_card_id`,
  `created_at`,
  `updated_at`
)
SELECT
  CONCAT('benefit-template-', c.`id`),
  CASE
    WHEN COALESCE(c.`type`, 0) = 2 THEN 'coupon'
    ELSE 'member_card'
  END,
  COALESCE(NULLIF(TRIM(c.`card_name`), ''), CONCAT('Benefit #', c.`id`)),
  CASE
    WHEN COALESCE(c.`status`, 0) = 1 THEN 'active'
    ELSE 'disabled'
  END,
  GREATEST(COALESCE(c.`surplus`, 0), 0),
  GREATEST(COALESCE(c.`use_num`, 0) - COALESCE(c.`surplus`, 0), 0),
  GREATEST(COALESCE(c.`get_max`, 0), 0),
  JSON_OBJECT(
    'card_intro', c.`card_intro`,
    'card_notice', c.`card_notice`,
    'card_type', c.`card_type`,
    'type', c.`type`,
    'use_type', c.`use_type`,
    'free_time', c.`free_time`,
    'price', c.`price`,
    'time_long', c.`time_long`,
    'carport_cate_ids', c.`carport_cate_ids`,
    'use_start', c.`use_start`,
    'use_end', c.`use_end`
  ),
  FROM_UNIXTIME(NULLIF(c.`start_time`, 0)),
  FROM_UNIXTIME(NULLIF(c.`end_time`, 0)),
  c.`id`,
  FROM_UNIXTIME(NULLIF(c.`create_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(c.`update_time`, 0)), NOW())
FROM `super_eggshell`.`hy_card` c
ON DUPLICATE KEY UPDATE
  `benefit_type` = VALUES(`benefit_type`),
  `name` = VALUES(`name`),
  `status` = VALUES(`status`),
  `stock_total` = VALUES(`stock_total`),
  `stock_used` = VALUES(`stock_used`),
  `claim_limit_per_user` = VALUES(`claim_limit_per_user`),
  `rule_snapshot` = VALUES(`rule_snapshot`),
  `valid_from` = VALUES(`valid_from`),
  `valid_until` = VALUES(`valid_until`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `member_benefits`
(
  `benefit_no`,
  `template_id`,
  `user_id`,
  `benefit_type`,
  `source_type`,
  `source_id`,
  `source_no`,
  `franchisee_id`,
  `store_id`,
  `name`,
  `status`,
  `total_quantity`,
  `remaining_quantity`,
  `remaining_minutes`,
  `remaining_amount`,
  `valid_from`,
  `valid_until`,
  `source_order_no`,
  `third_channel_type`,
  `third_voucher_code`,
  `third_verify_id`,
  `third_payload`,
  `rule_snapshot`,
  `legacy_card_id`,
  `created_at`,
  `updated_at`
)
SELECT
  CONCAT('member-card-', mc.`id`),
  bt.`id`,
  u.`id`,
  'member_card',
  'legacy_import',
  CAST(mc.`id` AS CHAR),
  NULL,
  COALESCE(f.`id`, 0),
  s.`id`,
  COALESCE(NULLIF(TRIM(mc.`card_name`), ''), CONCAT('Member Card #', mc.`id`)),
  CASE
    WHEN COALESCE(mc.`status`, 0) = 1 THEN 'used'
    WHEN COALESCE(mc.`status`, 0) = 0 THEN 'expired'
    WHEN COALESCE(mc.`end`, 0) > 0 AND mc.`end` < UNIX_TIMESTAMP() THEN 'expired'
    ELSE 'active'
  END,
  GREATEST(COALESCE(mc.`free_time`, COALESCE(mc.`surplus`, 1)), 1),
  GREATEST(COALESCE(mc.`surplus`, 0), 0),
  GREATEST(COALESCE(mc.`free_time`, 0), 0),
  COALESCE(mc.`price`, 0),
  NULL,
  FROM_UNIXTIME(NULLIF(mc.`end`, 0)),
  (SELECT o.`order_no` FROM `orders` o WHERE o.`legacy_source_id` = mc.`order_game_id` LIMIT 1),
  CASE
    WHEN NULLIF(TRIM(mc.`dy_certificate_id`), '') IS NOT NULL OR NULLIF(TRIM(mc.`mt_order_id`), '') IS NOT NULL THEN 'third_party'
    ELSE NULL
  END,
  COALESCE(NULLIF(TRIM(mc.`dy_code`), ''), NULLIF(TRIM(mc.`mt_code`), '')),
  NULLIF(TRIM(mc.`dy_verify_id`), ''),
  JSON_OBJECT(
    'dy_certificate_id', mc.`dy_certificate_id`,
    'dy_encrypted_code', mc.`dy_encrypted_code`,
    'mt_deal_id', mc.`mt_deal_id`,
    'mt_order_id', mc.`mt_order_id`,
    'mt_code', mc.`mt_code`,
    'hx_success_res', mc.`hx_success_res`
  ),
  JSON_OBJECT(
    'use_type', mc.`use_type`,
    'pay_type', mc.`pay_type`,
    'carport_cate_ids', mc.`carport_cate_ids`,
    'use_start', mc.`use_start`,
    'use_end', mc.`use_end`
  ),
  mc.`id`,
  NOW(),
  COALESCE(FROM_UNIXTIME(NULLIF(mc.`update_time`, 0)), NOW())
FROM `super_eggshell`.`hy_member_card` mc
INNER JOIN `users` u ON u.`legacy_member_id` = mc.`member_id`
LEFT JOIN `franchisees` f ON f.`legacy_com_id` = mc.`com_id`
LEFT JOIN `stores` s ON s.`legacy_store_id` = mc.`store_id`
LEFT JOIN `benefit_templates` bt ON bt.`legacy_card_id` = mc.`card_id`
ON DUPLICATE KEY UPDATE
  `template_id` = VALUES(`template_id`),
  `user_id` = VALUES(`user_id`),
  `franchisee_id` = VALUES(`franchisee_id`),
  `store_id` = VALUES(`store_id`),
  `name` = VALUES(`name`),
  `status` = VALUES(`status`),
  `total_quantity` = VALUES(`total_quantity`),
  `remaining_quantity` = VALUES(`remaining_quantity`),
  `remaining_minutes` = VALUES(`remaining_minutes`),
  `remaining_amount` = VALUES(`remaining_amount`),
  `valid_until` = VALUES(`valid_until`),
  `source_order_no` = VALUES(`source_order_no`),
  `third_channel_type` = VALUES(`third_channel_type`),
  `third_voucher_code` = VALUES(`third_voucher_code`),
  `third_verify_id` = VALUES(`third_verify_id`),
  `third_payload` = VALUES(`third_payload`),
  `rule_snapshot` = VALUES(`rule_snapshot`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_card',CAST(bt.`legacy_card_id` AS CHAR),CONCAT('HYCARD-', bt.`legacy_card_id`),
       'benefit_templates',CAST(bt.`id` AS CHAR),bt.`template_no`,'mapped',NOW(),NOW()
FROM `benefit_templates` bt
WHERE bt.`legacy_card_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_member_card',CAST(mb.`legacy_card_id` AS CHAR),CONCAT('HYMEMBERCARD-', mb.`legacy_card_id`),
       'member_benefits',CAST(mb.`id` AS CHAR),mb.`benefit_no`,'mapped',NOW(),NOW()
FROM `member_benefits` mb
WHERE mb.`legacy_card_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 7. Reservations + reservation slots
-- ---------------------------------------------------------------------

INSERT INTO `reservations`
(
  `legacy_source_id`,`legacy_reservation_id`,`legacy_source_table`,`reservation_no`,
  `member_id`,`store_id`,`room_id`,`origin_room_id`,`status`,`order_type`,`pay_type`,
  `start_at`,`end_at`,`original_end_at`,`paid_at`,`converted_at`,
  `price_snapshot`,`active_price_rule_snapshot`,`payment_snapshot`,`meta`,
  `created_at`,`updated_at`
)
SELECT
  p.`id`, p.`id`, 'hy_prebook',
  COALESCE(NULLIF(TRIM(p.`out_trade_no`), ''), CONCAT('reservation-', p.`id`)),
  u.`id`,
  s.`id`,
  r.`id`,
  r0.`id`,
  CASE
    WHEN COALESCE(p.`status`, 0) = 0 THEN 'pending_payment'
    WHEN COALESCE(p.`status`, 0) = 1 THEN 'pending_use'
    WHEN COALESCE(p.`status`, 0) = 2 THEN 'using'
    WHEN COALESCE(p.`status`, 0) = 3 THEN 'completed'
    ELSE 'cancelled'
  END,
  CAST(COALESCE(p.`order_type`, 1) AS CHAR),
  CAST(COALESCE(p.`pay_type`, 0) AS CHAR),
  FROM_UNIXTIME(NULLIF(p.`start_time`, 0)),
  FROM_UNIXTIME(NULLIF(p.`end_time`, 0)),
  FROM_UNIXTIME(NULLIF(p.`orig_end_time`, 0)),
  FROM_UNIXTIME(NULLIF(p.`pay_time`, 0)),
  FROM_UNIXTIME(NULLIF(p.`transfer_time`, 0)),
  JSON_OBJECT('plan_price', p.`plan_price`, 'plan_time', p.`plan_time`, 'price_content', p.`price_content`, 'in_wash_price', p.`in_wash_price`),
  NULL,
  JSON_OBJECT('online_amount', p.`online_amount`, 'balance_amount', p.`balance_amount`, 'transaction_id', p.`transaction_id`),
  JSON_OBJECT('member_card_id', p.`member_card_id`, 'card_id', p.`card_id`, 'card_name', p.`card_name`, 'order_id', p.`order_id`, 'has_renew', p.`has_renew`),
  NOW(),
  COALESCE(FROM_UNIXTIME(NULLIF(p.`update_time`, 0)), NOW())
FROM `super_eggshell`.`hy_prebook` p
LEFT JOIN `users` u ON u.`legacy_member_id` = p.`member_id`
LEFT JOIN `stores` s ON s.`legacy_store_id` = p.`store_id`
LEFT JOIN `rooms` r ON r.`legacy_carport_id` = p.`carport_id`
LEFT JOIN `rooms` r0 ON r0.`legacy_carport_id` = p.`origin_carport_id`
ON DUPLICATE KEY UPDATE
  `member_id` = VALUES(`member_id`),
  `store_id` = VALUES(`store_id`),
  `room_id` = VALUES(`room_id`),
  `origin_room_id` = VALUES(`origin_room_id`),
  `status` = VALUES(`status`),
  `order_type` = VALUES(`order_type`),
  `pay_type` = VALUES(`pay_type`),
  `start_at` = VALUES(`start_at`),
  `end_at` = VALUES(`end_at`),
  `original_end_at` = VALUES(`original_end_at`),
  `paid_at` = VALUES(`paid_at`),
  `converted_at` = VALUES(`converted_at`),
  `price_snapshot` = VALUES(`price_snapshot`),
  `payment_snapshot` = VALUES(`payment_snapshot`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `reservation_slots`
(
  `legacy_source_id`,`legacy_parent_id`,`reservation_id`,`reservation_no`,`room_id`,
  `package_plan_id`,`status`,`start_at`,`end_at`,`duration_seconds`,
  `amount_snapshot`,`meta`,`created_at`,`updated_at`
)
SELECT
  ps.`id`,
  ps.`prebook_id`,
  rsv.`id`,
  rsv.`reservation_no`,
  rr.`id`,
  NULL,
  rsv.`status`,
  FROM_UNIXTIME(NULLIF(ps.`start_time`, 0)),
  FROM_UNIXTIME(NULLIF(ps.`end_time`, 0)),
  GREATEST(COALESCE(ps.`plan_time`, 0), 0) * 60,
  JSON_OBJECT('plan_price', ps.`plan_price`, 'plan_time', ps.`plan_time`),
  JSON_OBJECT('price_content', ps.`price_content`, 'in_wash_price', ps.`in_wash_price`),
  NOW(),
  COALESCE(FROM_UNIXTIME(NULLIF(ps.`update_time`, 0)), NOW())
FROM `super_eggshell`.`hy_prebook_sub` ps
INNER JOIN `reservations` rsv ON rsv.`legacy_source_id` = ps.`prebook_id`
LEFT JOIN `rooms` rr ON rr.`legacy_carport_id` = ps.`carport_id`
ON DUPLICATE KEY UPDATE
  `reservation_id` = VALUES(`reservation_id`),
  `reservation_no` = VALUES(`reservation_no`),
  `room_id` = VALUES(`room_id`),
  `status` = VALUES(`status`),
  `start_at` = VALUES(`start_at`),
  `end_at` = VALUES(`end_at`),
  `duration_seconds` = VALUES(`duration_seconds`),
  `amount_snapshot` = VALUES(`amount_snapshot`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_prebook',CAST(r.`legacy_source_id` AS CHAR),CONCAT('HYPREBOOK-', r.`legacy_source_id`),
       'reservations',CAST(r.`id` AS CHAR),r.`reservation_no`,'mapped',NOW(),NOW()
FROM `reservations` r
WHERE r.`legacy_source_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_prebook_sub',CAST(rs.`legacy_source_id` AS CHAR),CONCAT('HYPREBOOKSUB-', rs.`legacy_source_id`),
       'reservation_slots',CAST(rs.`id` AS CHAR),COALESCE(rs.`reservation_no`, CONCAT('reservation-slot-', rs.`legacy_source_id`)),'mapped',NOW(),NOW()
FROM `reservation_slots` rs
WHERE rs.`legacy_source_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 8. Orders + order items
-- ---------------------------------------------------------------------

INSERT INTO `orders`
(
  `order_no`,`order_type`,`status`,`member_id`,`merchant_id`,`store_id`,`room_id`,
  `booking_lock_no`,`reservation_no`,`source_no`,`source_channel`,`idempotency_key`,
  `original_amount`,`final_amount`,`ordered_at`,`paid_at`,`completed_at`,
  `legacy_source_table`,`legacy_source_id`,`meta`,`created_at`,`updated_at`
)
SELECT
  COALESCE(NULLIF(TRIM(o.`out_trade_no`), ''), CONCAT('legacy-order-', o.`id`)),
  CAST(COALESCE(o.`order_type`, 1) AS CHAR),
  CASE
    WHEN COALESCE(o.`status`, 0) = 0 THEN 'pending_payment'
    WHEN COALESCE(o.`status`, 0) = 1 THEN 'pending_use'
    WHEN COALESCE(o.`status`, 0) = 2 THEN 'using'
    WHEN COALESCE(o.`status`, 0) = 3 THEN 'completed'
    ELSE 'cancelled'
  END,
  u.`id`,
  NULL,
  s.`id`,
  r.`id`,
  NULL,
  rsv.`reservation_no`,
  COALESCE(NULLIF(TRIM(o.`out_trade_no`), ''), CONCAT('legacy-order-', o.`id`)),
  'legacy',
  CONCAT('legacy-order-', o.`id`),
  COALESCE(o.`order_money`, o.`total_money`, o.`pay_money`, 0),
  COALESCE(
    NULLIF(o.`pay_money`, 0),
    COALESCE(o.`actual_online_money`, 0) + COALESCE(o.`actual_balance_money`, 0),
    COALESCE(o.`balance`, 0) + COALESCE(o.`actual_online_money`, 0),
    COALESCE(o.`order_money`, 0)
  ),
  FROM_UNIXTIME(NULLIF(o.`create_time`, 0)),
  FROM_UNIXTIME(NULLIF(o.`pay_time`, 0)),
  FROM_UNIXTIME(NULLIF(o.`finish_time`, 0)),
  'hy_order_game',
  o.`id`,
  JSON_OBJECT(
    'legacy_order_id', o.`id`,
    'prebook_id', o.`prebook_id`,
    'transaction_id', o.`transaction_id`,
    'plan_price', o.`plan_price`,
    'plan_time', o.`plan_time`,
    'price_content', o.`price_content`,
    'in_wash_price', o.`in_wash_price`
  ),
  NOW(),
  COALESCE(FROM_UNIXTIME(NULLIF(o.`pay_time`, 0)), FROM_UNIXTIME(NULLIF(o.`create_time`, 0)), NOW())
FROM `super_eggshell`.`hy_order_game` o
LEFT JOIN `users` u ON u.`legacy_member_id` = o.`member_id`
LEFT JOIN `stores` s ON s.`legacy_store_id` = o.`store_id`
LEFT JOIN `rooms` r ON r.`legacy_carport_id` = o.`carport_id`
LEFT JOIN `reservations` rsv ON rsv.`legacy_source_id` = o.`prebook_id`
ON DUPLICATE KEY UPDATE
  `order_type` = VALUES(`order_type`),
  `status` = VALUES(`status`),
  `member_id` = VALUES(`member_id`),
  `store_id` = VALUES(`store_id`),
  `room_id` = VALUES(`room_id`),
  `reservation_no` = VALUES(`reservation_no`),
  `source_no` = VALUES(`source_no`),
  `original_amount` = VALUES(`original_amount`),
  `final_amount` = VALUES(`final_amount`),
  `ordered_at` = VALUES(`ordered_at`),
  `paid_at` = VALUES(`paid_at`),
  `completed_at` = VALUES(`completed_at`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `order_items`
(
  `id`,`order_no`,`item_type`,`resource_id`,`resource_name`,`room_id`,`start_at`,`end_at`,
  `quantity`,`unit_price`,`line_amount`,`source_channel`,`price_snapshot`,`meta`,`created_at`,`updated_at`
)
SELECT
  sg.`id`,
  COALESCE(NULLIF(TRIM(o.`out_trade_no`), ''), CONCAT('legacy-order-', o.`id`)),
  CASE
    WHEN COALESCE(sg.`is_renew`, 0) = 1 OR COALESCE(sg.`order_type`, 0) = 3 THEN 'renewal'
    ELSE 'booking'
  END,
  sg.`id`,
  COALESCE(r.`name`, CONCAT('Legacy Room #', COALESCE(sg.`carport_id`, 0))),
  r.`id`,
  FROM_UNIXTIME(NULLIF(sg.`pay_time`, 0)),
  CASE
    WHEN COALESCE(sg.`finish_time`, 0) > 0 THEN FROM_UNIXTIME(sg.`finish_time`)
    WHEN COALESCE(sg.`pay_time`, 0) > 0 AND COALESCE(sg.`plan_time`, 0) > 0 THEN DATE_ADD(FROM_UNIXTIME(sg.`pay_time`), INTERVAL sg.`plan_time` MINUTE)
    ELSE NULL
  END,
  1,
  COALESCE(sg.`order_money`, COALESCE(sg.`pay_money`, 0)),
  COALESCE(sg.`pay_money`, COALESCE(sg.`order_money`, 0)),
  'legacy',
  JSON_OBJECT(
    'order_money', sg.`order_money`,
    'total_money', sg.`total_money`,
    'pay_money', sg.`pay_money`,
    'actual_online_money', sg.`actual_online_money`
  ),
  JSON_OBJECT(
    'legacy_order_sub_id', sg.`id`,
    'legacy_order_id', sg.`order_id`,
    'plan_time', sg.`plan_time`,
    'price_content', sg.`price_content`,
    'in_wash_price', sg.`in_wash_price`
  ),
  NOW(),
  COALESCE(FROM_UNIXTIME(NULLIF(sg.`create_time`, 0)), NOW())
FROM `super_eggshell`.`hy_order_game_sub` sg
INNER JOIN `super_eggshell`.`hy_order_game` o ON o.`id` = sg.`order_id`
LEFT JOIN `rooms` r ON r.`legacy_carport_id` = sg.`carport_id`
ON DUPLICATE KEY UPDATE
  `resource_name` = VALUES(`resource_name`),
  `room_id` = VALUES(`room_id`),
  `start_at` = VALUES(`start_at`),
  `end_at` = VALUES(`end_at`),
  `unit_price` = VALUES(`unit_price`),
  `line_amount` = VALUES(`line_amount`),
  `price_snapshot` = VALUES(`price_snapshot`),
  `meta` = VALUES(`meta`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_order_game',CAST(o.`legacy_source_id` AS CHAR),CONCAT('HYORDERGAME-', o.`legacy_source_id`),
       'orders',CAST(o.`id` AS CHAR),o.`order_no`,'mapped',NOW(),NOW()
FROM `orders` o
WHERE o.`legacy_source_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_order_game_sub',CAST(oi.`resource_id` AS CHAR),CONCAT('HYORDERGAMESUB-', oi.`resource_id`),
       'order_items',CAST(oi.`id` AS CHAR),CONCAT(oi.`order_no`, '#', oi.`resource_id`),'mapped',NOW(),NOW()
FROM `order_items` oi
WHERE oi.`resource_id` IS NOT NULL AND oi.`source_channel` = 'legacy'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 9. Payment orders + payment transactions
-- ---------------------------------------------------------------------

INSERT INTO `payment_orders`
(
  `payment_order_no`,`business_type`,`business_no`,`order_no`,`reservation_no`,`channel_code`,
  `status`,`requested_amount`,`paid_amount`,`currency`,`created_at`,`paid_at`,`updated_at`,`meta`
)
SELECT
  COALESCE(NULLIF(TRIM(pr.`out_trade_no`), ''), CONCAT('legacy-payment-order-', pr.`id`)),
  'room_order',
  CAST(pr.`order_id` AS CHAR),
  o.`order_no`,
  rsv.`reservation_no`,
  CASE
    WHEN COALESCE(pr.`pay_channel`, 0) = 1 THEN 'wechat'
    WHEN COALESCE(pr.`pay_channel`, 0) = 2 THEN 'alipay'
    WHEN COALESCE(pr.`pay_channel`, 0) = 3 THEN 'balance'
    ELSE 'legacy'
  END,
  CASE
    WHEN COALESCE(pr.`status`, 0) = 1 THEN 'paid'
    ELSE 'created'
  END,
  COALESCE(pr.`pay_amount`, 0),
  COALESCE(pr.`pay_amount`, 0),
  'CNY',
  FROM_UNIXTIME(NULLIF(pr.`create_time`, 0)),
  FROM_UNIXTIME(NULLIF(pr.`pay_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(pr.`pay_time`, 0)), NOW()),
  JSON_OBJECT(
    'sub_order_id', pr.`sub_order_id`,
    'ref_type', pr.`ref_type`,
    'coupon_amount', pr.`coupon_amount`,
    'channel_trade_no', pr.`channel_trade_no`
  )
FROM `super_eggshell`.`hy_order_pay_record` pr
LEFT JOIN `orders` o ON o.`legacy_source_id` = pr.`order_id`
LEFT JOIN `reservations` rsv ON rsv.`legacy_source_id` = pr.`order_id`
ON DUPLICATE KEY UPDATE
  `business_no` = VALUES(`business_no`),
  `order_no` = VALUES(`order_no`),
  `reservation_no` = VALUES(`reservation_no`),
  `channel_code` = VALUES(`channel_code`),
  `status` = VALUES(`status`),
  `requested_amount` = VALUES(`requested_amount`),
  `paid_amount` = VALUES(`paid_amount`),
  `paid_at` = VALUES(`paid_at`),
  `updated_at` = VALUES(`updated_at`),
  `meta` = VALUES(`meta`);

INSERT INTO `payment_transactions`
(
  `payment_transaction_no`,`payment_order_no`,`business_type`,`business_no`,`order_no`,`renewal_no`,
  `transaction_no`,`out_trade_no`,`channel_code`,`channel_trade_no`,`status`,`currency`,
  `requested_amount`,`confirmed_amount`,`summary_amount`,`pay_scene`,`payer_id`,
  `idempotency_key`,`raw_request`,`raw_response`,`paid_at`,`reconciled_at`,`created_at`,`updated_at`
)
SELECT
  CONCAT('pay-txn-', pr.`id`),
  COALESCE(NULLIF(TRIM(pr.`out_trade_no`), ''), CONCAT('legacy-payment-order-', pr.`id`)),
  'room_order',
  CAST(pr.`order_id` AS CHAR),
  o.`order_no`,
  NULL,
  NULLIF(TRIM(pr.`channel_trade_no`), ''),
  NULLIF(TRIM(pr.`out_trade_no`), ''),
  CASE
    WHEN COALESCE(pr.`pay_channel`, 0) = 1 THEN 'wechat'
    WHEN COALESCE(pr.`pay_channel`, 0) = 2 THEN 'alipay'
    WHEN COALESCE(pr.`pay_channel`, 0) = 3 THEN 'balance'
    ELSE 'legacy'
  END,
  NULLIF(TRIM(pr.`channel_trade_no`), ''),
  CASE
    WHEN COALESCE(pr.`status`, 0) = 1 THEN 'SUCCESS'
    ELSE 'PENDING'
  END,
  'CNY',
  COALESCE(pr.`pay_amount`, 0),
  COALESCE(pr.`pay_amount`, 0),
  COALESCE(pr.`pay_amount`, 0),
  'legacy_sql',
  CAST(pr.`member_id` AS CHAR),
  CONCAT('legacy-payment-transaction-', pr.`id`),
  JSON_OBJECT('legacy_id', pr.`id`, 'source_table', 'hy_order_pay_record'),
  JSON_OBJECT('coupon_amount', pr.`coupon_amount`, 'refund_amount', pr.`refund_amount`),
  FROM_UNIXTIME(NULLIF(pr.`pay_time`, 0)),
  NULL,
  FROM_UNIXTIME(NULLIF(pr.`create_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(pr.`pay_time`, 0)), NOW())
FROM `super_eggshell`.`hy_order_pay_record` pr
LEFT JOIN `orders` o ON o.`legacy_source_id` = pr.`order_id`
ON DUPLICATE KEY UPDATE
  `payment_order_no` = VALUES(`payment_order_no`),
  `business_no` = VALUES(`business_no`),
  `order_no` = VALUES(`order_no`),
  `transaction_no` = VALUES(`transaction_no`),
  `out_trade_no` = VALUES(`out_trade_no`),
  `channel_code` = VALUES(`channel_code`),
  `channel_trade_no` = VALUES(`channel_trade_no`),
  `status` = VALUES(`status`),
  `requested_amount` = VALUES(`requested_amount`),
  `confirmed_amount` = VALUES(`confirmed_amount`),
  `summary_amount` = VALUES(`summary_amount`),
  `pay_scene` = VALUES(`pay_scene`),
  `payer_id` = VALUES(`payer_id`),
  `raw_request` = VALUES(`raw_request`),
  `raw_response` = VALUES(`raw_response`),
  `paid_at` = VALUES(`paid_at`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_order_pay_record',CAST(po.`meta`->>'$.legacy_id' AS CHAR),CONCAT('HYPAY-', po.`meta`->>'$.legacy_id'),
       'payment_orders',CAST(po.`id` AS CHAR),po.`payment_order_no`,'mapped',NOW(),NOW()
FROM `payment_orders` po
WHERE po.`meta`->>'$.legacy_id' IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_order_pay_record',REPLACE(pt.`payment_transaction_no`, 'pay-txn-', ''),CONCAT('HYPAY-', REPLACE(pt.`payment_transaction_no`, 'pay-txn-', '')),
       'payment_transactions',CAST(pt.`id` AS CHAR),pt.`payment_transaction_no`,'mapped',NOW(),NOW()
FROM `payment_transactions` pt
WHERE pt.`payment_transaction_no` LIKE 'pay-txn-%'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 10. Wallets
-- ---------------------------------------------------------------------

INSERT INTO `wallet_accounts`
(
  `user_id`,`franchisee_id`,`principal_balance`,`gift_balance`,`total_balance`,
  `frozen_principal_balance`,`frozen_gift_balance`,`total_recharged_amount`,`total_gift_amount`,
  `total_consumed_amount`,`total_refunded_amount`,`recharge_count`,`status`,
  `legacy_balance_id`,`created_at`,`updated_at`,`deleted_at`
)
SELECT
  u.`id`,
  COALESCE(f.`id`, 0),
  COALESCE(hb.`balance`, 0),
  COALESCE(hb.`gift_balance`, 0),
  COALESCE(hb.`balance`, 0) + COALESCE(hb.`gift_balance`, 0),
  0, 0,
  COALESCE(hb.`total_money`, 0),
  COALESCE(hb.`gift_balance`, 0),
  COALESCE(hb.`hx_money`, 0),
  0,
  COALESCE(hb.`num`, 0),
  'active',
  hb.`id`,
  FROM_UNIXTIME(NULLIF(hb.`create_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(hb.`update_time`, 0)), NOW()),
  NULL
FROM `super_eggshell`.`hy_balance` hb
INNER JOIN `users` u ON u.`legacy_member_id` = hb.`member_id`
LEFT JOIN `franchisees` f ON f.`legacy_com_id` = hb.`com_id`
ON DUPLICATE KEY UPDATE
  `user_id` = VALUES(`user_id`),
  `franchisee_id` = VALUES(`franchisee_id`),
  `principal_balance` = VALUES(`principal_balance`),
  `gift_balance` = VALUES(`gift_balance`),
  `total_balance` = VALUES(`total_balance`),
  `total_recharged_amount` = VALUES(`total_recharged_amount`),
  `total_gift_amount` = VALUES(`total_gift_amount`),
  `total_consumed_amount` = VALUES(`total_consumed_amount`),
  `recharge_count` = VALUES(`recharge_count`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `wallet_transactions`
(
  `transaction_no`,`wallet_account_id`,`user_id`,`franchisee_id`,`store_id`,`direction`,
  `transaction_type`,`principal_amount`,`gift_amount`,`total_amount`,
  `before_principal_balance`,`before_gift_balance`,`before_total_balance`,
  `after_principal_balance`,`after_gift_balance`,`after_total_balance`,
  `order_no`,`renewal_no`,`payment_transaction_no`,`refund_transaction_no`,`summary_amount`,
  `source_module`,`source_type`,`source_id`,`idempotency_key`,`related_transaction_id`,
  `operator_type`,`operator_id`,`remark`,`occurred_at`,`created_at`
)
SELECT
  CONCAT('legacy-wallet-txn-', mb.`id`),
  wa.`id`,
  u.`id`,
  COALESCE(f.`id`, 0),
  s.`id`,
  CASE WHEN COALESCE(mb.`number`, 0) >= 0 THEN 'credit' ELSE 'debit' END,
  CASE WHEN COALESCE(mb.`cate`, 1) = 1 THEN 'recharge' ELSE 'consume' END,
  COALESCE(mb.`number`, 0),
  0,
  ABS(COALESCE(mb.`number`, 0)),
  COALESCE(mb.`old`, 0),
  0,
  COALESCE(mb.`old`, 0),
  COALESCE(mb.`surplus`, 0),
  0,
  COALESCE(mb.`surplus`, 0),
  o.`order_no`,
  NULL,
  NULL,
  NULL,
  ABS(COALESCE(mb.`number`, 0)),
  'wallet',
  'hy_member_balance',
  CAST(mb.`id` AS CHAR),
  CONCAT('legacy-wallet-txn-', mb.`id`),
  NULL,
  'system',
  NULL,
  COALESCE(NULLIF(TRIM(mb.`remark`), ''), 'legacy wallet transaction'),
  COALESCE(FROM_UNIXTIME(NULLIF(mb.`create_time`, 0)), NOW()),
  COALESCE(FROM_UNIXTIME(NULLIF(mb.`create_time`, 0)), NOW())
FROM `super_eggshell`.`hy_member_balance` mb
INNER JOIN `users` u ON u.`legacy_member_id` = mb.`member_id`
INNER JOIN `wallet_accounts` wa ON wa.`legacy_balance_id` = (
  SELECT hb.`id`
  FROM `super_eggshell`.`hy_balance` hb
  WHERE hb.`member_id` = mb.`member_id`
  ORDER BY hb.`id` DESC
  LIMIT 1
)
LEFT JOIN `franchisees` f ON f.`legacy_com_id` = mb.`com_id`
LEFT JOIN `stores` s ON s.`legacy_store_id` = mb.`store_id`
LEFT JOIN `orders` o ON o.`legacy_source_id` = mb.`orders_id`
ON DUPLICATE KEY UPDATE
  `wallet_account_id` = VALUES(`wallet_account_id`),
  `user_id` = VALUES(`user_id`),
  `franchisee_id` = VALUES(`franchisee_id`),
  `store_id` = VALUES(`store_id`),
  `direction` = VALUES(`direction`),
  `transaction_type` = VALUES(`transaction_type`),
  `principal_amount` = VALUES(`principal_amount`),
  `total_amount` = VALUES(`total_amount`),
  `before_principal_balance` = VALUES(`before_principal_balance`),
  `after_principal_balance` = VALUES(`after_principal_balance`),
  `order_no` = VALUES(`order_no`),
  `remark` = VALUES(`remark`),
  `occurred_at` = VALUES(`occurred_at`);

INSERT INTO `franchisee_wallets`
(
  `franchisee_id`,`wallet_type`,`opening_balance`,`available_balance`,`frozen_balance`,
  `total_posted_amount`,`total_withdrawn_amount`,`status`,`legacy_com_id`,`created_at`,`updated_at`
)
SELECT
  f.`id`,
  'settlement',
  COALESCE(c.`balance`, 0),
  COALESCE(c.`balance`, 0),
  0,
  0,
  0,
  'active',
  c.`id`,
  FROM_UNIXTIME(NULLIF(c.`create_time`, 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(c.`update_time`, 0)), NOW())
FROM `super_eggshell`.`hy_com` c
INNER JOIN `franchisees` f ON f.`legacy_com_id` = c.`id`
ON DUPLICATE KEY UPDATE
  `franchisee_id` = VALUES(`franchisee_id`),
  `opening_balance` = VALUES(`opening_balance`),
  `available_balance` = VALUES(`available_balance`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `franchisee_wallet_transactions`
(
  `transaction_no`,`wallet_id`,`franchisee_id`,`wallet_type`,`transaction_type`,`amount`,
  `before_available_balance`,`after_available_balance`,`before_frozen_balance`,`after_frozen_balance`,
  `source_module`,`source_type`,`source_id`,`idempotency_key`,`related_transaction_id`,
  `remark`,`occurred_at`,`created_at`,`updated_at`
)
SELECT
  CONCAT('legacy-fr-wallet-txn-', cb.`id`),
  fw.`id`,
  fw.`franchisee_id`,
  'settlement',
  CASE WHEN COALESCE(cb.`cate`, 1) = 1 THEN 'income' ELSE 'expense' END,
  COALESCE(cb.`number`, 0),
  COALESCE(cb.`old`, 0),
  COALESCE(cb.`surplus`, 0),
  0,
  0,
  'settlement',
  'hy_com_balance',
  CAST(cb.`id` AS CHAR),
  CONCAT('legacy-fr-wallet-txn-', cb.`id`),
  NULL,
  COALESCE(NULLIF(TRIM(cb.`remark`), ''), 'legacy franchisee wallet transaction'),
  COALESCE(FROM_UNIXTIME(NULLIF(cb.`create_time`, 0)), NOW()),
  COALESCE(FROM_UNIXTIME(NULLIF(cb.`create_time`, 0)), NOW()),
  NOW()
FROM `super_eggshell`.`hy_com_balance` cb
INNER JOIN `franchisee_wallets` fw ON fw.`legacy_com_id` = cb.`com_id`
ON DUPLICATE KEY UPDATE
  `wallet_id` = VALUES(`wallet_id`),
  `franchisee_id` = VALUES(`franchisee_id`),
  `transaction_type` = VALUES(`transaction_type`),
  `amount` = VALUES(`amount`),
  `before_available_balance` = VALUES(`before_available_balance`),
  `after_available_balance` = VALUES(`after_available_balance`),
  `remark` = VALUES(`remark`),
  `occurred_at` = VALUES(`occurred_at`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_balance',CAST(wa.`legacy_balance_id` AS CHAR),CONCAT('HYBALANCE-', wa.`legacy_balance_id`),
       'wallet_accounts',CAST(wa.`id` AS CHAR),CONCAT('wallet-account-', wa.`legacy_balance_id`),'mapped',NOW(),NOW()
FROM `wallet_accounts` wa
WHERE wa.`legacy_balance_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_member_balance',REPLACE(wt.`transaction_no`, 'legacy-wallet-txn-', ''),CONCAT('HYMEMBERBALANCE-', REPLACE(wt.`transaction_no`, 'legacy-wallet-txn-', '')),
       'wallet_transactions',CAST(wt.`id` AS CHAR),wt.`transaction_no`,'mapped',NOW(),NOW()
FROM `wallet_transactions` wt
WHERE wt.`transaction_no` LIKE 'legacy-wallet-txn-%'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_com',CAST(fw.`legacy_com_id` AS CHAR),CONCAT('HYCOM-', fw.`legacy_com_id`),
       'franchisee_wallets',CAST(fw.`id` AS CHAR),CONCAT('franchisee-wallet-', fw.`legacy_com_id`),'mapped',NOW(),NOW()
FROM `franchisee_wallets` fw
WHERE fw.`legacy_com_id` IS NOT NULL
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_com_balance',REPLACE(fwt.`transaction_no`, 'legacy-fr-wallet-txn-', ''),CONCAT('HYCOMBALANCE-', REPLACE(fwt.`transaction_no`, 'legacy-fr-wallet-txn-', '')),
       'franchisee_wallet_transactions',CAST(fwt.`id` AS CHAR),fwt.`transaction_no`,'mapped',NOW(),NOW()
FROM `franchisee_wallet_transactions` fwt
WHERE fwt.`transaction_no` LIKE 'legacy-fr-wallet-txn-%'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 11. Devices + device logs
-- ---------------------------------------------------------------------

INSERT INTO `devices`
(
  `device_no`,`store_id`,`device_protocol_id`,`name`,`device_kind`,`device_type`,`device_type_code`,
  `status`,`online_status`,`gateway_type_code`,`protocol_profile_code`,
  `gateway_id`,`gateway_device_id`,`serial_no`,`external_device_id`,`metadata`,
  `created_at`,`updated_at`
)
SELECT
  COALESCE(NULLIF(TRIM(l.`device_sn`), ''), CONCAT('legacy-device-', l.`id`)) AS `device_no`,
  s.`id` AS `store_id`,
  NULL,
  CONCAT('Legacy Device ', ANY_VALUE(COALESCE(NULLIF(TRIM(l.`device_sn`), ''), CAST(l.`id` AS CHAR)))),
  'controller',
  ANY_VALUE(COALESCE(NULLIF(TRIM(l.`type`), ''), 'unknown')),
  ANY_VALUE(COALESCE(NULLIF(TRIM(l.`type`), ''), 'unknown')),
  'active',
  CASE WHEN MAX(COALESCE(l.`is_publish`, 0)) = 1 THEN 'online' ELSE 'unknown' END,
  'mqtt',
  'legacy_monitor_log',
  NULL,
  NULL,
  ANY_VALUE(NULLIF(TRIM(l.`device_sn`), '')),
  ANY_VALUE(NULLIF(TRIM(CAST(l.`store_device_id` AS CHAR)), '')),
  JSON_OBJECT(
    'legacy_store_monitor_id', ANY_VALUE(l.`store_monitor_id`),
    'legacy_device_id', ANY_VALUE(l.`device_id`),
    'lock_no', ANY_VALUE(l.`lock_no`),
    'lock_sn', ANY_VALUE(l.`lock_sn`),
    'topic', ANY_VALUE(l.`topic`)
  ),
  FROM_UNIXTIME(NULLIF(MIN(l.`create_time`), 0)),
  COALESCE(FROM_UNIXTIME(NULLIF(MAX(l.`create_time`), 0)), NOW())
FROM `super_eggshell`.`hy_store_monitor_log` l
LEFT JOIN `stores` s ON s.`legacy_store_id` = l.`store_id`
GROUP BY COALESCE(NULLIF(TRIM(l.`device_sn`), ''), CONCAT('legacy-device-', l.`id`)), s.`id`
ON DUPLICATE KEY UPDATE
  `store_id` = VALUES(`store_id`),
  `name` = VALUES(`name`),
  `device_kind` = VALUES(`device_kind`),
  `device_type` = VALUES(`device_type`),
  `device_type_code` = VALUES(`device_type_code`),
  `online_status` = VALUES(`online_status`),
  `gateway_type_code` = VALUES(`gateway_type_code`),
  `protocol_profile_code` = VALUES(`protocol_profile_code`),
  `serial_no` = VALUES(`serial_no`),
  `external_device_id` = VALUES(`external_device_id`),
  `metadata` = VALUES(`metadata`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `device_logs`
(
  `device_id`,`store_id`,`room_id`,`order_id`,`order_no`,`alert_work_item_id`,`media_record_id`,`access_record_id`,
  `log_type`,`source_type`,`source_id`,`status_code`,`message`,`projection_key`,`payload_json`,`occurred_at`,`created_at`,`updated_at`
)
SELECT
  d.`id`,
  s.`id`,
  NULL,
  NULL,
  NULL,
  NULL,NULL,NULL,
  COALESCE(NULLIF(TRIM(l.`type`), ''), 'legacy_log'),
  CASE WHEN COALESCE(l.`is_publish`, 0) = 1 THEN 'publish' ELSE 'receive' END,
  CAST(l.`id` AS CHAR),
  NULLIF(TRIM(l.`result`), ''),
  COALESCE(NULLIF(TRIM(l.`cmd`), ''), NULLIF(TRIM(l.`content`), ''), 'legacy device log'),
  CONCAT('legacy-device-log-', l.`id`),
  JSON_OBJECT(
    'device_sn', l.`device_sn`,
    'store_device_id', l.`store_device_id`,
    'lock_no', l.`lock_no`,
    'lock_sn', l.`lock_sn`,
    'serial', l.`serial`,
    'cmd', l.`cmd`,
    'msg_id', l.`msg_id`,
    'topic', l.`topic`,
    'content', l.`content`,
    'is_publish', l.`is_publish`,
    'publish', l.`publish`,
    'remark', l.`remark`
  ),
  FROM_UNIXTIME(NULLIF(l.`create_time`, 0)),
  FROM_UNIXTIME(NULLIF(l.`create_time`, 0)),
  NOW()
FROM `super_eggshell`.`hy_store_monitor_log` l
INNER JOIN `devices` d
  ON d.`device_no` = (
    COALESCE(NULLIF(TRIM(l.`device_sn`), ''), CONCAT('legacy-device-', l.`id`))
    COLLATE utf8mb4_unicode_ci
  )
LEFT JOIN `stores` s ON s.`legacy_store_id` = l.`store_id`
ON DUPLICATE KEY UPDATE
  `device_id` = VALUES(`device_id`),
  `store_id` = VALUES(`store_id`),
  `log_type` = VALUES(`log_type`),
  `source_type` = VALUES(`source_type`),
  `source_id` = VALUES(`source_id`),
  `status_code` = VALUES(`status_code`),
  `message` = VALUES(`message`),
  `payload_json` = VALUES(`payload_json`),
  `occurred_at` = VALUES(`occurred_at`),
  `updated_at` = VALUES(`updated_at`);

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_store_monitor_log',CAST(SUBSTRING(d.`device_no`, 15) AS CHAR),CONCAT('HYSTOREMONITORLOG-', SUBSTRING(d.`device_no`, 15)),
       'devices',CAST(d.`id` AS CHAR),d.`device_no`,'mapped',NOW(),NOW()
FROM `devices` d
WHERE d.`device_no` LIKE 'legacy-device-%'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `legacy_row_mappings`
(
  `migration_batch_id`,`source_system`,`legacy_table`,`legacy_pk`,`legacy_code`,
  `target_table`,`target_pk`,`target_code`,`migration_status`,`created_at`,`updated_at`
)
SELECT @migration_batch_id,'super_eggshell','hy_store_monitor_log',REPLACE(dl.`projection_key`, 'legacy-device-log-', ''),CONCAT('HYSTOREMONITORLOG-', REPLACE(dl.`projection_key`, 'legacy-device-log-', '')),
       'device_logs',CAST(dl.`id` AS CHAR),dl.`projection_key`,'mapped',NOW(),NOW()
FROM `device_logs` dl
WHERE dl.`projection_key` LIKE 'legacy-device-log-%'
ON DUPLICATE KEY UPDATE `target_pk` = VALUES(`target_pk`), `target_code` = VALUES(`target_code`), `updated_at` = CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 12. Deterministic reconciliation issues
-- ---------------------------------------------------------------------

INSERT INTO `legacy_reconciliation_issues`
(
  `migration_batch_id`,`issue_type`,`severity`,`legacy_table`,`legacy_pk`,
  `target_table`,`target_pk`,`issue_summary`,`issue_detail`,
  `resolved_status`,`created_at`,`updated_at`
)
SELECT
  @migration_batch_id,
  'missing_user_mapping_for_member_card',
  'medium',
  'hy_member_card',
  CAST(mc.`id` AS CHAR),
  'member_benefits',
  NULL,
  'Legacy member card skipped because legacy member is missing in users.',
  JSON_OBJECT(
    'legacy_member_id', mc.`member_id`,
    'legacy_card_template_id', mc.`card_id`,
    'status', mc.`status`
  ),
  'open',
  NOW(),
  NOW()
FROM `super_eggshell`.`hy_member_card` mc
LEFT JOIN `users` u ON u.`legacy_member_id` = mc.`member_id`
WHERE u.`id` IS NULL
  AND NOT EXISTS (
    SELECT 1
    FROM `legacy_reconciliation_issues` i
    WHERE i.`migration_batch_id` = @migration_batch_id
      AND i.`issue_type` = 'missing_user_mapping_for_member_card'
      AND i.`legacy_table` = 'hy_member_card'
      AND i.`legacy_pk` = CAST(mc.`id` AS CHAR)
  );

-- ---------------------------------------------------------------------
-- 13. Cutover checkpoints
-- ---------------------------------------------------------------------

INSERT INTO `legacy_cutover_checkpoints`
(
  `migration_batch_id`,`checkpoint_code`,`checkpoint_name`,`scope_type`,
  `expected_value`,`actual_value`,`comparison_result`,`detail_payload`,
  `checked_at`,`created_at`,`updated_at`
)
VALUES
(
  @migration_batch_id,
  'franchisee_count',
  'hy_com vs franchisees count',
  'global',
  (SELECT COUNT(*) FROM `super_eggshell`.`hy_com`),
  (SELECT COUNT(*) FROM `franchisees` WHERE `legacy_com_id` IS NOT NULL),
  CASE
    WHEN (SELECT COUNT(*) FROM `super_eggshell`.`hy_com`) = (SELECT COUNT(*) FROM `franchisees` WHERE `legacy_com_id` IS NOT NULL) THEN 'matched'
    ELSE 'mismatch'
  END,
  JSON_OBJECT('legacy_table', 'hy_com', 'target_table', 'franchisees'),
  NOW(),
  NOW(),
  NOW()
),
(
  @migration_batch_id,
  'store_count',
  'hy_store vs stores count',
  'global',
  (SELECT COUNT(*) FROM `super_eggshell`.`hy_store`),
  (SELECT COUNT(*) FROM `stores` WHERE `legacy_store_id` IS NOT NULL),
  CASE
    WHEN (SELECT COUNT(*) FROM `super_eggshell`.`hy_store`) = (SELECT COUNT(*) FROM `stores` WHERE `legacy_store_id` IS NOT NULL) THEN 'matched'
    ELSE 'mismatch'
  END,
  JSON_OBJECT('legacy_table', 'hy_store', 'target_table', 'stores'),
  NOW(),
  NOW(),
  NOW()
),
(
  @migration_batch_id,
  'user_count',
  'hy_member vs users count',
  'global',
  (SELECT COUNT(*) FROM `super_eggshell`.`hy_member`),
  (SELECT COUNT(*) FROM `users` WHERE `legacy_member_id` IS NOT NULL),
  CASE
    WHEN (SELECT COUNT(*) FROM `super_eggshell`.`hy_member`) = (SELECT COUNT(*) FROM `users` WHERE `legacy_member_id` IS NOT NULL) THEN 'matched'
    ELSE 'mismatch'
  END,
  JSON_OBJECT('legacy_table', 'hy_member', 'target_table', 'users'),
  NOW(),
  NOW(),
  NOW()
),
(
  @migration_batch_id,
  'order_count',
  'hy_order_game vs orders count',
  'global',
  (SELECT COUNT(*) FROM `super_eggshell`.`hy_order_game`),
  (SELECT COUNT(*) FROM `orders` WHERE `legacy_source_id` IS NOT NULL),
  CASE
    WHEN (SELECT COUNT(*) FROM `super_eggshell`.`hy_order_game`) = (SELECT COUNT(*) FROM `orders` WHERE `legacy_source_id` IS NOT NULL) THEN 'matched'
    ELSE 'mismatch'
  END,
  JSON_OBJECT('legacy_table', 'hy_order_game', 'target_table', 'orders'),
  NOW(),
  NOW(),
  NOW()
)
ON DUPLICATE KEY UPDATE
  `expected_value` = VALUES(`expected_value`),
  `actual_value` = VALUES(`actual_value`),
  `comparison_result` = VALUES(`comparison_result`),
  `detail_payload` = VALUES(`detail_payload`),
  `checked_at` = VALUES(`checked_at`),
  `updated_at` = CURRENT_TIMESTAMP;

SET FOREIGN_KEY_CHECKS = 1;
