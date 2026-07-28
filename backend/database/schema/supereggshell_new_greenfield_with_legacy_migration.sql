-- =====================================================================
-- supereggshell_new_greenfield_with_legacy_migration.sql
-- 目标：
-- 1. 为超级蛋壳新系统提供一套面向管理后台、商户端、用户端的统一新库结构
-- 2. 保留旧系统迁移所需的 legacy 映射字段与迁移审计表
-- 3. 便于后续拆分为 Laravel migrations / seeders / ETL 脚本
--
-- 设计假设：
-- - MySQL 8.0+
-- - InnoDB + utf8mb4
-- - 状态字段尽量使用字符串枚举，便于跨端统一
-- - 关键业务表保留 legacy_source_system / legacy_table / legacy_pk / legacy_code
-- - 金额统一使用 DECIMAL(12,2)
-- - 时间统一使用 DATETIME，保留 created_at / updated_at / deleted_at
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `supereggshell_new_v2`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_0900_ai_ci;

USE `supereggshell_new_v2`;

-- =====================================================================
-- 一、统一 RBAC / 身份域
-- =====================================================================

CREATE TABLE `admin_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(128) NOT NULL DEFAULT '',
  `mobile` VARCHAR(32) NOT NULL DEFAULT '',
  `email` VARCHAR(128) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_accounts_username` (`username`),
  UNIQUE KEY `uk_admin_accounts_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='平台后台账号';

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mobile` VARCHAR(32) NOT NULL DEFAULT '',
  `nickname` VARCHAR(128) NOT NULL DEFAULT '',
  `avatar_url` VARCHAR(255) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
  `gender` VARCHAR(16) NOT NULL DEFAULT 'unknown',
  `birthday` DATE NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_mobile` (`mobile`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户基础表';

CREATE TABLE `member_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `real_name` VARCHAR(128) NOT NULL DEFAULT '',
  `member_no` VARCHAR(64) NOT NULL DEFAULT '',
  `level_code` VARCHAR(32) NOT NULL DEFAULT 'normal',
  `level_name` VARCHAR(64) NOT NULL DEFAULT '普通会员',
  `points_balance` INT NOT NULL DEFAULT 0,
  `tag_names` JSON NULL,
  `register_store_id` BIGINT UNSIGNED NULL,
  `source_channel` VARCHAR(32) NOT NULL DEFAULT 'wechat_mini_program',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_member_profiles_user_id` (`user_id`),
  UNIQUE KEY `uk_member_profiles_member_no` (`member_no`),
  CONSTRAINT `fk_member_profiles_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='会员资料扩展表';

CREATE TABLE `user_auth_identities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `provider` VARCHAR(32) NOT NULL,
  `identity_type` VARCHAR(32) NOT NULL,
  `identity_value` VARCHAR(128) NOT NULL,
  `union_id` VARCHAR(128) NOT NULL DEFAULT '',
  `openid` VARCHAR(128) NOT NULL DEFAULT '',
  `credential_payload` JSON NULL,
  `bound_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_auth_provider_identity` (`provider`, `identity_type`, `identity_value`),
  KEY `idx_user_auth_user_id` (`user_id`),
  CONSTRAINT `fk_user_auth_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户第三方身份绑定';

CREATE TABLE `user_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `session_token` VARCHAR(128) NOT NULL,
  `device_type` VARCHAR(32) NOT NULL DEFAULT 'unknown',
  `device_fingerprint` VARCHAR(128) NOT NULL DEFAULT '',
  `login_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `login_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at` DATETIME NULL,
  `expired_at` DATETIME NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_sessions_token` (`session_token`),
  KEY `idx_user_sessions_user_id` (`user_id`),
  CONSTRAINT `fk_user_sessions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户会话';

CREATE TABLE `merchant_users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `account` VARCHAR(64) NOT NULL,
  `mobile` VARCHAR(32) NOT NULL DEFAULT '',
  `nickname` VARCHAR(128) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_merchant_users_account` (`account`),
  UNIQUE KEY `uk_merchant_users_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户端账号';

CREATE TABLE `merchant_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_user_id` BIGINT UNSIGNED NOT NULL,
  `current_store_id` BIGINT UNSIGNED NULL,
  `session_token` VARCHAR(128) NOT NULL,
  `device_type` VARCHAR(32) NOT NULL DEFAULT 'unknown',
  `login_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `login_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at` DATETIME NULL,
  `expired_at` DATETIME NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_merchant_sessions_token` (`session_token`),
  KEY `idx_merchant_sessions_user_id` (`merchant_user_id`),
  KEY `idx_merchant_sessions_store_id` (`current_store_id`),
  CONSTRAINT `fk_merchant_sessions_user_id` FOREIGN KEY (`merchant_user_id`) REFERENCES `merchant_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户端会话';

CREATE TABLE `system_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guard` VARCHAR(32) NOT NULL,
  `permission_code` VARCHAR(128) NOT NULL,
  `permission_name` VARCHAR(128) NOT NULL,
  `module_code` VARCHAR(64) NOT NULL DEFAULT '',
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_permissions` (`guard`, `permission_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一权限点';

CREATE TABLE `system_roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guard` VARCHAR(32) NOT NULL,
  `role_code` VARCHAR(64) NOT NULL,
  `role_name` VARCHAR(128) NOT NULL,
  `data_scope_level` VARCHAR(32) NOT NULL DEFAULT 'self',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_roles` (`guard`, `role_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一角色表';

CREATE TABLE `system_role_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_role_permissions` (`role_id`, `permission_id`),
  CONSTRAINT `fk_srp_role_id` FOREIGN KEY (`role_id`) REFERENCES `system_roles` (`id`),
  CONSTRAINT `fk_srp_permission_id` FOREIGN KEY (`permission_id`) REFERENCES `system_permissions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='角色权限关联';

CREATE TABLE `system_role_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `subject_type` VARCHAR(32) NOT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `franchisee_id` BIGINT UNSIGNED NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `scope_mode` VARCHAR(32) NOT NULL DEFAULT 'self',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `effective_at` DATETIME NULL,
  `expired_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_role_assignments` (`role_id`, `subject_type`, `subject_id`, `store_id`),
  KEY `idx_system_role_assignments_subject` (`subject_type`, `subject_id`),
  CONSTRAINT `fk_sra_role_id` FOREIGN KEY (`role_id`) REFERENCES `system_roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一角色授予';

-- =====================================================================
-- 二、加盟商 / 门店 / 房间域
-- =====================================================================

CREATE TABLE `franchisees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `franchisee_no` VARCHAR(64) NOT NULL,
  `name` VARCHAR(128) NOT NULL,
  `short_name` VARCHAR(64) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `contract_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `cooperation_type` VARCHAR(32) NOT NULL DEFAULT 'cooperate',
  `settlement_type` VARCHAR(32) NOT NULL DEFAULT 'platform_split',
  `contact_name` VARCHAR(64) NOT NULL DEFAULT '',
  `contact_phone` VARCHAR(32) NOT NULL DEFAULT '',
  `province` VARCHAR(64) NOT NULL DEFAULT '',
  `city` VARCHAR(64) NOT NULL DEFAULT '',
  `district` VARCHAR(64) NOT NULL DEFAULT '',
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_franchisees_no` (`franchisee_no`),
  KEY `idx_franchisees_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='加盟商主体';

CREATE TABLE `franchisee_contracts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `franchisee_id` BIGINT UNSIGNED NOT NULL,
  `contract_no` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `signed_at` DATETIME NULL,
  `start_at` DATETIME NULL,
  `end_at` DATETIME NULL,
  `contract_file_url` VARCHAR(255) NOT NULL DEFAULT '',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_franchisee_contracts_no` (`contract_no`),
  KEY `idx_franchisee_contracts_franchisee_id` (`franchisee_id`),
  CONSTRAINT `fk_franchisee_contracts_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='加盟合同';

CREATE TABLE `franchisee_status_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `franchisee_id` BIGINT UNSIGNED NOT NULL,
  `from_status` VARCHAR(32) NOT NULL DEFAULT '',
  `to_status` VARCHAR(32) NOT NULL DEFAULT '',
  `action_code` VARCHAR(64) NOT NULL DEFAULT '',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_franchisee_status_logs_franchisee_id` (`franchisee_id`),
  CONSTRAINT `fk_franchisee_status_logs_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='加盟商状态日志';

CREATE TABLE `stores` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `franchisee_id` BIGINT UNSIGNED NOT NULL,
  `store_no` VARCHAR(64) NOT NULL,
  `store_code` VARCHAR(64) NOT NULL,
  `store_name` VARCHAR(128) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `open_status` VARCHAR(32) NOT NULL DEFAULT 'open',
  `business_status` VARCHAR(32) NOT NULL DEFAULT 'operating',
  `display_status` VARCHAR(32) NOT NULL DEFAULT 'visible',
  `booking_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `coupon_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `wallet_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `city_code` VARCHAR(32) NOT NULL DEFAULT '',
  `province` VARCHAR(64) NOT NULL DEFAULT '',
  `city` VARCHAR(64) NOT NULL DEFAULT '',
  `district` VARCHAR(64) NOT NULL DEFAULT '',
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `longitude` DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  `latitude` DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  `contact_name` VARCHAR(64) NOT NULL DEFAULT '',
  `contact_phone` VARCHAR(32) NOT NULL DEFAULT '',
  `service_phone` VARCHAR(32) NOT NULL DEFAULT '',
  `opened_at` DATETIME NULL,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stores_no` (`store_no`),
  UNIQUE KEY `uk_stores_code` (`store_code`),
  KEY `idx_stores_franchisee_id` (`franchisee_id`),
  KEY `idx_stores_city_code` (`city_code`),
  CONSTRAINT `fk_stores_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店主体';

CREATE TABLE `store_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `headline` VARCHAR(255) NOT NULL DEFAULT '',
  `description` TEXT NULL,
  `announcement` TEXT NULL,
  `traffic_guide` TEXT NULL,
  `wifi_name` VARCHAR(128) NOT NULL DEFAULT '',
  `wifi_password` VARCHAR(128) NOT NULL DEFAULT '',
  `business_license_url` VARCHAR(255) NOT NULL DEFAULT '',
  `cover_image_url` VARCHAR(255) NOT NULL DEFAULT '',
  `gallery_urls` JSON NULL,
  `tags` JSON NULL,
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_store_profiles_store_id` (`store_id`),
  CONSTRAINT `fk_store_profiles_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店资料扩展';

CREATE TABLE `store_feature_flags` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `feature_code` VARCHAR(64) NOT NULL,
  `feature_name` VARCHAR(128) NOT NULL DEFAULT '',
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `config_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_store_feature_flags` (`store_id`, `feature_code`),
  CONSTRAINT `fk_store_feature_flags_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店功能开关';

CREATE TABLE `store_business_hours` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `weekday` TINYINT UNSIGNED NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `cross_day` TINYINT(1) NOT NULL DEFAULT 0,
  `business_type` VARCHAR(32) NOT NULL DEFAULT 'normal',
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_store_business_hours` (`store_id`, `weekday`, `business_type`, `start_time`, `end_time`),
  CONSTRAINT `fk_store_business_hours_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店营业时间';

CREATE TABLE `store_media` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `media_type` VARCHAR(32) NOT NULL,
  `usage_type` VARCHAR(32) NOT NULL DEFAULT 'gallery',
  `title` VARCHAR(128) NOT NULL DEFAULT '',
  `file_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_store_media_store_id` (`store_id`),
  CONSTRAINT `fk_store_media_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店图片/视频';

CREATE TABLE `store_status_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `from_status` VARCHAR(32) NOT NULL DEFAULT '',
  `to_status` VARCHAR(32) NOT NULL DEFAULT '',
  `reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_store_status_logs_store_id` (`store_id`),
  CONSTRAINT `fk_store_status_logs_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店状态日志';

CREATE TABLE `merchant_user_memberships` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_user_id` BIGINT UNSIGNED NOT NULL,
  `franchisee_id` BIGINT UNSIGNED NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `membership_type` VARCHAR(32) NOT NULL DEFAULT 'store_staff',
  `scope_mode` VARCHAR(32) NOT NULL DEFAULT 'single_store',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `joined_at` DATETIME NULL,
  `left_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_merchant_user_memberships_user_id` (`merchant_user_id`),
  KEY `idx_merchant_user_memberships_store_id` (`store_id`),
  KEY `idx_merchant_user_memberships_franchisee_id` (`franchisee_id`),
  CONSTRAINT `fk_mum_user_id` FOREIGN KEY (`merchant_user_id`) REFERENCES `merchant_users` (`id`),
  CONSTRAINT `fk_mum_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_mum_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户账号归属关系';

CREATE TABLE `room_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `type_code` VARCHAR(64) NOT NULL,
  `type_name` VARCHAR(128) NOT NULL,
  `business_type` VARCHAR(32) NOT NULL DEFAULT 'entertainment',
  `capacity_min` INT NOT NULL DEFAULT 1,
  `capacity_max` INT NOT NULL DEFAULT 1,
  `supports_booking` TINYINT(1) NOT NULL DEFAULT 1,
  `supports_coupon` TINYINT(1) NOT NULL DEFAULT 1,
  `supports_third_party_coupon` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `sort_order` INT NOT NULL DEFAULT 0,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_types_store_type_code` (`store_id`, `type_code`),
  KEY `idx_room_types_store_id` (`store_id`),
  CONSTRAINT `fk_room_types_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房型';

CREATE TABLE `rooms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NOT NULL,
  `room_no` VARCHAR(64) NOT NULL,
  `room_code` VARCHAR(64) NOT NULL,
  `room_name` VARCHAR(128) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'idle',
  `usage_status` VARCHAR(32) NOT NULL DEFAULT 'available',
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `display_status` VARCHAR(32) NOT NULL DEFAULT 'visible',
  `floor_no` VARCHAR(32) NOT NULL DEFAULT '',
  `capacity_min` INT NOT NULL DEFAULT 1,
  `capacity_max` INT NOT NULL DEFAULT 1,
  `cleaning_duration_minutes` INT NOT NULL DEFAULT 30,
  `sort_order` INT NOT NULL DEFAULT 0,
  `current_order_id` BIGINT UNSIGNED NULL,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rooms_store_room_no` (`store_id`, `room_no`),
  UNIQUE KEY `uk_rooms_store_room_code` (`store_id`, `room_code`),
  KEY `idx_rooms_store_id` (`store_id`),
  KEY `idx_rooms_room_type_id` (`room_type_id`),
  CONSTRAINT `fk_rooms_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_rooms_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房间';

CREATE TABLE `room_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `file_url` VARCHAR(255) NOT NULL,
  `media_type` VARCHAR(32) NOT NULL DEFAULT 'image',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_room_images_room_id` (`room_id`),
  CONSTRAINT `fk_room_images_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房间图片';

CREATE TABLE `room_tags` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tag_code` VARCHAR(64) NOT NULL,
  `tag_name` VARCHAR(128) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_tags_code` (`tag_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房间标签';

CREATE TABLE `room_tag_relations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `tag_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_tag_relations` (`room_id`, `tag_id`),
  CONSTRAINT `fk_rtr_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_rtr_tag_id` FOREIGN KEY (`tag_id`) REFERENCES `room_tags` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房间标签关联';

CREATE TABLE `room_status_projections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `current_status` VARCHAR(32) NOT NULL DEFAULT 'idle',
  `current_sub_status` VARCHAR(32) NOT NULL DEFAULT '',
  `status_source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `status_source_id` BIGINT UNSIGNED NULL,
  `occupied_from` DATETIME NULL,
  `occupied_until` DATETIME NULL,
  `cleaning_due_at` DATETIME NULL,
  `fault_level` VARCHAR(32) NOT NULL DEFAULT '',
  `snapshot_payload` JSON NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_status_projections_room_id` (`room_id`),
  CONSTRAINT `fk_room_status_projections_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房态投影';

CREATE TABLE `room_state_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `from_status` VARCHAR(32) NOT NULL DEFAULT '',
  `to_status` VARCHAR(32) NOT NULL DEFAULT '',
  `reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `source_id` BIGINT UNSIGNED NULL,
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_room_state_logs_room_id` (`room_id`),
  KEY `idx_room_state_logs_source` (`source_type`, `source_id`),
  CONSTRAINT `fk_room_state_logs_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房态变更日志';

-- =====================================================================
-- 三、价格 / 预约规则域
-- =====================================================================

CREATE TABLE `price_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NULL,
  `rule_code` VARCHAR(64) NOT NULL,
  `rule_name` VARCHAR(128) NOT NULL,
  `rule_type` VARCHAR(32) NOT NULL DEFAULT 'hourly',
  `charge_mode` VARCHAR(32) NOT NULL DEFAULT 'by_duration',
  `currency` CHAR(3) NOT NULL DEFAULT 'CNY',
  `base_unit_minutes` INT NOT NULL DEFAULT 60,
  `deposit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `min_book_minutes` INT NOT NULL DEFAULT 60,
  `max_book_minutes` INT NOT NULL DEFAULT 1440,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `priority` INT NOT NULL DEFAULT 100,
  `version_no` INT NOT NULL DEFAULT 1,
  `effective_from` DATETIME NULL,
  `effective_to` DATETIME NULL,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `ext` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_price_rules_store_rule_code` (`store_id`, `rule_code`, `version_no`),
  KEY `idx_price_rules_store_id` (`store_id`),
  KEY `idx_price_rules_room_type_id` (`room_type_id`),
  CONSTRAINT `fk_price_rules_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_price_rules_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='价格规则';

CREATE TABLE `price_rule_segments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `price_rule_id` BIGINT UNSIGNED NOT NULL,
  `segment_type` VARCHAR(32) NOT NULL DEFAULT 'time_range',
  `weekday_mask` VARCHAR(32) NOT NULL DEFAULT '1,2,3,4,5,6,7',
  `start_time` TIME NULL,
  `end_time` TIME NULL,
  `minutes` INT NOT NULL DEFAULT 60,
  `list_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `renewal_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `allow_coupon` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_third_party_coupon` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_price_rule_segments_rule_id` (`price_rule_id`),
  CONSTRAINT `fk_price_rule_segments_rule_id` FOREIGN KEY (`price_rule_id`) REFERENCES `price_rules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='价格分段';

CREATE TABLE `package_prices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `price_rule_id` BIGINT UNSIGNED NOT NULL,
  `package_code` VARCHAR(64) NOT NULL,
  `package_name` VARCHAR(128) NOT NULL,
  `minutes` INT NOT NULL,
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `original_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_package_prices_rule_package_code` (`price_rule_id`, `package_code`),
  CONSTRAINT `fk_package_prices_rule_id` FOREIGN KEY (`price_rule_id`) REFERENCES `price_rules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='包时套餐';

CREATE TABLE `special_day_prices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NULL,
  `special_date` DATE NOT NULL,
  `special_type` VARCHAR(32) NOT NULL DEFAULT 'holiday',
  `override_payload` JSON NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_special_day_prices` (`store_id`, `room_type_id`, `special_date`, `special_type`),
  CONSTRAINT `fk_special_day_prices_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_special_day_prices_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='特殊日价格覆盖';

CREATE TABLE `booking_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NULL,
  `rule_code` VARCHAR(64) NOT NULL,
  `rule_name` VARCHAR(128) NOT NULL,
  `advance_book_days` INT NOT NULL DEFAULT 7,
  `min_duration_minutes` INT NOT NULL DEFAULT 60,
  `max_duration_minutes` INT NOT NULL DEFAULT 720,
  `cleaning_buffer_minutes` INT NOT NULL DEFAULT 30,
  `pre_arrival_buffer_minutes` INT NOT NULL DEFAULT 0,
  `allow_walk_in` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_booking` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_third_party_coupon` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `effective_from` DATETIME NULL,
  `effective_to` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_booking_rules_store_rule_code` (`store_id`, `rule_code`),
  CONSTRAINT `fk_booking_rules_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_booking_rules_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预约规则';

CREATE TABLE `booking_slot_overrides` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_rule_id` BIGINT UNSIGNED NOT NULL,
  `target_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `slot_type` VARCHAR(32) NOT NULL DEFAULT 'blackout',
  `reason` VARCHAR(255) NOT NULL DEFAULT '',
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_booking_slot_overrides_rule_date` (`booking_rule_id`, `target_date`),
  CONSTRAINT `fk_booking_slot_overrides_rule_id` FOREIGN KEY (`booking_rule_id`) REFERENCES `booking_rules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预约时段覆盖/封禁';

-- =====================================================================
-- 四、营销 / 会员 / 卡券 / 充值 / 积分
-- =====================================================================

CREATE TABLE `benefit_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_code` VARCHAR(64) NOT NULL,
  `template_name` VARCHAR(128) NOT NULL,
  `benefit_type` VARCHAR(32) NOT NULL,
  `sale_type` VARCHAR(32) NOT NULL DEFAULT 'direct_sale',
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `face_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cost_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `inventory_mode` VARCHAR(32) NOT NULL DEFAULT 'unlimited',
  `inventory_total` INT NOT NULL DEFAULT 0,
  `inventory_sold` INT NOT NULL DEFAULT 0,
  `validity_type` VARCHAR(32) NOT NULL DEFAULT 'relative_days',
  `valid_from` DATETIME NULL,
  `valid_to` DATETIME NULL,
  `valid_days` INT NOT NULL DEFAULT 0,
  `usage_limit_total` INT NOT NULL DEFAULT 1,
  `allow_stack` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_third_party_overlay` TINYINT(1) NOT NULL DEFAULT 0,
  `applicable_store_scope` JSON NULL,
  `applicable_room_type_scope` JSON NULL,
  `applicable_time_scope` JSON NULL,
  `booking_time_scope` JSON NULL,
  `rule_payload` JSON NULL,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_benefit_templates_code` (`template_code`),
  KEY `idx_benefit_templates_type_status` (`benefit_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='权益模板，承载会员卡/优惠券/次卡/储值权益';

CREATE TABLE `recharge_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_code` VARCHAR(64) NOT NULL,
  `product_name` VARCHAR(128) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `pay_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `gift_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet_credit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `applicable_store_scope` JSON NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `effective_from` DATETIME NULL,
  `effective_to` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_recharge_products_code` (`product_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='充值产品';

CREATE TABLE `marketing_campaigns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_code` VARCHAR(64) NOT NULL,
  `campaign_name` VARCHAR(128) NOT NULL,
  `campaign_type` VARCHAR(32) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `start_at` DATETIME NULL,
  `end_at` DATETIME NULL,
  `applicable_scope` JSON NULL,
  `config_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_marketing_campaigns_code` (`campaign_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='营销活动';

CREATE TABLE `member_benefits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `benefit_template_id` BIGINT UNSIGNED NOT NULL,
  `benefit_no` VARCHAR(64) NOT NULL,
  `source_type` VARCHAR(32) NOT NULL DEFAULT 'purchase',
  `source_order_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `balance_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_times` INT NOT NULL DEFAULT 0,
  `used_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `used_times` INT NOT NULL DEFAULT 0,
  `valid_from` DATETIME NULL,
  `valid_to` DATETIME NULL,
  `activated_at` DATETIME NULL,
  `frozen_at` DATETIME NULL,
  `invalidated_at` DATETIME NULL,
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_member_benefits_no` (`benefit_no`),
  KEY `idx_member_benefits_user_status` (`user_id`, `status`),
  KEY `idx_member_benefits_template_id` (`benefit_template_id`),
  CONSTRAINT `fk_member_benefits_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_member_benefits_template_id` FOREIGN KEY (`benefit_template_id`) REFERENCES `benefit_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户已领取权益实例';

CREATE TABLE `benefit_usage_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_benefit_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `usage_type` VARCHAR(32) NOT NULL DEFAULT 'deduct',
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `deduct_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `deduct_times` INT NOT NULL DEFAULT 0,
  `before_balance_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `after_balance_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `before_balance_times` INT NOT NULL DEFAULT 0,
  `after_balance_times` INT NOT NULL DEFAULT 0,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_benefit_usage_logs_benefit_id` (`member_benefit_id`),
  KEY `idx_benefit_usage_logs_order_id` (`order_id`),
  CONSTRAINT `fk_benefit_usage_logs_member_benefit_id` FOREIGN KEY (`member_benefit_id`) REFERENCES `member_benefits` (`id`),
  CONSTRAINT `fk_benefit_usage_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='权益使用日志';

CREATE TABLE `benefit_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `benefit_template_id` BIGINT UNSIGNED NOT NULL,
  `order_no` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `pay_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel` VARCHAR(32) NOT NULL DEFAULT 'wechat',
  `paid_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_benefit_orders_no` (`order_no`),
  KEY `idx_benefit_orders_user_id` (`user_id`),
  CONSTRAINT `fk_benefit_orders_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_benefit_orders_template_id` FOREIGN KEY (`benefit_template_id`) REFERENCES `benefit_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='权益销售订单';

CREATE TABLE `coupon_send_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `benefit_template_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `send_channel` VARCHAR(32) NOT NULL DEFAULT 'manual',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `campaign_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_send_logs_template_user` (`benefit_template_id`, `user_id`),
  CONSTRAINT `fk_coupon_send_logs_template_id` FOREIGN KEY (`benefit_template_id`) REFERENCES `benefit_templates` (`id`),
  CONSTRAINT `fk_coupon_send_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='发券日志';

CREATE TABLE `points_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `points_balance` INT NOT NULL DEFAULT 0,
  `points_frozen` INT NOT NULL DEFAULT 0,
  `lifetime_earned` INT NOT NULL DEFAULT 0,
  `lifetime_spent` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_points_accounts_user_id` (`user_id`),
  CONSTRAINT `fk_points_accounts_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='积分账户';

CREATE TABLE `points_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `points_account_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `change_type` VARCHAR(32) NOT NULL,
  `change_points` INT NOT NULL DEFAULT 0,
  `before_balance` INT NOT NULL DEFAULT 0,
  `after_balance` INT NOT NULL DEFAULT 0,
  `source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `source_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_points_transactions_account_id` (`points_account_id`),
  KEY `idx_points_transactions_user_id` (`user_id`),
  CONSTRAINT `fk_points_transactions_account_id` FOREIGN KEY (`points_account_id`) REFERENCES `points_accounts` (`id`),
  CONSTRAINT `fk_points_transactions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='积分流水';

-- =====================================================================
-- 五、预约 / 订单主链路
-- =====================================================================

CREATE TABLE `reservations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_no` VARCHAR(64) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NOT NULL,
  `booking_rule_id` BIGINT UNSIGNED NULL,
  `price_rule_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `source_channel` VARCHAR(32) NOT NULL DEFAULT 'user_mini_program',
  `arrival_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `reserved_date` DATE NOT NULL,
  `reserved_start_at` DATETIME NOT NULL,
  `reserved_end_at` DATETIME NOT NULL,
  `cleaning_buffer_minutes` INT NOT NULL DEFAULT 30,
  `people_count` INT NOT NULL DEFAULT 1,
  `list_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payable_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` VARCHAR(32) NOT NULL DEFAULT 'unpaid',
  `cancel_reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `cancelled_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `converted_at` DATETIME NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reservations_no` (`reservation_no`),
  KEY `idx_reservations_user_id` (`user_id`),
  KEY `idx_reservations_store_room_date` (`store_id`, `room_id`, `reserved_date`),
  CONSTRAINT `fk_reservations_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_reservations_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_reservations_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_reservations_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预约主表';

CREATE TABLE `reservation_slots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `slot_start_at` DATETIME NOT NULL,
  `slot_end_at` DATETIME NOT NULL,
  `slot_type` VARCHAR(32) NOT NULL DEFAULT 'reserved',
  `status` VARCHAR(32) NOT NULL DEFAULT 'locked',
  `source_type` VARCHAR(32) NOT NULL DEFAULT 'reservation',
  `source_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reservation_slots_room_period_source` (`room_id`, `slot_start_at`, `slot_end_at`, `source_type`, `source_id`),
  KEY `idx_reservation_slots_reservation_id` (`reservation_id`),
  CONSTRAINT `fk_reservation_slots_reservation_id` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`),
  CONSTRAINT `fk_reservation_slots_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预约占用时段';

CREATE TABLE `booking_locks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lock_no` VARCHAR(64) NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `reservation_id` BIGINT UNSIGNED NULL,
  `lock_type` VARCHAR(32) NOT NULL DEFAULT 'pre_submit',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `lock_start_at` DATETIME NOT NULL,
  `lock_end_at` DATETIME NOT NULL,
  `expired_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_booking_locks_no` (`lock_no`),
  KEY `idx_booking_locks_room_id` (`room_id`, `status`),
  CONSTRAINT `fk_booking_locks_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_booking_locks_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_booking_locks_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='下单前临时锁单';

CREATE TABLE `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(64) NOT NULL,
  `reservation_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NOT NULL,
  `price_rule_id` BIGINT UNSIGNED NULL,
  `order_type` VARCHAR(32) NOT NULL DEFAULT 'reservation',
  `scene_type` VARCHAR(32) NOT NULL DEFAULT 'user_booking',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `payment_status` VARCHAR(32) NOT NULL DEFAULT 'unpaid',
  `fulfillment_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `source_channel` VARCHAR(32) NOT NULL DEFAULT 'user_mini_program',
  `people_count` INT NOT NULL DEFAULT 1,
  `book_start_at` DATETIME NOT NULL,
  `book_end_at` DATETIME NOT NULL,
  `use_start_at` DATETIME NULL,
  `use_end_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `closed_at` DATETIME NULL,
  `list_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `coupon_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `third_party_coupon_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cash_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payable_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `refund_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` INT NOT NULL DEFAULT 0,
  `actual_duration_minutes` INT NOT NULL DEFAULT 0,
  `cancel_reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `close_reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `settlement_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `pricing_snapshot` JSON NULL,
  `customer_snapshot` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_orders_no` (`order_no`),
  KEY `idx_orders_user_id` (`user_id`, `created_at`),
  KEY `idx_orders_store_id` (`store_id`, `created_at`),
  KEY `idx_orders_room_id` (`room_id`, `book_start_at`),
  KEY `idx_orders_reservation_id` (`reservation_id`),
  CONSTRAINT `fk_orders_reservation_id` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`),
  CONSTRAINT `fk_orders_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_orders_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_orders_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_orders_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一订单主表';

CREATE TABLE `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `item_type` VARCHAR(32) NOT NULL,
  `item_code` VARCHAR(64) NOT NULL DEFAULT '',
  `item_name` VARCHAR(128) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `list_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payable_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order_id` (`order_id`),
  CONSTRAINT `fk_order_items_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单明细';

CREATE TABLE `order_discounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `discount_type` VARCHAR(32) NOT NULL,
  `source_ref_type` VARCHAR(32) NOT NULL DEFAULT '',
  `source_ref_id` BIGINT UNSIGNED NULL,
  `source_ref_code` VARCHAR(64) NOT NULL DEFAULT '',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'applied',
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_discounts_order_id` (`order_id`),
  CONSTRAINT `fk_order_discounts_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单优惠构成';

CREATE TABLE `order_state_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `from_status` VARCHAR(32) NOT NULL DEFAULT '',
  `to_status` VARCHAR(32) NOT NULL DEFAULT '',
  `action_code` VARCHAR(64) NOT NULL DEFAULT '',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `source_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_state_logs_order_id` (`order_id`, `created_at`),
  CONSTRAINT `fk_order_state_logs_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单状态流转日志';

CREATE TABLE `order_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `event_code` VARCHAR(64) NOT NULL,
  `event_name` VARCHAR(128) NOT NULL,
  `event_status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_events_order_id` (`order_id`, `event_code`),
  CONSTRAINT `fk_order_events_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单关键事件';

CREATE TABLE `order_renewals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `renewal_no` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `add_minutes` INT NOT NULL DEFAULT 0,
  `price_rule_id` BIGINT UNSIGNED NULL,
  `list_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payable_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `new_end_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_renewals_no` (`renewal_no`),
  KEY `idx_order_renewals_order_id` (`order_id`),
  CONSTRAINT `fk_order_renewals_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='续时记录';

CREATE TABLE `order_room_changes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `from_room_id` BIGINT UNSIGNED NOT NULL,
  `to_room_id` BIGINT UNSIGNED NOT NULL,
  `change_reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'done',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_order_room_changes_order_id` (`order_id`),
  CONSTRAINT `fk_order_room_changes_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_order_room_changes_from_room_id` FOREIGN KEY (`from_room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_order_room_changes_to_room_id` FOREIGN KEY (`to_room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='换房记录';

CREATE TABLE `order_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `score` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `content` TEXT NULL,
  `image_urls` JSON NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'visible',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_reviews_order_id` (`order_id`),
  CONSTRAINT `fk_order_reviews_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_order_reviews_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单评价';

-- =====================================================================
-- 六、支付 / 钱包 / 退款 / 分润 / 提现
-- =====================================================================

CREATE TABLE `wallet_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` VARCHAR(32) NOT NULL,
  `owner_id` BIGINT UNSIGNED NOT NULL,
  `account_type` VARCHAR(32) NOT NULL DEFAULT 'main',
  `account_no` VARCHAR(64) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'CNY',
  `available_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `frozen_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `pending_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wallet_accounts_no` (`account_no`),
  UNIQUE KEY `uk_wallet_accounts_owner` (`owner_type`, `owner_id`, `account_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='钱包/账本账户';

CREATE TABLE `wallet_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `wallet_account_id` BIGINT UNSIGNED NOT NULL,
  `owner_type` VARCHAR(32) NOT NULL,
  `owner_id` BIGINT UNSIGNED NOT NULL,
  `biz_no` VARCHAR(64) NOT NULL,
  `change_type` VARCHAR(32) NOT NULL,
  `direction` VARCHAR(16) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `before_available_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `after_available_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `before_frozen_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `after_frozen_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `source_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wallet_transactions_biz_no` (`biz_no`),
  KEY `idx_wallet_transactions_account_id` (`wallet_account_id`, `created_at`),
  KEY `idx_wallet_transactions_owner` (`owner_type`, `owner_id`, `created_at`),
  CONSTRAINT `fk_wallet_transactions_account_id` FOREIGN KEY (`wallet_account_id`) REFERENCES `wallet_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='钱包流水';

CREATE TABLE `payment_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_no` VARCHAR(64) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `payer_type` VARCHAR(32) NOT NULL DEFAULT 'user',
  `payer_id` BIGINT UNSIGNED NOT NULL,
  `channel` VARCHAR(32) NOT NULL,
  `payment_scene` VARCHAR(32) NOT NULL DEFAULT 'mini_program',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `currency` CHAR(3) NOT NULL DEFAULT 'CNY',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cash_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `third_party_coupon_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_trade_no` VARCHAR(128) NOT NULL DEFAULT '',
  `client_ip` VARCHAR(64) NOT NULL DEFAULT '',
  `paid_at` DATETIME NULL,
  `expired_at` DATETIME NULL,
  `failed_reason` VARCHAR(255) NOT NULL DEFAULT '',
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_payment_orders_no` (`payment_no`),
  UNIQUE KEY `uk_payment_orders_trade_no` (`channel`, `channel_trade_no`),
  KEY `idx_payment_orders_order_id` (`order_id`),
  CONSTRAINT `fk_payment_orders_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='支付单';

CREATE TABLE `payment_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_order_id` BIGINT UNSIGNED NOT NULL,
  `transaction_no` VARCHAR(64) NOT NULL,
  `channel` VARCHAR(32) NOT NULL,
  `direction` VARCHAR(16) NOT NULL DEFAULT 'in',
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_trade_no` VARCHAR(128) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_payment_transactions_no` (`transaction_no`),
  KEY `idx_payment_transactions_payment_order_id` (`payment_order_id`),
  CONSTRAINT `fk_payment_transactions_payment_order_id` FOREIGN KEY (`payment_order_id`) REFERENCES `payment_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='支付流水';

CREATE TABLE `payment_callbacks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_order_id` BIGINT UNSIGNED NULL,
  `channel` VARCHAR(32) NOT NULL,
  `callback_type` VARCHAR(32) NOT NULL DEFAULT 'payment',
  `callback_status` VARCHAR(32) NOT NULL DEFAULT 'received',
  `channel_trade_no` VARCHAR(128) NOT NULL DEFAULT '',
  `idempotency_key` VARCHAR(128) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `handle_result` JSON NULL,
  `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payment_callbacks_payment_order_id` (`payment_order_id`),
  KEY `idx_payment_callbacks_channel_trade_no` (`channel`, `channel_trade_no`),
  CONSTRAINT `fk_payment_callbacks_payment_order_id` FOREIGN KEY (`payment_order_id`) REFERENCES `payment_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='支付回调日志';

CREATE TABLE `refund_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_no` VARCHAR(64) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `payment_order_id` BIGINT UNSIGNED NULL,
  `refund_type` VARCHAR(32) NOT NULL DEFAULT 'full',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `apply_source` VARCHAR(32) NOT NULL DEFAULT 'system',
  `reason_code` VARCHAR(64) NOT NULL DEFAULT '',
  `reason_text` VARCHAR(255) NOT NULL DEFAULT '',
  `apply_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `approved_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `refunded_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_at` DATETIME NULL,
  `refunded_at` DATETIME NULL,
  `closed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_refund_orders_no` (`refund_no`),
  KEY `idx_refund_orders_order_id` (`order_id`),
  CONSTRAINT `fk_refund_orders_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_refund_orders_payment_order_id` FOREIGN KEY (`payment_order_id`) REFERENCES `payment_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='退款单';

CREATE TABLE `refund_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_order_id` BIGINT UNSIGNED NOT NULL,
  `refund_txn_no` VARCHAR(64) NOT NULL,
  `channel` VARCHAR(32) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_refund_no` VARCHAR(128) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `completed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_refund_transactions_no` (`refund_txn_no`),
  KEY `idx_refund_transactions_refund_order_id` (`refund_order_id`),
  CONSTRAINT `fk_refund_transactions_refund_order_id` FOREIGN KEY (`refund_order_id`) REFERENCES `refund_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='退款流水';

CREATE TABLE `refund_callbacks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_order_id` BIGINT UNSIGNED NULL,
  `channel` VARCHAR(32) NOT NULL,
  `callback_status` VARCHAR(32) NOT NULL DEFAULT 'received',
  `channel_refund_no` VARCHAR(128) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `handle_result` JSON NULL,
  `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_refund_callbacks_refund_order_id` (`refund_order_id`),
  CONSTRAINT `fk_refund_callbacks_refund_order_id` FOREIGN KEY (`refund_order_id`) REFERENCES `refund_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='退款回调日志';

CREATE TABLE `settlement_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rule_code` VARCHAR(64) NOT NULL,
  `rule_name` VARCHAR(128) NOT NULL,
  `settlement_subject_type` VARCHAR(32) NOT NULL DEFAULT 'franchisee',
  `franchisee_id` BIGINT UNSIGNED NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `effective_from` DATETIME NULL,
  `effective_to` DATETIME NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `rule_payload` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settlement_rules_code` (`rule_code`),
  CONSTRAINT `fk_settlement_rules_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`),
  CONSTRAINT `fk_settlement_rules_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='分润规则';

CREATE TABLE `settlement_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `snapshot_no` VARCHAR(64) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `settlement_rule_id` BIGINT UNSIGNED NULL,
  `franchisee_id` BIGINT UNSIGNED NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `gross_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `refund_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `settled_at` DATETIME NULL,
  `snapshot_payload` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settlement_snapshots_no` (`snapshot_no`),
  KEY `idx_settlement_snapshots_order_id` (`order_id`),
  CONSTRAINT `fk_settlement_snapshots_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_settlement_snapshots_rule_id` FOREIGN KEY (`settlement_rule_id`) REFERENCES `settlement_rules` (`id`),
  CONSTRAINT `fk_settlement_snapshots_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`),
  CONSTRAINT `fk_settlement_snapshots_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='分润快照';

CREATE TABLE `settlement_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `settlement_snapshot_id` BIGINT UNSIGNED NOT NULL,
  `entry_type` VARCHAR(32) NOT NULL,
  `target_type` VARCHAR(32) NOT NULL,
  `target_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `ratio_value` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  `direction` VARCHAR(16) NOT NULL DEFAULT 'in',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_settlement_entries_snapshot_id` (`settlement_snapshot_id`),
  CONSTRAINT `fk_settlement_entries_snapshot_id` FOREIGN KEY (`settlement_snapshot_id`) REFERENCES `settlement_snapshots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='分润分录';

CREATE TABLE `payout_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` VARCHAR(32) NOT NULL,
  `owner_id` BIGINT UNSIGNED NOT NULL,
  `account_type` VARCHAR(32) NOT NULL DEFAULT 'bank_card',
  `bank_name` VARCHAR(128) NOT NULL DEFAULT '',
  `bank_branch_name` VARCHAR(128) NOT NULL DEFAULT '',
  `account_name` VARCHAR(128) NOT NULL DEFAULT '',
  `account_no_masked` VARCHAR(64) NOT NULL DEFAULT '',
  `account_no_encrypted` VARCHAR(512) NOT NULL DEFAULT '',
  `mobile` VARCHAR(32) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payout_accounts_owner` (`owner_type`, `owner_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='提现收款账户';

CREATE TABLE `withdraw_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `withdraw_no` VARCHAR(64) NOT NULL,
  `franchisee_id` BIGINT UNSIGNED NOT NULL,
  `wallet_account_id` BIGINT UNSIGNED NOT NULL,
  `payout_account_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending_review',
  `apply_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `fee_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `actual_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `apply_remark` VARCHAR(255) NOT NULL DEFAULT '',
  `review_remark` VARCHAR(255) NOT NULL DEFAULT '',
  `reviewed_by` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_withdraw_requests_no` (`withdraw_no`),
  KEY `idx_withdraw_requests_franchisee_id` (`franchisee_id`, `status`),
  CONSTRAINT `fk_withdraw_requests_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`),
  CONSTRAINT `fk_withdraw_requests_wallet_account_id` FOREIGN KEY (`wallet_account_id`) REFERENCES `wallet_accounts` (`id`),
  CONSTRAINT `fk_withdraw_requests_payout_account_id` FOREIGN KEY (`payout_account_id`) REFERENCES `payout_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='提现申请';

CREATE TABLE `withdraw_payout_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `withdraw_request_id` BIGINT UNSIGNED NOT NULL,
  `payout_no` VARCHAR(64) NOT NULL,
  `channel` VARCHAR(32) NOT NULL DEFAULT 'manual_bank',
  `status` VARCHAR(32) NOT NULL DEFAULT 'processing',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `channel_trade_no` VARCHAR(128) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_withdraw_payout_records_no` (`payout_no`),
  KEY `idx_withdraw_payout_records_withdraw_id` (`withdraw_request_id`),
  CONSTRAINT `fk_withdraw_payout_records_withdraw_id` FOREIGN KEY (`withdraw_request_id`) REFERENCES `withdraw_requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='提现打款记录';

-- =====================================================================
-- 七、第三方团购 / 商品映射 / 验券
-- =====================================================================

CREATE TABLE `third_party_platforms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_code` VARCHAR(32) NOT NULL,
  `platform_name` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `app_key` VARCHAR(128) NOT NULL DEFAULT '',
  `app_secret_encrypted` VARCHAR(512) NOT NULL DEFAULT '',
  `merchant_id` VARCHAR(128) NOT NULL DEFAULT '',
  `token_payload` JSON NULL,
  `last_authorized_at` DATETIME NULL,
  `last_token_refreshed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_third_party_platforms_code` (`platform_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='第三方平台配置';

CREATE TABLE `third_party_store_bindings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `platform_store_id` VARCHAR(128) NOT NULL DEFAULT '',
  `platform_shop_id` VARCHAR(128) NOT NULL DEFAULT '',
  `platform_account_id` VARCHAR(128) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `bind_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_third_party_store_bindings` (`platform_id`, `store_id`, `platform_store_id`),
  CONSTRAINT `fk_tpsb_platform_id` FOREIGN KEY (`platform_id`) REFERENCES `third_party_platforms` (`id`),
  CONSTRAINT `fk_tpsb_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店第三方绑定';

CREATE TABLE `third_party_goods_mappings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `room_type_id` BIGINT UNSIGNED NULL,
  `price_rule_id` BIGINT UNSIGNED NULL,
  `benefit_template_id` BIGINT UNSIGNED NULL,
  `goods_type` VARCHAR(32) NOT NULL DEFAULT 'coupon',
  `platform_goods_id` VARCHAR(128) NOT NULL,
  `platform_sku_id` VARCHAR(128) NOT NULL DEFAULT '',
  `goods_title` VARCHAR(255) NOT NULL DEFAULT '',
  `deduct_minutes` INT NOT NULL DEFAULT 0,
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `market_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `rule_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_third_party_goods_mappings` (`platform_id`, `platform_goods_id`, `platform_sku_id`),
  CONSTRAINT `fk_tpgm_platform_id` FOREIGN KEY (`platform_id`) REFERENCES `third_party_platforms` (`id`),
  CONSTRAINT `fk_tpgm_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_tpgm_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`),
  CONSTRAINT `fk_tpgm_price_rule_id` FOREIGN KEY (`price_rule_id`) REFERENCES `price_rules` (`id`),
  CONSTRAINT `fk_tpgm_benefit_template_id` FOREIGN KEY (`benefit_template_id`) REFERENCES `benefit_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='第三方商品映射';

CREATE TABLE `third_party_coupon_codes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_id` BIGINT UNSIGNED NOT NULL,
  `goods_mapping_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `platform_order_no` VARCHAR(128) NOT NULL DEFAULT '',
  `platform_coupon_id` VARCHAR(128) NOT NULL DEFAULT '',
  `encrypted_code` VARCHAR(512) NOT NULL DEFAULT '',
  `verify_token` VARCHAR(128) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'prepared',
  `precheck_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `coupon_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `merchant_ticket_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `start_at` DATETIME NULL,
  `expire_at` DATETIME NULL,
  `verified_at` DATETIME NULL,
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_third_party_coupon_codes_platform_coupon` (`platform_id`, `platform_coupon_id`),
  KEY `idx_third_party_coupon_codes_order_id` (`order_id`),
  CONSTRAINT `fk_tpcc_platform_id` FOREIGN KEY (`platform_id`) REFERENCES `third_party_platforms` (`id`),
  CONSTRAINT `fk_tpcc_goods_mapping_id` FOREIGN KEY (`goods_mapping_id`) REFERENCES `third_party_goods_mappings` (`id`),
  CONSTRAINT `fk_tpcc_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_tpcc_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='第三方券码与核销凭证';

CREATE TABLE `third_party_verification_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_id` BIGINT UNSIGNED NOT NULL,
  `third_party_coupon_code_id` BIGINT UNSIGNED NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `action_code` VARCHAR(64) NOT NULL DEFAULT 'precheck',
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `error_code` VARCHAR(64) NOT NULL DEFAULT '',
  `error_message` VARCHAR(255) NOT NULL DEFAULT '',
  `log_id` VARCHAR(128) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_third_party_verification_logs_coupon_id` (`third_party_coupon_code_id`),
  KEY `idx_third_party_verification_logs_order_id` (`order_id`),
  CONSTRAINT `fk_tpvl_platform_id` FOREIGN KEY (`platform_id`) REFERENCES `third_party_platforms` (`id`),
  CONSTRAINT `fk_tpvl_coupon_id` FOREIGN KEY (`third_party_coupon_code_id`) REFERENCES `third_party_coupon_codes` (`id`),
  CONSTRAINT `fk_tpvl_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_tpvl_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='第三方验券日志';

CREATE TABLE `third_party_sync_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform_id` BIGINT UNSIGNED NOT NULL,
  `sync_object_type` VARCHAR(32) NOT NULL,
  `sync_object_id` BIGINT UNSIGNED NULL,
  `sync_direction` VARCHAR(16) NOT NULL DEFAULT 'in',
  `action_code` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `error_message` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_third_party_sync_logs_platform_id` (`platform_id`, `sync_object_type`, `sync_object_id`),
  CONSTRAINT `fk_tpsl_platform_id` FOREIGN KEY (`platform_id`) REFERENCES `third_party_platforms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='第三方同步日志';

-- =====================================================================
-- 八、设备 / 场景 / 保洁
-- =====================================================================

CREATE TABLE `devices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_no` VARCHAR(64) NOT NULL,
  `device_sn` VARCHAR(64) NOT NULL,
  `device_name` VARCHAR(128) NOT NULL,
  `device_type` VARCHAR(32) NOT NULL,
  `protocol_type` VARCHAR(32) NOT NULL DEFAULT 'mqtt',
  `vendor_code` VARCHAR(64) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `online_status` VARCHAR(32) NOT NULL DEFAULT 'offline',
  `store_id` BIGINT UNSIGNED NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `last_online_at` DATETIME NULL,
  `last_offline_at` DATETIME NULL,
  `firmware_version` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_source_system` VARCHAR(32) NOT NULL DEFAULT '',
  `legacy_table` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(64) NOT NULL DEFAULT '',
  `legacy_code` VARCHAR(64) NOT NULL DEFAULT '',
  `config_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_devices_no` (`device_no`),
  UNIQUE KEY `uk_devices_sn` (`device_sn`),
  KEY `idx_devices_store_room` (`store_id`, `room_id`),
  CONSTRAINT `fk_devices_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_devices_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备资产台账';

CREATE TABLE `device_bindings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `bind_type` VARCHAR(32) NOT NULL DEFAULT 'room',
  `store_id` BIGINT UNSIGNED NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `scene_code` VARCHAR(64) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `bound_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `unbound_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_device_bindings_device_id` (`device_id`),
  CONSTRAINT `fk_device_bindings_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`),
  CONSTRAINT `fk_device_bindings_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_device_bindings_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备绑定关系';

CREATE TABLE `device_status_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `online_status` VARCHAR(32) NOT NULL DEFAULT 'offline',
  `power_status` VARCHAR(32) NOT NULL DEFAULT 'unknown',
  `fault_status` VARCHAR(32) NOT NULL DEFAULT 'normal',
  `temperature_value` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `signal_value` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `payload` JSON NULL,
  `snapshot_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_device_status_snapshots_device_id` (`device_id`, `snapshot_at`),
  CONSTRAINT `fk_device_status_snapshots_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备状态快照';

CREATE TABLE `device_commands` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `command_no` VARCHAR(64) NOT NULL,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `scene_execution_id` BIGINT UNSIGNED NULL,
  `command_code` VARCHAR(64) NOT NULL,
  `command_name` VARCHAR(128) NOT NULL DEFAULT '',
  `direction` VARCHAR(16) NOT NULL DEFAULT 'downstream',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `retry_count` INT NOT NULL DEFAULT 0,
  `request_payload` JSON NULL,
  `sent_at` DATETIME NULL,
  `acked_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `failed_reason` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_device_commands_no` (`command_no`),
  KEY `idx_device_commands_device_id` (`device_id`, `created_at`),
  KEY `idx_device_commands_order_id` (`order_id`),
  CONSTRAINT `fk_device_commands_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`),
  CONSTRAINT `fk_device_commands_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_device_commands_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_device_commands_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备指令';

CREATE TABLE `device_command_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_command_id` BIGINT UNSIGNED NOT NULL,
  `log_type` VARCHAR(32) NOT NULL DEFAULT 'request',
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `payload` JSON NULL,
  `message` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_device_command_logs_command_id` (`device_command_id`),
  CONSTRAINT `fk_device_command_logs_command_id` FOREIGN KEY (`device_command_id`) REFERENCES `device_commands` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备指令日志';

CREATE TABLE `device_receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_command_id` BIGINT UNSIGNED NOT NULL,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `receipt_code` VARCHAR(64) NOT NULL DEFAULT '',
  `receipt_status` VARCHAR(32) NOT NULL DEFAULT 'received',
  `payload` JSON NULL,
  `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_device_receipts_command_id` (`device_command_id`),
  CONSTRAINT `fk_device_receipts_command_id` FOREIGN KEY (`device_command_id`) REFERENCES `device_commands` (`id`),
  CONSTRAINT `fk_device_receipts_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备回执';

CREATE TABLE `device_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `log_level` VARCHAR(16) NOT NULL DEFAULT 'info',
  `direction` VARCHAR(16) NOT NULL DEFAULT 'upstream',
  `topic` VARCHAR(255) NOT NULL DEFAULT '',
  `payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_device_logs_device_id` (`device_id`, `created_at`),
  CONSTRAINT `fk_device_logs_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备原始日志';

CREATE TABLE `device_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `alert_code` VARCHAR(64) NOT NULL,
  `alert_name` VARCHAR(128) NOT NULL DEFAULT '',
  `severity` VARCHAR(16) NOT NULL DEFAULT 'medium',
  `status` VARCHAR(32) NOT NULL DEFAULT 'open',
  `summary` VARCHAR(255) NOT NULL DEFAULT '',
  `detail_payload` JSON NULL,
  `triggered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_device_alerts_device_id` (`device_id`, `status`),
  CONSTRAINT `fk_device_alerts_device_id` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`),
  CONSTRAINT `fk_device_alerts_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_device_alerts_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='设备告警';

CREATE TABLE `scene_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scene_code` VARCHAR(64) NOT NULL,
  `scene_name` VARCHAR(128) NOT NULL,
  `scene_type` VARCHAR(32) NOT NULL DEFAULT 'device_action',
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `trigger_type` VARCHAR(32) NOT NULL DEFAULT 'manual',
  `config_payload` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scene_templates_code` (`scene_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='场景模板';

CREATE TABLE `scene_executions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `execution_no` VARCHAR(64) NOT NULL,
  `scene_template_id` BIGINT UNSIGNED NOT NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `trigger_source_type` VARCHAR(32) NOT NULL DEFAULT '',
  `trigger_source_id` BIGINT UNSIGNED NULL,
  `request_payload` JSON NULL,
  `result_payload` JSON NULL,
  `started_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scene_executions_no` (`execution_no`),
  KEY `idx_scene_executions_scene_id` (`scene_template_id`),
  CONSTRAINT `fk_scene_executions_scene_id` FOREIGN KEY (`scene_template_id`) REFERENCES `scene_templates` (`id`),
  CONSTRAINT `fk_scene_executions_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_scene_executions_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_scene_executions_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='场景执行记录';

CREATE TABLE `cleaning_tasks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_no` VARCHAR(64) NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `assigned_merchant_user_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `priority` VARCHAR(16) NOT NULL DEFAULT 'normal',
  `task_type` VARCHAR(32) NOT NULL DEFAULT 'after_order',
  `planned_start_at` DATETIME NULL,
  `planned_end_at` DATETIME NULL,
  `started_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `checklist_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cleaning_tasks_no` (`task_no`),
  KEY `idx_cleaning_tasks_store_status` (`store_id`, `status`),
  CONSTRAINT `fk_cleaning_tasks_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_cleaning_tasks_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_cleaning_tasks_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_cleaning_tasks_assigned_user_id` FOREIGN KEY (`assigned_merchant_user_id`) REFERENCES `merchant_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='保洁任务';

CREATE TABLE `cleaning_task_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cleaning_task_id` BIGINT UNSIGNED NOT NULL,
  `action_code` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `operator_id` BIGINT UNSIGNED NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cleaning_task_logs_task_id` (`cleaning_task_id`),
  CONSTRAINT `fk_cleaning_task_logs_task_id` FOREIGN KEY (`cleaning_task_id`) REFERENCES `cleaning_tasks` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='保洁任务日志';

-- =====================================================================
-- 九、内容 / 通知 / 数据分析 / 系统配置 / 审计
-- =====================================================================

CREATE TABLE `content_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `content_code` VARCHAR(64) NOT NULL,
  `content_type` VARCHAR(32) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `sub_title` VARCHAR(255) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `publish_scope` VARCHAR(32) NOT NULL DEFAULT 'all',
  `publish_scope_payload` JSON NULL,
  `cover_url` VARCHAR(255) NOT NULL DEFAULT '',
  `content_body` LONGTEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `start_at` DATETIME NULL,
  `end_at` DATETIME NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `published_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_content_items_code` (`content_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容运营项，承载Banner/公告/FAQ/活动';

CREATE TABLE `content_operation_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `content_item_id` BIGINT UNSIGNED NOT NULL,
  `action_code` VARCHAR(64) NOT NULL,
  `operator_id` BIGINT UNSIGNED NULL,
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_content_operation_logs_item_id` (`content_item_id`),
  CONSTRAINT `fk_content_operation_logs_item_id` FOREIGN KEY (`content_item_id`) REFERENCES `content_items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容操作日志';

CREATE TABLE `message_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_code` VARCHAR(64) NOT NULL,
  `template_name` VARCHAR(128) NOT NULL,
  `channel` VARCHAR(32) NOT NULL DEFAULT 'wechat',
  `scene_code` VARCHAR(64) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `title_template` VARCHAR(255) NOT NULL DEFAULT '',
  `body_template` TEXT NULL,
  `config_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_message_templates_code` (`template_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='消息模板';

CREATE TABLE `notification_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `notice_no` VARCHAR(64) NOT NULL,
  `template_id` BIGINT UNSIGNED NULL,
  `receiver_type` VARCHAR(32) NOT NULL,
  `receiver_id` BIGINT UNSIGNED NOT NULL,
  `channel` VARCHAR(32) NOT NULL DEFAULT 'wechat',
  `scene_code` VARCHAR(64) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `title` VARCHAR(255) NOT NULL DEFAULT '',
  `body` TEXT NULL,
  `payload` JSON NULL,
  `sent_at` DATETIME NULL,
  `read_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_notification_records_no` (`notice_no`),
  KEY `idx_notification_records_receiver` (`receiver_type`, `receiver_id`, `status`),
  CONSTRAINT `fk_notification_records_template_id` FOREIGN KEY (`template_id`) REFERENCES `message_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='消息通知记录';

CREATE TABLE `daily_metric_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biz_date` DATE NOT NULL,
  `scope_type` VARCHAR(32) NOT NULL,
  `scope_id` BIGINT UNSIGNED NULL,
  `metric_code` VARCHAR(64) NOT NULL,
  `metric_name` VARCHAR(128) NOT NULL,
  `metric_value` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  `metric_unit` VARCHAR(16) NOT NULL DEFAULT '',
  `source_version` VARCHAR(64) NOT NULL DEFAULT '',
  `snapshot_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_daily_metric_snapshots` (`biz_date`, `scope_type`, `scope_id`, `metric_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一指标快照';

CREATE TABLE `store_daily_metrics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biz_date` DATE NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `franchisee_id` BIGINT UNSIGNED NULL,
  `order_count` INT NOT NULL DEFAULT 0,
  `paid_order_count` INT NOT NULL DEFAULT 0,
  `revenue_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `refund_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet_income_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `coupon_deduct_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `third_party_coupon_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `online_device_count` INT NOT NULL DEFAULT 0,
  `offline_device_count` INT NOT NULL DEFAULT 0,
  `room_utilization_rate` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  `cleaning_task_count` INT NOT NULL DEFAULT 0,
  `cleaning_finished_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_store_daily_metrics` (`biz_date`, `store_id`),
  CONSTRAINT `fk_store_daily_metrics_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_store_daily_metrics_franchisee_id` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店日报';

CREATE TABLE `room_daily_metrics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biz_date` DATE NOT NULL,
  `store_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `order_count` INT NOT NULL DEFAULT 0,
  `usage_minutes` INT NOT NULL DEFAULT 0,
  `booked_minutes` INT NOT NULL DEFAULT 0,
  `cleaning_minutes` INT NOT NULL DEFAULT 0,
  `utilization_rate` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_daily_metrics` (`biz_date`, `room_id`),
  CONSTRAINT `fk_room_daily_metrics_store_id` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `fk_room_daily_metrics_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='房间日报';

CREATE TABLE `alert_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rule_code` VARCHAR(64) NOT NULL,
  `rule_name` VARCHAR(128) NOT NULL,
  `rule_type` VARCHAR(32) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `scope_type` VARCHAR(32) NOT NULL DEFAULT 'global',
  `scope_id` BIGINT UNSIGNED NULL,
  `threshold_payload` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_alert_rules_code` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预警规则';

CREATE TABLE `alert_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alert_rule_id` BIGINT UNSIGNED NULL,
  `scope_type` VARCHAR(32) NOT NULL,
  `scope_id` BIGINT UNSIGNED NULL,
  `event_code` VARCHAR(64) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `severity` VARCHAR(16) NOT NULL DEFAULT 'medium',
  `status` VARCHAR(32) NOT NULL DEFAULT 'open',
  `summary` VARCHAR(255) NOT NULL DEFAULT '',
  `detail_payload` JSON NULL,
  `triggered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_alert_events_rule_id` (`alert_rule_id`, `status`),
  CONSTRAINT `fk_alert_events_rule_id` FOREIGN KEY (`alert_rule_id`) REFERENCES `alert_rules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='预警事件';

CREATE TABLE `system_config_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `config_group` VARCHAR(64) NOT NULL,
  `config_key` VARCHAR(128) NOT NULL,
  `config_name` VARCHAR(128) NOT NULL,
  `value_type` VARCHAR(32) NOT NULL DEFAULT 'string',
  `config_value` JSON NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `publish_status` VARCHAR(32) NOT NULL DEFAULT 'published',
  `scope_type` VARCHAR(32) NOT NULL DEFAULT 'global',
  `scope_id` BIGINT UNSIGNED NULL,
  `version_no` INT NOT NULL DEFAULT 1,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_config_entries` (`config_group`, `config_key`, `scope_type`, `scope_id`, `version_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统配置中心';

CREATE TABLE `config_change_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `config_entry_id` BIGINT UNSIGNED NOT NULL,
  `change_type` VARCHAR(32) NOT NULL DEFAULT 'update',
  `operator_type` VARCHAR(32) NOT NULL DEFAULT '',
  `operator_id` BIGINT UNSIGNED NULL,
  `before_value` JSON NULL,
  `after_value` JSON NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_config_change_logs_entry_id` (`config_entry_id`),
  CONSTRAINT `fk_config_change_logs_entry_id` FOREIGN KEY (`config_entry_id`) REFERENCES `system_config_entries` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='配置变更日志';

CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `log_no` VARCHAR(64) NOT NULL,
  `actor_type` VARCHAR(32) NOT NULL,
  `actor_id` BIGINT UNSIGNED NULL,
  `module_code` VARCHAR(64) NOT NULL,
  `action_code` VARCHAR(64) NOT NULL,
  `target_type` VARCHAR(32) NOT NULL DEFAULT '',
  `target_id` BIGINT UNSIGNED NULL,
  `trace_id` VARCHAR(128) NOT NULL DEFAULT '',
  `request_method` VARCHAR(16) NOT NULL DEFAULT '',
  `request_path` VARCHAR(255) NOT NULL DEFAULT '',
  `request_payload` JSON NULL,
  `response_payload` JSON NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'success',
  `ip` VARCHAR(64) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_audit_logs_no` (`log_no`),
  KEY `idx_audit_logs_actor` (`actor_type`, `actor_id`, `created_at`),
  KEY `idx_audit_logs_target` (`target_type`, `target_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一审计日志';

CREATE TABLE `idempotency_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idempotency_key` VARCHAR(128) NOT NULL,
  `scene_code` VARCHAR(64) NOT NULL,
  `request_hash` VARCHAR(128) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'processing',
  `result_payload` JSON NULL,
  `expired_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_idempotency_records_key` (`idempotency_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='幂等记录';

-- =====================================================================
-- 十、旧系统迁移支撑层
-- 说明：
-- 1. 不建议直接把旧库全量字段搬进新库主表
-- 2. 建议 ETL 时按“旧表 -> 暂存 -> 标准化新表 -> 回写映射表”执行
-- 3. 本层专门记录迁移批次、行级映射、异常、对账结果
-- =====================================================================

CREATE TABLE `legacy_migration_batches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `batch_no` VARCHAR(64) NOT NULL,
  `source_system` VARCHAR(32) NOT NULL DEFAULT 'super_eggshell',
  `batch_name` VARCHAR(128) NOT NULL,
  `migration_scope` VARCHAR(64) NOT NULL DEFAULT 'full',
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `started_at` DATETIME NULL,
  `finished_at` DATETIME NULL,
  `source_snapshot_ref` VARCHAR(255) NOT NULL DEFAULT '',
  `summary_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_migration_batches_no` (`batch_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='迁移批次';

CREATE TABLE `legacy_table_registry` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_system` VARCHAR(32) NOT NULL DEFAULT 'super_eggshell',
  `legacy_table` VARCHAR(128) NOT NULL,
  `module_code` VARCHAR(64) NOT NULL DEFAULT '',
  `target_table` VARCHAR(128) NOT NULL,
  `migration_order` INT NOT NULL DEFAULT 0,
  `pk_field` VARCHAR(64) NOT NULL DEFAULT 'id',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_table_registry` (`source_system`, `legacy_table`, `target_table`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='旧表注册与目标映射';

CREATE TABLE `legacy_row_mappings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration_batch_id` BIGINT UNSIGNED NOT NULL,
  `source_system` VARCHAR(32) NOT NULL DEFAULT 'super_eggshell',
  `legacy_table` VARCHAR(128) NOT NULL,
  `legacy_pk` VARCHAR(128) NOT NULL,
  `legacy_code` VARCHAR(128) NOT NULL DEFAULT '',
  `target_table` VARCHAR(128) NOT NULL,
  `target_pk` BIGINT UNSIGNED NULL,
  `target_code` VARCHAR(128) NOT NULL DEFAULT '',
  `migration_status` VARCHAR(32) NOT NULL DEFAULT 'mapped',
  `checksum_value` VARCHAR(128) NOT NULL DEFAULT '',
  `source_snapshot` JSON NULL,
  `transform_snapshot` JSON NULL,
  `error_message` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_row_mappings_source` (`source_system`, `legacy_table`, `legacy_pk`, `target_table`),
  KEY `idx_legacy_row_mappings_batch_id` (`migration_batch_id`, `migration_status`),
  CONSTRAINT `fk_legacy_row_mappings_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='旧行到新行映射';

CREATE TABLE `legacy_relation_maps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration_batch_id` BIGINT UNSIGNED NOT NULL,
  `relation_code` VARCHAR(64) NOT NULL,
  `left_legacy_table` VARCHAR(128) NOT NULL,
  `left_legacy_pk` VARCHAR(128) NOT NULL,
  `right_legacy_table` VARCHAR(128) NOT NULL,
  `right_legacy_pk` VARCHAR(128) NOT NULL,
  `left_target_table` VARCHAR(128) NOT NULL DEFAULT '',
  `left_target_pk` BIGINT UNSIGNED NULL,
  `right_target_table` VARCHAR(128) NOT NULL DEFAULT '',
  `right_target_pk` BIGINT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'created',
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_legacy_relation_maps_batch_id` (`migration_batch_id`, `relation_code`),
  CONSTRAINT `fk_legacy_relation_maps_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='旧关系映射';

CREATE TABLE `legacy_reconciliation_issues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration_batch_id` BIGINT UNSIGNED NOT NULL,
  `issue_type` VARCHAR(64) NOT NULL,
  `severity` VARCHAR(16) NOT NULL DEFAULT 'medium',
  `legacy_table` VARCHAR(128) NOT NULL DEFAULT '',
  `legacy_pk` VARCHAR(128) NOT NULL DEFAULT '',
  `target_table` VARCHAR(128) NOT NULL DEFAULT '',
  `target_pk` BIGINT UNSIGNED NULL,
  `issue_summary` VARCHAR(255) NOT NULL,
  `issue_detail` JSON NULL,
  `resolved_status` VARCHAR(32) NOT NULL DEFAULT 'open',
  `resolved_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_legacy_reconciliation_issues_batch_id` (`migration_batch_id`, `resolved_status`),
  CONSTRAINT `fk_legacy_reconciliation_issues_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='迁移/对账异常';

CREATE TABLE `legacy_cutover_checkpoints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration_batch_id` BIGINT UNSIGNED NOT NULL,
  `checkpoint_code` VARCHAR(64) NOT NULL,
  `checkpoint_name` VARCHAR(128) NOT NULL,
  `scope_type` VARCHAR(32) NOT NULL DEFAULT 'global',
  `scope_id` BIGINT UNSIGNED NULL,
  `expected_value` DECIMAL(18,4) NULL,
  `actual_value` DECIMAL(18,4) NULL,
  `comparison_result` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `detail_payload` JSON NULL,
  `checked_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_legacy_cutover_checkpoints_batch_id` (`migration_batch_id`, `checkpoint_code`),
  CONSTRAINT `fk_legacy_cutover_checkpoints_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='迁移切换校验点';

-- =====================================================================
-- 十一、迁移建议（SQL 文件内注释版）
--
-- 推荐迁移顺序：
-- 1. franchisees -> stores -> room_types -> rooms -> devices
-- 2. users -> member_profiles -> user_auth_identities
-- 3. benefit_templates / recharge_products / marketing_campaigns
-- 4. member_benefits / points_accounts / wallet_accounts
-- 5. reservations -> reservation_slots -> orders -> order_items / logs
-- 6. payment_orders -> payment_transactions -> refund_orders / refund_transactions
-- 7. settlement_snapshots -> settlement_entries -> withdraw_requests
-- 8. third_party_* / device_* / cleaning_* / analytics / content / config
--
-- 每个模块迁移时都建议执行：
-- A. 建 batch
-- B. 写 legacy_row_mappings
-- C. 做数量对账
-- D. 做金额对账
-- E. 做状态对账
-- F. 记录 legacy_reconciliation_issues
--
-- 特别说明：
-- - 旧系统如存在 hy_order_game / hy_order_recharge / hy_order_card / hy_member_card
--   等“同一业务多表并行”的情况，建议统一映射到 orders / member_benefits /
--   benefit_orders / wallet_transactions 等标准结构，不要把旧结构复制进新库。
-- - 旧系统团购券数据建议优先落 third_party_goods_mappings /
--   third_party_coupon_codes / third_party_verification_logs。
-- - 旧系统余额、加盟商余额、门店提现建议优先回放为 wallet_transactions /
--   settlement_entries / withdraw_requests，而不是只回填余额结果值。
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 1;
