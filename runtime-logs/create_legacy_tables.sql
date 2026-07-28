SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `legacy_migration_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_no` varchar(64) NOT NULL,
  `source_system` varchar(24) NOT NULL,
  `batch_name` varchar(255) NOT NULL,
  `migration_scope` varchar(64) DEFAULT 'full',
  `status` varchar(32) DEFAULT 'prepared',
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `source_snapshot_ref` varchar(255) DEFAULT NULL,
  `summary_payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_migration_batches_no` (`batch_no`),
  KEY `idx_legacy_migration_batches_source_status` (`source_system`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legacy_table_registry` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_system` varchar(24) NOT NULL,
  `legacy_table` varchar(64) NOT NULL,
  `module_code` varchar(64) NOT NULL,
  `target_table` varchar(64) NOT NULL,
  `migration_order` int unsigned NOT NULL DEFAULT 0,
  `pk_field` varchar(64) DEFAULT 'id',
  `remark` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_table_registry` (`source_system`,`legacy_table`,`target_table`),
  KEY `idx_legacy_table_registry_module_order` (`module_code`,`migration_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legacy_row_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `migration_batch_id` bigint unsigned NOT NULL,
  `source_system` varchar(24) NOT NULL,
  `legacy_table` varchar(64) NOT NULL,
  `legacy_pk` varchar(96) NOT NULL,
  `legacy_code` varchar(96) DEFAULT NULL,
  `target_table` varchar(64) NOT NULL,
  `target_pk` varchar(96) DEFAULT NULL,
  `target_code` varchar(96) DEFAULT NULL,
  `migration_status` varchar(32) DEFAULT 'mapped',
  `source_snapshot` json DEFAULT NULL,
  `transform_snapshot` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_row_mappings_source` (`source_system`,`legacy_table`,`legacy_pk`,`target_table`),
  KEY `idx_legacy_row_mappings_batch_status` (`migration_batch_id`,`migration_status`),
  CONSTRAINT `fk_legacy_row_mappings_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legacy_relation_maps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `migration_batch_id` bigint unsigned NOT NULL,
  `relation_code` varchar(64) NOT NULL,
  `left_legacy_table` varchar(64) NOT NULL,
  `left_legacy_pk` varchar(96) NOT NULL,
  `right_legacy_table` varchar(64) NOT NULL,
  `right_legacy_pk` varchar(96) NOT NULL,
  `target_table` varchar(64) DEFAULT NULL,
  `target_pk` varchar(96) DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legacy_relation_maps_batch_code` (`migration_batch_id`,`relation_code`),
  CONSTRAINT `fk_legacy_relation_maps_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legacy_reconciliation_issues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `migration_batch_id` bigint unsigned NOT NULL,
  `issue_type` varchar(64) NOT NULL,
  `severity` varchar(16) DEFAULT 'medium',
  `legacy_table` varchar(64) NOT NULL,
  `legacy_pk` varchar(96) DEFAULT NULL,
  `target_table` varchar(64) DEFAULT NULL,
  `target_pk` varchar(96) DEFAULT NULL,
  `issue_summary` varchar(255) NOT NULL,
  `issue_detail` json DEFAULT NULL,
  `resolved_status` varchar(32) DEFAULT 'open',
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolution_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legacy_reconciliation_issues_batch_status` (`migration_batch_id`,`resolved_status`),
  KEY `idx_legacy_reconciliation_issues_legacy_ref` (`legacy_table`,`legacy_pk`),
  CONSTRAINT `fk_legacy_reconciliation_issues_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legacy_cutover_checkpoints` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `migration_batch_id` bigint unsigned NOT NULL,
  `checkpoint_code` varchar(64) NOT NULL,
  `checkpoint_name` varchar(255) NOT NULL,
  `scope_type` varchar(32) DEFAULT 'global',
  `expected_value` decimal(18,4) DEFAULT NULL,
  `actual_value` decimal(18,4) DEFAULT NULL,
  `comparison_result` varchar(32) DEFAULT 'pending',
  `detail_payload` json DEFAULT NULL,
  `checked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legacy_cutover_checkpoints_batch_code` (`migration_batch_id`,`checkpoint_code`),
  KEY `idx_legacy_cutover_checkpoints_batch_code` (`migration_batch_id`,`checkpoint_code`),
  CONSTRAINT `fk_legacy_cutover_checkpoints_batch_id` FOREIGN KEY (`migration_batch_id`) REFERENCES `legacy_migration_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
