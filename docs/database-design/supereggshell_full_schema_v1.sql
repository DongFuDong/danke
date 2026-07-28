-- =====================================================================
-- SuperEggshell (超级蛋壳) - 完整数据库建表脚本
-- 数据库: MySQL 8.0+ / InnoDB
-- 字符集: utf8mb4 / utf8mb4_unicode_ci
--
-- 业务域:
--   1. 用户域 (users, auth, sessions)
--   2. 商家/加盟商域 (franchisees, merchant_users, stores)
--   3. 空间/房间域 (room_types, rooms)
--   4. 设备IoT域 (devices, commands, alerts)
--   5. 订单交易域 (orders, reservations, payments, refunds)
--   6. 钱包/资金域 (wallets, wallet_transactions, settlements)
--   7. 营销会员域 (member_levels, member_profiles, points, coupons)
--   8. 营销引擎域 (discounts, coupons_template)
--   9. 审计日志域 (operation_logs, login_logs)
--   10. 风控域 (risk_rules, risk_events)
-- =====================================================================

SET NAMES utf8mb4;
SET collation_connection = 'utf8mb4_unicode_ci';
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================================
-- 1. 用户域
-- =====================================================================

-- ---------------------------------------------------------------
-- 1.1 用户主表
-- 核心用户信息，支持手机号登录 + 微信授权
-- ---------------------------------------------------------------
CREATE TABLE `users` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `phone`               varchar(20)     NOT NULL DEFAULT '' COMMENT '手机号(唯一登录标识)',
    `nickname`            varchar(64)     NOT NULL DEFAULT '' COMMENT '昵称',
    `avatar`              varchar(512)    NOT NULL DEFAULT '' COMMENT '头像URL',
    `gender`              tinyint unsigned NOT NULL DEFAULT 0 COMMENT '性别: 0未知 1男 2女',
    `status`              tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0禁用 1正常 2已注销(请求删除)',
    `kyc_status`          tinyint unsigned NOT NULL DEFAULT 0 COMMENT '实名状态: 0未认证 1审核中 2已通过 3已驳回',
    `kyc_rejected_reason` varchar(255)    NOT NULL DEFAULT '' COMMENT '实名驳回原因',
    `legacy_member_id`    bigint unsigned DEFAULT NULL COMMENT '旧系统member_id(迁移用)',
    `deleted_at`          timestamp       NULL DEFAULT NULL COMMENT '软删除时间(GDPR合规)',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_phone` (`phone`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_kyc_status` (`kyc_status`),
    KEY `idx_users_legacy_member_id` (`legacy_member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户表 - C端小程序/App用户';

-- ---------------------------------------------------------------
-- 1.2 用户认证身份表
-- 支持多端登录: 微信openid、手机号、Apple ID等
-- ---------------------------------------------------------------
CREATE TABLE `user_auth_identities` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`         bigint unsigned NOT NULL COMMENT '用户ID',
    `identity_type`   varchar(32)    NOT NULL COMMENT '类型: wechat_openid, wechat_unionid, apple, phone',
    `identifier`      varchar(191)   NOT NULL COMMENT '身份标识(openid/phone等)',
    `credential`      text           DEFAULT NULL COMMENT '加密凭证(session_key等,脱敏存储)',
    `verified_at`     timestamp      NULL DEFAULT NULL COMMENT '绑定验证时间',
    `created_at`      timestamp      NULL DEFAULT NULL,
    `updated_at`      timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_auth_type_identifier` (`identity_type`, `identifier`),
    KEY `idx_auth_user_id` (`user_id`),
    CONSTRAINT `fk_auth_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户认证身份表 - 多端登录绑定';

-- ---------------------------------------------------------------
-- 1.3 用户会话表
-- 记录活跃session，用于踢人下线、并发控制
-- ---------------------------------------------------------------
CREATE TABLE `user_sessions` (
    `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`      bigint unsigned NOT NULL COMMENT '用户ID',
    `session_token` varchar(191)  NOT NULL COMMENT 'Session Token(哈希存储)',
    `device_info`  varchar(255)   NOT NULL DEFAULT '' COMMENT '设备指纹/IP/UA摘要',
    `ip_address`   varchar(45)    NOT NULL DEFAULT '' COMMENT 'IP地址(IPv4/IPv6)',
    `expires_at`   timestamp      NOT NULL COMMENT '过期时间',
    `created_at`   timestamp      NULL DEFAULT NULL,
    `updated_at`   timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_session_token` (`session_token`),
    KEY `idx_session_user_id` (`user_id`),
    KEY `idx_session_expires` (`expires_at`),
    CONSTRAINT `fk_session_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户会话表 - 登录态管理';


-- =====================================================================
-- 2. 商家/加盟商域
-- =====================================================================

-- ---------------------------------------------------------------
-- 2.1 加盟商表
-- 平台签约商家主体，可拥有多个门店
-- ---------------------------------------------------------------
CREATE TABLE `franchisees` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `franchisee_no`     varchar(32)     NOT NULL DEFAULT '' COMMENT '加盟商编号(BIZ-xxxxx)',
    `name`              varchar(128)    NOT NULL DEFAULT '' COMMENT '加盟商名称(公司名或个体户名)',
    `contact_name`      varchar(64)     NOT NULL DEFAULT '' COMMENT '联系人姓名',
    `contact_phone`     varchar(20)     NOT NULL DEFAULT '' COMMENT '联系人手机号',
    `license_no`        varchar(64)     NOT NULL DEFAULT '' COMMENT '营业执照编号',
    `commission_rate`   decimal(5,4)    NOT NULL DEFAULT 0.1000 COMMENT '平台抽成比例(如0.10=10%)',
    `settlement_cycle`  tinyint unsigned NOT NULL DEFAULT 1 COMMENT '结算周期: 1日结 2周结 3月结',
    `status`            tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0待审核 1正常 2暂停合作 3终止合作',
    `audit_note`        varchar(500)    NOT NULL DEFAULT '' COMMENT '审核备注',
    `audited_at`        timestamp       NULL DEFAULT NULL COMMENT '审核通过时间',
    `deleted_at`        timestamp       NULL DEFAULT NULL COMMENT '软删除',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_franchisee_no` (`franchisee_no`),
    KEY `idx_franchisee_status` (`status`),
    KEY `idx_franchisee_contact_phone` (`contact_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='加盟商表 - 商家主体';

-- ---------------------------------------------------------------
-- 2.2 加盟商合同表
-- 记录合同版本历史，支持续签、变更
-- ---------------------------------------------------------------
CREATE TABLE `franchisee_contracts` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `franchisee_id`   bigint unsigned NOT NULL COMMENT '加盟商ID',
    `contract_no`     varchar(64)     NOT NULL COMMENT '合同编号',
    `contract_type`   tinyint unsigned NOT NULL DEFAULT 1 COMMENT '合同类型: 1新签 2续签 3变更补充',
    `start_date`      date            NOT NULL COMMENT '合同开始日期',
    `end_date`        date            DEFAULT NULL COMMENT '合同结束日期(NULL为长期)',
    `commission_rate` decimal(5,4)    NOT NULL DEFAULT 0.1000 COMMENT '本合同期抽成比例(覆盖默认)',
    `status`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0草稿 1生效中 2已过期 3已终止',
    `file_url`        varchar(512)    NOT NULL DEFAULT '' COMMENT '合同文件URL(PDF/OSS)',
    `signed_at`       timestamp       NULL DEFAULT NULL COMMENT '签署时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_contract_no` (`contract_no`),
    KEY `idx_contract_franchisee` (`franchisee_id`),
    CONSTRAINT `fk_contract_franchisee` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='加盟商合同表 - 合同版本管理';

-- ---------------------------------------------------------------
-- 2.3 商家操作员表
-- 商家端的登录用户，一个加盟商可有多个操作员
-- ---------------------------------------------------------------
CREATE TABLE `merchant_users` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `franchisee_id`   bigint unsigned NOT NULL COMMENT '归属加盟商',
    `username`        varchar(64)     NOT NULL COMMENT '登录账号',
    `password`        varchar(255)    NOT NULL COMMENT '密码(bcrypt哈希)',
    `real_name`       varchar(64)     NOT NULL DEFAULT '' COMMENT '真实姓名',
    `phone`           varchar(20)     NOT NULL DEFAULT '' COMMENT '手机号',
    `role_code`       varchar(32)     NOT NULL DEFAULT 'staff' COMMENT '角色: owner/admin/staff/readonly',
    `status`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0禁用 1正常',
    `last_login_at`   timestamp       NULL DEFAULT NULL COMMENT '最后登录时间',
    `last_login_ip`   varchar(45)     NOT NULL DEFAULT '' COMMENT '最后登录IP',
    `password_changed_at` timestamp    NULL DEFAULT NULL COMMENT '密码最后修改时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_merchant_username` (`username`),
    KEY `idx_merchant_franchisee` (`franchisee_id`),
    KEY `idx_merchant_status` (`status`),
    CONSTRAINT `fk_merchant_franchisee` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='商家操作员表 - B端商户后台登录用户';

-- ---------------------------------------------------------------
-- 2.4 商家操作员-门店权限范围
-- RBAC: 操作员只能看被授权的门店
-- ---------------------------------------------------------------
CREATE TABLE `merchant_user_store_scopes` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `merchant_user_id` bigint unsigned NOT NULL COMMENT '操作员ID',
    `store_id`        bigint unsigned NOT NULL COMMENT '门店ID',
    `granted_by`      bigint unsigned DEFAULT NULL COMMENT '授权人ID',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_store` (`merchant_user_id`, `store_id`),
    KEY `idx_scope_store` (`store_id`),
    CONSTRAINT `fk_scope_merchant_user` FOREIGN KEY (`merchant_user_id`) REFERENCES `merchant_users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_scope_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='商家操作员门店权限范围表';

-- ---------------------------------------------------------------
-- 2.5 商家钱包表
-- 商家收入账户，用于提现和分账计算
-- ---------------------------------------------------------------
CREATE TABLE `franchisee_wallets` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `franchisee_id`       bigint unsigned NOT NULL COMMENT '加盟商ID',
    `available_balance`   decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '可用余额(元)',
    `frozen_balance`      decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '冻结余额(提现中/争议中)',
    `total_income`        decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '累计总收入',
    `total_withdrawn`     decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '累计已提现',
    `status`              tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0冻结 1正常',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_wallet_franchisee` (`franchisee_id`),
    CONSTRAINT `fk_wallet_franchisee` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='商家钱包表 - 收入与提现账户';


-- =====================================================================
-- 3. 门店域
-- =====================================================================

-- ---------------------------------------------------------------
-- 3.1 门店主表
-- 物理经营场所，归属于某个加盟商
-- ---------------------------------------------------------------
CREATE TABLE `stores` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_no`            varchar(32)     NOT NULL DEFAULT '' COMMENT '门店编号(STO-xxxxx)',
    `franchisee_id`       bigint unsigned NOT NULL COMMENT '归属加盟商',
    `name`                varchar(128)    NOT NULL DEFAULT '' COMMENT '门店名称',
    `province`            varchar(32)     NOT NULL DEFAULT '' COMMENT '省',
    `city`                varchar(32)     NOT NULL DEFAULT '' COMMENT '市',
    `district`            varchar(32)     NOT NULL DEFAULT '' COMMENT '区/县',
    `address`             varchar(255)    NOT NULL DEFAULT '' COMMENT '详细地址',
    `latitude`            decimal(10,7)   DEFAULT NULL COMMENT '纬度',
    `longitude`           decimal(10,7)  DEFAULT NULL COMMENT '经度',
    `phone`               varchar(20)     NOT NULL DEFAULT '' COMMENT '联系电话',
    `cover_image`         varchar(512)    NOT NULL DEFAULT '' COMMENT '封面图片URL',
    `business_type`       tinyint unsigned NOT NULL DEFAULT 1 COMMENT '业态: 1棋牌室 2茶室 3健身房 4洗车 5自习室 99其他',
    `status`              tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0草稿 1营业中 2暂停营业 3永久关闭',
    `opened_at`           date            DEFAULT NULL COMMENT '开业日期',
    `deleted_at`          timestamp       NULL DEFAULT NULL COMMENT '软删除',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_store_no` (`store_no`),
    KEY `idx_store_franchisee` (`franchisee_id`),
    KEY `idx_store_status` (`status`),
    KEY `idx_store_location` (`latitude`, `longitude`),
    KEY `idx_store_business_type` (`business_type`),
    CONSTRAINT `fk_store_franchisee` FOREIGN KEY (`franchisee_id`) REFERENCES `franchisees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='门店表 - 物理经营场所';

-- ---------------------------------------------------------------
-- 3.2 门店详情扩展表
-- 存放非核心但常用的门店属性，避免主表过宽
-- ---------------------------------------------------------------
CREATE TABLE `store_profiles` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`        bigint unsigned NOT NULL COMMENT '门店ID',
    `description`     text            DEFAULT NULL COMMENT '门店简介',
    `notice`          text            DEFAULT NULL COMMENT '到店须知',
    `facility_tags`   json            DEFAULT NULL COMMENT '设施标签(JSON数组: ["WiFi","停车场","空调"])',
    `min_spend`       decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '最低消费(元)',
    `advance_book_min` int unsigned    NOT NULL DEFAULT 30 COMMENT '最少提前预订(分钟)',
    `max_booking_hours` int unsigned   NOT NULL DEFAULT 8 COMMENT '单次最长预订(小时)',
    `cancel_policy`   tinyint unsigned NOT NULL DEFAULT 1 COMMENT '取消政策: 1免费取消 2不可取消 3限时免费',
    `cancel_free_minutes` int unsigned NOT NULL DEFAULT 15 COMMENT '提前N分钟内不可免费取消',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_profile_store` (`store_id`),
    CONSTRAINT `fk_profile_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='门店详情表 - 扩展属性';

-- ---------------------------------------------------------------
-- 3.3 门店图片表
-- 一张门店可有轮播图、环境图等多张图片
-- ---------------------------------------------------------------
CREATE TABLE `store_images` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`    bigint unsigned NOT NULL COMMENT '门店ID',
    `image_url`   varchar(512)    NOT NULL COMMENT '图片URL',
    `image_type`  tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1封面 2环境图 3资质证照',
    `sort_order`  int unsigned    NOT NULL DEFAULT 0 COMMENT '排序(越小越前)',
    `created_at`  timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_image_store` (`store_id`),
    CONSTRAINT `fk_image_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='门店图片表';

-- ---------------------------------------------------------------
-- 3.4 门店营业时段表
-- 支持按星期几配置不同时段，如周末延长营业
-- ---------------------------------------------------------------
CREATE TABLE `store_business_hours` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`    bigint unsigned NOT NULL COMMENT '门店ID',
    `day_of_week` tinyint unsigned NOT NULL COMMENT '星期: 1周一 ... 7周日',
    `open_time`   time            NOT NULL COMMENT '开门时间',
    `close_time`  time            NOT NULL COMMENT '关门时间',
    `is_open`     tinyint unsigned NOT NULL DEFAULT 1 COMMENT '是否营业: 0休息 1营业',
    `created_at`  timestamp      NULL DEFAULT NULL,
    `updated_at`  timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_hours_store_day` (`store_id`, `day_of_week`),
    CONSTRAINT `fk_hours_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='门店营业时段表';


-- =====================================================================
-- 4. 房间/空间域
-- =====================================================================

-- ---------------------------------------------------------------
-- 4.1 房间类型定义表
-- 定义某门店下的房间分类（大包间/小包间/VIP间等），含定价策略
-- ---------------------------------------------------------------
CREATE TABLE `room_types` (
    `id`                    bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`              bigint unsigned NOT NULL COMMENT '所属门店',
    `name`                  varchar(64)     NOT NULL DEFAULT '' COMMENT '类型名称(如"豪华包间")',
    `code`                  varchar(64)     NOT NULL DEFAULT '' COMMENT '唯一编码(store内唯一)',
    `legacy_room_type_id`   bigint unsigned DEFAULT NULL COMMENT '旧系统hy_carport_cate.id',
    `business_type`         tinyint unsigned NOT NULL DEFAULT 1 COMMENT '业态子类',
    `size_type`             tinyint unsigned NOT NULL DEFAULT 0 COMMENT '规模: 0标准 1大 2小 3VIP',
    `base_price`            decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '基础单价(元/小时)',
    `description`           varchar(500)    NOT NULL DEFAULT '' COMMENT '描述说明',
    `sort_order`            int unsigned    NOT NULL DEFAULT 0 COMMENT '排序权重',
    `enabled_flag`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '启用: 0停用 1启用',
    `display_meta`          json            DEFAULT NULL COMMENT '前端展示元数据(图标/颜色等)',
    `deleted_at`            timestamp       NULL DEFAULT NULL COMMENT '软删除',
    `created_at`            timestamp       NULL DEFAULT NULL,
    `updated_at`            timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_room_type_store_code` (`store_id`, `code`),
    KEY `idx_room_type_store` (`store_id`),
    KEY `idx_room_type_enabled` (`enabled_flag`),
    CONSTRAINT `fk_room_type_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间类型定义表 - 含定价和展示配置';

-- ---------------------------------------------------------------
-- 4.2 房间实例表
-- 某个房间类型下的具体物理房间（如"A01豪华包间"）
-- ---------------------------------------------------------------
CREATE TABLE `rooms` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`            bigint unsigned NOT NULL COMMENT '所属门店',
    `room_type_id`        bigint unsigned NOT NULL COMMENT '房间类型ID',
    `name`                varchar(64)     NOT NULL DEFAULT '' COMMENT '房间名称(如"A01")',
    `code`                varchar(64)     NOT NULL DEFAULT '' COMMENT '房间编码(门店内唯一)',
    `legacy_room_id`      bigint unsigned DEFAULT NULL COMMENT '旧系统hy_carport.id',
    `floor_number`        smallint        DEFAULT NULL COMMENT '楼层',
    `area_sqm`            decimal(8,2)    DEFAULT NULL COMMENT '面积(平方米)',
    `max_capacity`        tinyint unsigned NOT NULL DEFAULT 0 COMMENT '最大容纳人数',
    `status`              tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0维护中 1空闲 2使用中 3清洁中',
    `sort_order`          int unsigned    NOT NULL DEFAULT 0 COMMENT '排序权重',
    `amenities`           json            DEFAULT NULL COMMENT '设施清单JSON(["麻将机","空调","WiFi"])',
    `cover_image`         varchar(512)    NOT NULL DEFAULT '' COMMENT '封面图URL',
    `deleted_at`          timestamp       NULL DEFAULT NULL COMMENT '软删除',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_room_store_code` (`store_id`, `code`),
    KEY `idx_room_store` (`store_id`),
    KEY `idx_room_type` (`room_type_id`),
    KEY `idx_room_status` (`status`),
    CONSTRAINT `fk_room_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_room_type` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间实例表 - 具体物理房间';

-- ---------------------------------------------------------------
-- 4.3 房间标签表
-- 房间可打标签用于筛选（如"无烟"、"靠窗"、"带卫生间"）
-- ---------------------------------------------------------------
CREATE TABLE `room_tags` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
    `store_id`    bigint unsigned NOT NULL COMMENT '门店ID',
    `tag_name`    varchar(32)     NOT NULL COMMENT '标签名称',
    `tag_color`   varchar(16)     NOT NULL DEFAULT '#666666' COMMENT '标签颜色(hex)',
    `sort_order`  int unsigned    NOT NULL DEFAULT 0 COMMENT '排序',
    `created_at`  timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tag_store` (`store_id`),
    CONSTRAINT `fk_tag_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间标签定义表';

-- ---------------------------------------------------------------
-- 4.4 房间-标签关联表
-- 多对多关系：一个房间可以有多个标签
-- ---------------------------------------------------------------
CREATE TABLE `room_tag_relations` (
    `id`        bigint unsigned NOT NULL AUTO_INCREMENT,
    `room_id`   bigint unsigned NOT NULL COMMENT '房间ID',
    `tag_id`    bigint unsigned NOT NULL COMMENT '标签ID',
    `created_at` timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_room_tag` (`room_id`, `tag_id`),
    CONSTRAINT `fk_rtr_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rtr_tag` FOREIGN KEY (`tag_id`) REFERENCES `room_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间-标签关联表';

-- ---------------------------------------------------------------
-- 4.5 房间图片表
-- 单个房间的多张图片
-- ---------------------------------------------------------------
CREATE TABLE `room_images` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
    `room_id`     bigint unsigned NOT NULL COMMENT '房间ID',
    `image_url`   varchar(512)    NOT NULL COMMENT '图片URL',
    `sort_order`  int unsigned    NOT NULL DEFAULT 0 COMMENT '排序',
    `created_at`  timestamp      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ri_room` (`room_id`),
    CONSTRAINT `fk_ri_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间图片表';

-- ---------------------------------------------------------------
-- 4.6 房间实时状态快照表
-- 高频更新的房间当前占用状态（从设备心跳同步）
-- 注意：此表数据量大且更新频繁，需考虑定期归档
-- ---------------------------------------------------------------
CREATE TABLE `room_status_projections` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `room_id`             bigint unsigned NOT NULL COMMENT '房间ID',
    `current_order_id`    bigint unsigned DEFAULT NULL COMMENT '当前占用订单ID(无则为NULL=空闲)',
    `current_user_id`     bigint unsigned DEFAULT NULL COMMENT '当前使用用户ID',
    `occupied_since`      datetime        DEFAULT NULL COMMENT '占用起始时间',
    `estimated_end`       datetime        DEFAULT NULL COMMENT '预计结束时间(基于订单)',
    `device_door_status`  tinyint unsigned NOT NULL DEFAULT 0 COMMENT '门状态: 0未知 1关 2开',
    `device_power_status` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '用电状态: 0未知 1断电 2通电',
    `snapshot_at`         datetime        NOT NULL COMMENT '快照时间',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_rsp_room` (`room_id`),
    KEY `idx_rsp_current_order` (`current_order_id`),
    KEY `idx_rsp_snapshot_at` (`snapshot_at`),
    CONSTRAINT `fsp_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='房间状态快照表 - 设备实时同步的占用状态';


-- =====================================================================
-- 5. 设备IoT域
-- =====================================================================

-- ---------------------------------------------------------------
-- 5.1 设备主表
-- 所有IoT设备的注册中心：门禁锁、智能电表、摄像头等
-- ---------------------------------------------------------------
CREATE TABLE `devices` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_sn`           varchar(96)     NOT NULL COMMENT '设备序列号(厂商分配,全局唯一)',
    `store_id`            bigint unsigned NOT NULL COMMENT '归属门店',
    `room_id`             bigint unsigned DEFAULT NULL COMMENT '绑定房间(网关类设备可能不绑房间)',
    `device_type`         varchar(32)     NOT NULL COMMENT '设备类型: door_lock/smart_meter/camera/hub/gateway',
    `device_model`        varchar(64)     NOT NULL DEFAULT '' COMMENT '设备型号',
    `protocol`            varchar(32)     NOT NULL DEFAULT '' COMMENT '通信协议: mqtt/tcp/http/modbus',
    `firmware_version`    varchar(32)     NOT NULL DEFAULT '' COMMENT '固件版本',
    `online_status`       tinyint unsigned NOT NULL DEFAULT 0 COMMENT '在线状态: 0离线 1在线',
    `last_heartbeat_at`   timestamp       NULL DEFAULT NULL COMMENT '最后心跳时间',
    `config_json`         json            DEFAULT NULL COMMENT '设备配置参数(由商家在后台设置)',
    `bind_meta`           json            DEFAULT NULL COMMENT '绑定元数据(如门锁对应的开门密码规则)',
    `legacy_device_id`    bigint unsigned DEFAULT NULL COMMENT '旧系统设备ID(迁移用)',
    `status`              tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0停用 1正常 2故障待修 3报废',
    `installed_at`        timestamp       NULL DEFAULT NULL COMMENT '安装时间',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_device_sn` (`device_sn`),
    KEY `idx_device_store` (`store_id`),
    KEY `idx_device_room` (`room_id`),
    KEY `idx_device_type` (`device_type`),
    KEY `idx_device_online` (`online_status`),
    CONSTRAINT `fk_device_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_device_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备主表 - IoT设备注册中心';

-- ---------------------------------------------------------------
-- 5.2 设备状态变更日志
-- 设备每次状态变化记录一条，用于追踪和分析
-- 数据量极大！建议按月分区或定期归档
-- ---------------------------------------------------------------
CREATE TABLE `device_status_logs` (
    `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_id`     bigint unsigned NOT NULL COMMENT '设备ID',
    `old_status`    tinyint unsigned DEFAULT NULL COMMENT '原状态',
    `new_status`    tinyint unsigned NOT NULL COMMENT '新状态',
    `change_reason` varchar(255)    NOT NULL DEFAULT '' COMMENT '变更原因',
    `extra_data`    json            DEFAULT NULL COMMENT '附加数据(如固件版本变化)',
    `logged_at`     datetime        NOT NULL COMMENT '记录时间',
    `created_at`    timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dsl_device` (`device_id`),
    KEY `idx_dsl_logged_at` (`logged_at`),
    CONSTRAINT `fk_dsl_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备状态日志表 - 全量变更轨迹';

-- ---------------------------------------------------------------
-- 5.3 设备指令下发表
-- 下发给设备的命令队列：开门、重启、查询状态等
-- ---------------------------------------------------------------
CREATE TABLE `device_commands` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_id`       bigint unsigned NOT NULL COMMENT '目标设备',
    `command_type`    varchar(32)     NOT NULL COMMENT '指令类型: open_door/reboot/query/reset_config/timed_task',
    `command_params`  json            NOT NULL COMMENT '指令参数(如开门时长、定时任务cron)',
    `cmd_status`      tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0待发送 1已发送 2执行成功 3执行失败 4超时',
    `priority`        tinyint unsigned NOT NULL DEFAULT 5 COMMENT '优先级: 1最高->9最低',
    `retry_count`     tinyint unsigned NOT NULL DEFAULT 0 COMMENT '重试次数',
    `max_retry`       tinyint unsigned NOT NULL DEFAULT 3 COMMENT '最大重试次数',
    `sent_at`         timestamp       NULL DEFAULT NULL COMMENT '发送时间',
    `executed_at`     timestamp       NULL DEFAULT NULL COMMENT '设备执行确认时间',
    `response_data`   json            DEFAULT NULL COMMENT '设备返回数据',
    `error_message`   varchar(500)    NOT NULL DEFAULT '' COMMENT '错误信息',
    `expire_seconds`  int unsigned    NOT NULL DEFAULT 300 COMMENT '超时秒数(默认5分钟)',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dc_device` (`device_id`),
    KEY `idx_dc_cmd_status` (`cmd_status`),
    KEY `idx_dc_priority_created` (`priority`, `created_at`),
    CONSTRAINT `fk_dc_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备指令表 - 命令下发队列';

-- ---------------------------------------------------------------
-- 5.4 设备指令执行日志
-- 已执行指令的完整记录（包括参数快照），不可修改
-- ---------------------------------------------------------------
CREATE TABLE `device_command_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_id`       bigint unsigned NOT NULL COMMENT '目标设备',
    `command_type`    varchar(32)     NOT NULL COMMENT '指令类型',
    `request_payload` json            DEFAULT NULL COMMENT '请求体快照',
    `response_body`   json            DEFAULT NULL COMMENT '响应体快照',
    `result_code`     smallint        DEFAULT NULL COMMENT '结果码(0成功,非0错误)',
    `latency_ms`      int unsigned    DEFAULT NULL COMMENT '耗时(毫秒)',
    `executed_at`     datetime        NOT NULL COMMENT '执行时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dcl_device` (`device_id`),
    KEY `idx_dcl_executed_at` (`executed_at`),
    CONSTRAINT `fk_dcl_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备指令执行日志';

-- ---------------------------------------------------------------
-- 5.5 设备告警表
-- 设备触发的告警：离线、异常耗电、门未关等
-- ---------------------------------------------------------------
CREATE TABLE `device_alerts` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_id`       bigint unsigned NOT NULL COMMENT '触发设备',
    `alert_type`      varchar(32)     NOT NULL COMMENT '告警类型: offline/high_power/door_open_long/battery_low/fault',
    `severity`        tinyint unsigned NOT NULL DEFAULT 2 COMMENT '严重程度: 1提示 2警告 3严重 4致命',
    `alert_title`     varchar(128)    NOT NULL DEFAULT '' COMMENT '告警标题',
    `alert_detail`    text            DEFAULT NULL COMMENT '告警详情',
    `resolved`        tinyint unsigned NOT NULL DEFAULT 0 COMMENT '是否处理: 0未处理 1已处理 2忽略',
    `resolved_by`     bigint unsigned DEFAULT NULL COMMENT '处理人ID',
    `resolved_at`     timestamp       NULL DEFAULT NULL COMMENT '处理时间',
    `resolve_note`    varchar(500)    NOT NULL DEFAULT '' COMMENT '处理备注',
    `trigger_data`    json            DEFAULT NULL COMMENT '触发时的原始数据快照',
    `triggered_at`    datetime        NOT NULL COMMENT '触发时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_alert_device` (`device_id`),
    KEY `idx_alert_resolved` (`resolved`),
    KEY `idx_alert_severity` (`severity`),
    KEY `idx_alert_triggered` (`triggered_at`),
    CONSTRAINT `fk_alert_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备告警表';

-- ---------------------------------------------------------------
-- 5.6 设备-房间绑定表
-- 明确设备与房间的绑定关系及角色
-- ---------------------------------------------------------------
CREATE TABLE `device_binds` (
    `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
    `device_id`     bigint unsigned NOT NULL COMMENT '设备ID',
    `room_id`       bigint unsigned NOT NULL COMMENT '房间ID',
    `bind_role`     varchar(32)     NOT NULL DEFAULT 'primary' COMMENT '绑定角色: primary(主控) secondary(辅助)',
    `bind_meta`     json            DEFAULT NULL COMMENT '绑定元数据(如门禁对应的开门方式)',
    `bound_at`      timestamp       NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '绑定时间',
    `unbound_at`    timestamp       NULL DEFAULT NULL COMMENT '解绑时间',
    `created_at`    timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_db_device_role` (`device_id`, `room_id`, `bind_role`),
    KEY `idx_db_room` (`room_id`),
    CONSTRAINT `fk_db_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_db_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='设备-房间绑定表';


-- =====================================================================
-- 6. 预订/排期域（防超卖核心）
-- =====================================================================

-- ---------------------------------------------------------------
-- 6.1 预订时段锁定表 ⭐ 核心防超卖表 ⭐
-- 每条记录代表"某个房间在某时间段已被锁定"
-- 并发下单时必须在此表上做 INSERT ... FOR UPDATE 或 SELECT ... FOR UPDATE
-- ---------------------------------------------------------------
CREATE TABLE `reservations` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `reservation_no`    varchar(48)     NOT NULL COMMENT '预订号(RSV-时间戳随机)',
    `order_id`           bigint unsigned NOT NULL COMMENT '关联订单',
    `room_id`           bigint unsigned NOT NULL COMMENT '预订房间',
    `user_id`           bigint unsigned NOT NULL COMMENT '预订用户',
    `store_id`          bigint unsigned NOT NULL COMMENT '门店ID(冗余,加速查询)',
    `reserved_start`    datetime        NOT NULL COMMENT '预订开始时间',
    `reserved_end`      datetime        NOT NULL COMMENT '预订结束时间',
    `duration_minutes`  int unsigned    NOT NULL COMMENT '预订时长(分钟)',
    `reservation_status`tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0待确认 1已确认(支付后) 2进行中(进门后) 3已完成 4已取消(退订)',
    `price_per_hour`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '预订时单价(快照)',
    `lock_expire_at`    datetime        DEFAULT NULL COMMENT '锁到期时间(未支付自动释放)',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_reservation_no` (`reservation_no`),
    KEY `idx_res_room_time` (`room_id`, `reserved_start`, `reserved_end`),
    KEY `idx_res_user` (`user_id`),
    KEY `idx_res_order` (`order_id`),
    KEY `idx_res_store_time` (`store_id`, `reserved_start`),
    KEY `idx_res_lock_expire` (`lock_expire_at`),
    CONSTRAINT `fk_res_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
    CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_res_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_res_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='预订时段锁定表 - 防超卖核心(行锁保证互斥)';

-- ---------------------------------------------------------------
-- 6.2 排期槽位表
-- 用于前端展示某房间的空闲/占用时段（日历视图）
-- 可从 reservations 表聚合生成，也可以是预计算的缓存表
-- ---------------------------------------------------------------
CREATE TABLE `reservation_slots` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `room_id`         bigint unsigned NOT NULL COMMENT '房间ID',
    `slot_date`       date            NOT NULL COMMENT '日期',
    `slot_start`      time            NOT NULL COMMENT '时段开始',
    `slot_end`        time            NOT NULL COMMENT '时段结束',
    `slot_status`     tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0空闲 1已预订 2不可预订(维护中/非营业)',
    `reservation_id`  bigint unsigned DEFAULT NULL COMMENT '关联预订ID(空闲时NULL)',
    `calculated_at`   datetime        NOT NULL COMMENT '计算时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_slot_room_date` (`room_id`, `slot_date`, `slot_start`),
    CONSTRAINT `fk_slot_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='排期槽位表 - 日历视图缓存';


-- =====================================================================
-- 7. 订单交易域
-- =====================================================================

-- ---------------------------------------------------------------
-- 7.1 订单主表 ⭐ 核心业务表 ⭐
-- ---------------------------------------------------------------
CREATE TABLE `orders` (
    `id`                    bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_no`              varchar(40)     NOT NULL COMMENT '订单号(业务流水,如SE202607210001)',
    `user_id`               bigint unsigned NOT NULL COMMENT '下单用户',
    `store_id`              bigint unsigned NOT NULL COMMENT '目标门店',
    `room_id`               bigint unsigned NOT NULL COMMENT '预订房间',
    `room_type_id`          bigint unsigned DEFAULT NULL COMMENT '预订房型(冗余)',
    `order_source`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '来源: 1微信小程序 2H5 3App 4第三方渠道(美团/抖音)',
    `third_party_channel`   varchar(32)     NOT NULL DEFAULT '' COMMENT '第三方渠道标识(meituan/douyin等,自有渠道为空)',
    `order_status`          tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态流:\n  0待支付\n  1已支付(已预订)\n  2使用中(已进门)\n  3已完成(已离店结算)\n  4已取消\n  5部分退款\n  6全额退款',
    `pay_status`            tinyint unsigned NOT NULL DEFAULT 0 COMMENT '支付状态: 0未支付 1部分支付 2已付清 3已退款',
    `total_amount`          decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '订单总金额(元)',
    `discount_amount`       decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '优惠减免金额(元)',
    `platform_fee`          decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '平台抽成(元)',
    `merchant_income`       decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '商家应得(元)',
    `start_time`            datetime        NOT NULL COMMENT '预订开始时间',
    `end_time`              datetime        NOT NULL COMMENT '预订结束时间',
    `actual_start_time`     datetime        DEFAULT NULL COMMENT '实际进门时间(门禁触发)',
    `actual_end_time`       datetime        DEFAULT NULL COMMENT '实际离店时间(门禁触发)',
    `duration_minutes`      int unsigned    NOT NULL DEFAULT 0 COMMENT '实际使用分钟数',
    `renewal_count`         tinyint unsigned NOT NULL DEFAULT 0 COMMENT '续费次数',
    `final_amount`          decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '最终实付金额(按时长计费后可能不同)',
    `price_snapshot`        json            DEFAULT NULL COMMENT '下单时价格快照(单价/阶梯价/优惠规则)',
    `cancel_reason`         varchar(255)    NOT NULL DEFAULT '' COMMENT '取消原因',
    `canceled_at`           timestamp       NULL DEFAULT NULL COMMENT '取消时间',
    `cancel_initiator`      varchar(16)     NOT NULL DEFAULT '' COMMENT '取消发起方: user/system/merchant/platform',
    `remark`                varchar(500)    NOT NULL DEFAULT '' COMMENT '订单备注',
    `ip_address`            varchar(45)     NOT NULL DEFAULT '' COMMENT '下单IP',
    `created_at`            timestamp       NULL DEFAULT NULL,
    `updated_at`            timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_order_no` (`order_no`),
    KEY `idx_orders_user` (`user_id`),
    KEY `idx_orders_store` (`store_id`),
    KEY `idx_orders_room` (`room_id`),
    KEY `idx_orders_status` (`order_status`),
    KEY `idx_orders_pay_status` (`pay_status`),
    KEY `idx_orders_start_time` (`start_time`),
    KEY `idx_orders_actual_start` (`actual_start_time`),
    KEY `idx_orders_created` (`created_at`),
    KEY `idx_orders_source_third` (`order_source`, `third_party_channel`),
    CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_order_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
    CONSTRAINT `fk_order_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='订单主表 - 核心业务实体';

-- ---------------------------------------------------------------
-- 7.2 订单子项表
-- 一个订单可包含多个收费项目：基础时段费 + 续费 + 服务费 + 商品费
-- ---------------------------------------------------------------
CREATE TABLE `order_items` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id`           bigint unsigned NOT NULL COMMENT '订单ID',
    `item_type`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '项目类型:\n  1基础时段费\n  2续费时段费\n  3服务附加费\n  4商品消费\n  5违约金(超时扣费)\n  6改签费',
    `item_title`         varchar(128)    NOT NULL DEFAULT '' COMMENT '项目标题(如"2小时基础时段")',
    `quantity`           int unsigned    NOT NULL DEFAULT 1 COMMENT '数量(时长单位为分钟)',
    `unit_price`         decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '单价',
    `discount_amount`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '该项优惠减免',
    `subtotal_amount`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '该项小计',
    `time_range_start`   datetime        DEFAULT NULL COMMENT '时段开始(仅时段类有效)',
    `time_range_end`     datetime        DEFAULT NULL COMMENT '时段结束',
    `created_at`         timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_oi_order` (`order_id`),
    CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='订单子项表';

-- ---------------------------------------------------------------
-- 7.3 订单状态流转事件表
-- 记录订单每一次状态变更的事件，形成完整的生命周期链
-- ---------------------------------------------------------------
CREATE TABLE `order_events` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id`        bigint unsigned NOT NULL COMMENT '订单ID',
    `event_type`      varchar(32)     NOT NULL COMMENT '事件类型: created/paid/started/ended/renewed/canceled/refunded/completed',
    `from_status`     tinyint unsigned DEFAULT NULL COMMENT '变更前状态',
    `to_status`       tinyint unsigned NOT NULL COMMENT '变更后状态',
    `event_data`      json            DEFAULT NULL COMMENT '事件附加数据(如续费的新时段)',
    `trigger_source`  varchar(32)     NOT NULL DEFAULT 'user' COMMENT '触发来源: user/system/device/merchant/admin',
    `occurred_at`     datetime        NOT NULL COMMENT '事件发生时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_oe_order` (`order_id`),
    KEY `idx_oe_occurred` (`occurred_at`),
    CONSTRAINT `fk_oe_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='订单状态流转事件表';

-- ---------------------------------------------------------------
-- 7.4 订单状态变更日志
-- 比 order_events 更轻量的纯状态变更记录（审计用途）
-- ---------------------------------------------------------------
CREATE TABLE `order_state_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id`        bigint unsigned NOT NULL COMMENT '订单ID',
    `from_status`     tinyint unsigned DEFAULT NULL COMMENT '原状态',
    `to_status`       tinyint unsigned NOT NULL COMMENT '新状态',
    `operator_type`   varchar(16)     NOT NULL DEFAULT '' COMMENT '操作者类型: user/merchant/system/admin',
    `operator_id`     bigint unsigned DEFAULT NULL COMMENT '操作者ID',
    `remark`          varchar(255)    NOT NULL DEFAULT '' COMMENT '备注',
    `changed_at`      datetime        NOT NULL COMMENT '变更时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_osl_order` (`order_id`),
    KEY `idx_osl_changed` (`changed_at`),
    CONSTRAINT `fk_osl_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='订单状态变更日志';

-- ---------------------------------------------------------------
-- 7.5 订单操作审计日志
-- 记录所有对订单的操作行为（查看、修改、取消等），用于风控追溯
-- ---------------------------------------------------------------
CREATE TABLE `order_operation_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id`        bigint unsigned NOT NULL COMMENT '订单ID',
    `operator_type`   varchar(16)     NOT NULL COMMENT '操作者: user/merchant/system/admin/api',
    `operator_id`     bigint unsigned DEFAULT NULL COMMENT '操作者ID',
    `action`          varchar(32)     NOT NULL COMMENT '操作动作: view/create/pay/cancel/refund/renew/complete',
    `request_params`  json            DEFAULT NULL COMMENT '请求参数(敏感字段脱敏)',
    `response_summary`varchar(255)    NOT NULL DEFAULT '' COMMENT '响应摘要',
    `ip_address`      varchar(45)     NOT NULL DEFAULT '' COMMENT '操作IP',
    `user_agent`      varchar(255)    NOT NULL DEFAULT '' COMMENT 'UA',
    `operated_at`     datetime        NOT NULL COMMENT '操作时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ool_order` (`order_id`),
    KEY `idx_ool_operator` (`operator_type`, `operator_id`),
    KEY `idx_ool_operated` (`operated_at`),
    CONSTRAINT `fk_ool_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='订单操作审计日志表';


-- =====================================================================
-- 8. 支付域
-- =====================================================================

-- ---------------------------------------------------------------
-- 8.1 支付单表
-- 每笔支付生成一张支付单，支持多次支付(部分付款场景)
-- ---------------------------------------------------------------
CREATE TABLE `payment_orders` (
    `id`                   bigint unsigned NOT NULL AUTO_INCREMENT,
    `payment_no`           varchar(48)     NOT NULL COMMENT '支付单号(PAY-xxx)',
    `order_id`             bigint unsigned NOT NULL COMMENT '关联订单',
    `pay_channel`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '支付渠道:\n  1微信支付(JSAPI/Native)\n  2支付宝\n  3储值余额\n  4积分抵扣\n  5组合支付',
    `pay_scene`            tinyint unsigned NOT NULL DEFAULT 1 COMMENT '支付场景: 1小程序 2H5 3App 4扫码',
    `pay_status`           tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0待支付 1已支付 2已关闭 3已退款 4部分退款',
    `amount`               decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '应付金额',
    `paid_amount`          decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '实付金额(扣除优惠券/积分后)',
    `wallet_deduct`        decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '储值扣减额',
    `points_deduct`        int unsigned    NOT NULL DEFAULT 0 COMMENT '积分抵扣数量',
    `points_deduct_amount` decimal(10,2)  NOT NULL DEFAULT 0.00 COMMENT '积分抵扣金额(元)',
    `coupon_discount`      decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '优惠券减免',
    `paid_at`              datetime        DEFAULT NULL COMMENT '支付完成时间',
    `expired_at`           datetime        DEFAULT NULL COMMENT '支付截止时间(超时关闭)',
    `third_transaction_no` varchar(64)     NOT NULL DEFAULT '' COMMENT '三方支付流水号(微信/支付宝返回)',
    `third payer_account`  varchar(64)     NOT NULL DEFAULT '' COMMENT '支付者账号(脱敏)',
    `callback_received_at` timestamp       NULL DEFAULT NULL COMMENT '回调接收时间',
    `created_at`           timestamp       NULL DEFAULT NULL,
    `updated_at`           timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_payment_no` (`payment_no`),
    KEY `idx_po_order` (`order_id`),
    KEY `idx_po_pay_status` (`pay_status`),
    KEY `idx_po_third_txn` (`third_transaction_no`),
    KEY `idx_po_paid_at` (`paid_at`),
    CONSTRAINT `fk_po_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='支付单表 - 每次支付一张单';

-- ---------------------------------------------------------------
-- 8.2 支付回调日志表
-- 第三方支付的异步通知/回调全量记录（防丢、防重、对账依据）
-- ---------------------------------------------------------------
CREATE TABLE `payment_callback_logs` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `payment_order_id`  bigint unsigned NOT NULL COMMENT '支付单ID',
    `channel`           varchar(32)     NOT NULL COMMENT '渠道: wxpay/alipay',
    `notify_type`       varchar(16)     NOT NULL DEFAULT '' NOTIFY '通知类型: pay/refund',
    `raw_body`          longtext        NOT NULL COMMENT '原始回调body(XML/JSON)',
    `parsed_data`       json            DEFAULT NULL COMMENT '解析后的结构化数据',
    `signature_valid`   tinyint unsigned NOT NULL DEFAULT 0 COMMENT '签名校验: 0未验 1通过 2不通过',
    `process_result`    tinyint unsigned NOT NULL DEFAULT 0 COMMENT '处理结果: 0未处理 1成功(幂等) 2重复 3异常',
    `process_error`     varchar(500)    NOT NULL DEFAULT '' COMMENT '处理错误信息',
    `received_ip`       varchar(45)     NOT NULL DEFAULT '' COMMENT '回调来源IP',
    `received_at`       datetime        NOT NULL COMMENT '接收时间',
    `processed_at`      datetime        DEFAULT NULL COMMENT '处理完成时间',
    `created_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pcb_payment` (`payment_order_id`),
    KEY `idx_pcb_received` (`received_at`),
    CONSTRAINT `fk_pcb_payment` FOREIGN KEY (`payment_order_id`) REFERENCES `payment_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='支付回调日志表';

-- ---------------------------------------------------------------
-- 8.3 支付交易流水表
-- 所有资金变动的明细流水（入账/出账）
-- ---------------------------------------------------------------
CREATE TABLE `payment_transactions` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `transaction_no`      varchar(48)     NOT NULL COMMENT '交易流水号(TXN-xxx)',
    `payment_order_id`    bigint unsigned DEFAULT NULL COMMENT '支付单ID(充值/支付时有)',
    `refund_order_id`     bigint unsigned DEFAULT NULL COMMENT '退款单ID(退款时有)',
    `txn_type`            tinyint unsigned NOT NULL DEFAULT 1 COMMENT '交易类型:\n  1用户充值(储值)\n  2用户支付\n  3用户退款\n  4商家收入入账\n  5商家提现\n  6平台抽成\n  7积分兑换\n  8改签费用',
    `amount`              decimal(10,2)   NOT NULL COMMENT '交易金额(正=入账 负=出账)',
    `fee_amount`          decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '手续费(渠道手续费等)',
    `account_before`      decimal(12,2)   NOT NULL DEFAULT 0.00 COMMENT '变动前余额',
    `account_after`       decimal(12,2)   NOT NULL DEFAULT 0.00 COMMENT '变动后余额',
    `account_type`        tinyint unsigned NOT NULL DEFAULT 1 COMMENT '账户类型: 1用户钱包 2商家钱包 3平台账户',
    `account_id`          bigint unsigned NOT NULL COMMENT '关联账户ID',
    `channel`             varchar(32)     NOT NULL DEFAULT '' COMMENT '支付渠道(wxpay/alipay/wallet/points等)',
    `third_transaction_no` varchar(64)     NOT NULL DEFAULT '' COMMENT '三方流水号',
    `status`              tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0处理中 1成功 2失败 3已冲正',
    `completed_at`         datetime        DEFAULT NULL COMMENT '完成时间',
    `remark`              varchar(255)    NOT NULL DEFAULT '' COMMENT '备注',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_txn_no` (`transaction_no`),
    KEY `idx_txn_account` (`account_type`, `account_id`),
    KEY `idx_txn_type` (`txn_type`),
    KEY `idx_txn_status` (`status`),
    KEY `idx txn_completed` (`completed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='支付交易流水表 - 全量资金变动';

-- ---------------------------------------------------------------
-- 8.4 退款单表
-- ---------------------------------------------------------------
CREATE TABLE `refund_orders` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `refund_no`         varchar(48)     NOT NULL COMMENT '退款单号(RFD-xxx)',
    `order_id`           bigint unsigned NOT NULL COMMENT '原订单',
    `payment_order_id`   bigint unsigned NOT NULL COMMENT '原支付单',
    `refund_type`        tinyint unsigned NOT NULL DEFAULT 1 COMMENT '退款类型: 1全额退款 2部分退款 3超时自动退(未支付释放)',
    `refund_amount`      decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '退款金额',
    `refund_to_wallet`   decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '退回储值的金额',
    `refund_to_original` decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '原路退回的金额',
    `refund_status`      tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0申请中 1审核中 2退款中 3已退回 4已驳回',
    `reject_reason`      varchar(500)    NOT NULL DEFAULT '' COMMENT '驳回原因',
    `applied_by`         bigint unsigned DEFAULT NULL COMMENT '申请人(user_id)',
    `approved_by`        bigint unsigned DEFAULT NULL COMMENT '审批人(admin_id)',
    `approved_at`        timestamp       NULL DEFAULT NULL COMMENT '审批时间',
    `refunded_at`        timestamp       NULL DEFAULT NULL COMMENT '退款完成时间',
    `third_refund_no`    varchar(64)     NOT NULL DEFAULT '' COMMENT '三方退款单号',
    `remark`             varchar(500)    NOT NULL DEFAULT '' COMMENT '申请原因/备注',
    `created_at`         timestamp       NULL DEFAULT NULL,
    `updated_at`         timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_refund_no` (`refund_no`),
    KEY `idx_rfd_order` (`order_id`),
    KEY `idx_rfd_payment` (`payment_order_id`),
    KEY `idx_rfd_status` (`refund_status`),
    CONSTRAINT `fk_rfd_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
    CONSTRAINT `fk_rfd_payment` FOREIGN KEY (`payment_order_id`) REFERENCES `payment_orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='退款单表';

-- ---------------------------------------------------------------
-- 8.5 退款明细表（退款单的子项，类似order_items）
-- ---------------------------------------------------------------
CREATE TABLE `refund_items` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `refund_order_id`   bigint unsigned NOT NULL COMMENT '退款单ID',
    `order_item_id`     bigint unsigned DEFAULT NULL COMMENT '原订单子项ID',
    `refund_amount`     decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '该子项退款金额',
    `refund_reason`     varchar(255)    NOT NULL DEFAULT '' COMMENT '该项退款原因',
    `created_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ri_refund` (`refund_order_id`),
    CONSTRAINT `fk_ri_refund` FOREIGN KEY (`refund_order_id`) FROM `refund_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='退款子项表';


-- =====================================================================
-- 9. 钱包与资金域
-- =====================================================================

-- ---------------------------------------------------------------
-- 9.1 用户/通用钱包表
-- 储值余额账户
-- ---------------------------------------------------------------
CREATE TABLE `wallet_accounts` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `owner_id`            bigint unsigned NOT NULL COMMENT '所有者ID(user_id或franchisee_id)',
    `owner_type`          tinyint unsigned NOT NULL COMMENT '所有者类型: 1用户 2商家(加盟商)',
    `available_balance`   decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '可用余额(元)',
    `frozen_balance`      decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '冻结余额(元)(退款中等)',
    `total_recharged`     decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '累计充值(元)',
    `total_spent`         decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '累计消费(元)',
    `status`              tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0冻结 1正常 2注销',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_wallet_owner` (`owner_id`, `owner_type`),
    CONSTRAINT `fk_wallet_user` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='钱包账户表 - 储值余额';

-- ---------------------------------------------------------------
-- 9.2 钱包流水表
-- 每一笔余额变动都记录在此，绝对不能丢失
-- ---------------------------------------------------------------
CREATE TABLE `wallet_transactions` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `wallet_id`         bigint unsigned NOT NULL COMMENT '钱包ID',
    `transaction_no`    varchar(48)     NOT NULL COMMENT '流水号(WTX-xxx)',
    `txn_type`          tinyint unsigned NOT NULL COMMENT '类型:\n  1充值\n  2消费(支付订单)\n  3退款入账\n  4提现(商家)\n  5奖励(运营发放)\n  6扣减(风控/违规)\n  7转账(改签增减)\n  8调整(管理员手动)',
    `amount`            decimal(10,2)   NOT NULL COMMENT '变动金额(正=增加 负=减少)',
    `balance_before`    decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '变动前余额',
    `balance_after`     decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '变动后余额',
    `frozen_amount`     decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '本次冻结/解冻金额',
    `ref_type`          varchar(32)     NOT NULL DEFAULT '' COMMENT '关联业务类型(order/payment/refund/activity等)',
    `ref_id`            bigint unsigned DEFAULT NULL COMMENT '关联业务ID',
    `title`             varchar(128)    NOT NULL DEFAULT '' COMMENT '流水标题(展示给用户看的)',
    `remark`            varchar(255)    NOT NULL DEFAULT '' COMMENT '内部备注',
    `created_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_wtxn_no` (`transaction_no`),
    KEY `idx_wtxn_wallet` (`wallet_id`),
    KEY `idx_wtxn_type` (`txn_type`),
    KEY `idx_wtxn_ref` (`ref_type`, `ref_id`),
    KEY `idx_wtxn_created` (`created_at`),
    CONSTRAINT `fk_wtxn_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='钱包流水表 - 余额变动明细';

-- ---------------------------------------------------------------
-- 9.3 提现申请表
-- ---------------------------------------------------------------
CREATE TABLE `withdraw_requests` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `withdraw_no`         varchar(48)     NOT NULL COMMENT '提现单号(WD-xxx)',
    `franchisee_id`       bigint unsigned NOT NULL COMMENT '申请加盟商',
    `amount`              decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '提现金额(元)',
    `bank_name`           varchar(64)     NOT NULL DEFAULT '' COMMENT '开户银行',
    `bank_account_name`   varchar(64)     NOT NULL DEFAULT '' COMMENT '开户名',
    `bank_card_no`        varchar(32)     NOT NULL DEFAULT '' COMMENT '银行卡号(加密存储)',
    `withdraw_status`     tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0申请中 1审核中 2处理中 3已完成 4已驳回 5银行处理中',
    `audit_note`          varchar(500)    NOT NULL DEFAULT '' COMMENT '审核备注',
    `audited_by`          bigint unsigned DEFAULT NULL COMMENT '审核人',
    `audited_at`          timestamp       NULL DEFAULT NULL COMMENT '审核时间',
    `processed_at`        timestamp       NULL DEFAULT NULL COMMENT '到账时间',
    `third_batch_no`      varchar(64)     NOT NULL DEFAULT '' COMMENT '第三方代付批次号',
    `remark`              varchar(500)    NOT NULL DEFAULT '' COMMENT '申请备注',
    `created_at`          timestamp       NULL DEFAULT NULL,
    `updated_at`          timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_withdraw_no` (`withdraw_no`),
    KEY `idx_wr_franchisee` (`franchisee_id`),
    KEY `idx_wr_status` (`withdraw_status`),
    CONSTRAINT `fk_wr_franchisee` FOREIGN KEY (`franchisee_id`) FROM `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='提现申请表';

-- ---------------------------------------------------------------
-- 9.4 提现操作日志
-- ---------------------------------------------------------------
CREATE TABLE `withdraw_operation_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `withdraw_request_id` bigint unsigned NOT NULL COMMENT '提现单ID',
    `operator_type`   varchar(16)     NOT NULL DEFAULT '' COMMENT '操作者类型: admin/system/bank_api',
    `operator_id`     bigint unsigned DEFAULT NULL COMMENT '操作者ID',
    `action`          varchar(16)     NOT NULL COMMENT '操作: create/audit/approve/reject/process/complete/fail',
    `from_status`     tinyint unsigned DEFAULT NULL COMMENT '原状态',
    `to_status`       tinyint unsigned NOT NULL COMMENT '新状态',
    `remark`          varchar(500)    NOT NULL DEFAULT '' COMMENT '备注',
    `operated_at`     datetime        NOT NULL COMMENT '操作时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_wol_withdraw` (`withdraw_request_id`),
    CONSTRAINT `fk_wol_withdraw` FOREIGN KEY (`withdraw_request_id`) FROM `withdraw_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='提现操作日志表';


-- =====================================================================
-- 10. 积分体系域
-- =====================================================================

-- ---------------------------------------------------------------
-- 10.1 积分账户表
-- ---------------------------------------------------------------
CREATE TABLE `points_accounts` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`         bigint unsigned NOT NULL COMMENT '用户ID',
    `total_points`    int unsigned    NOT NULL DEFAULT 0 COMMENT '总积分(累计获得,不含消耗)',
    `available_points`int unsigned    NOT NULL DEFAULT 0 COMMENT '可用积分(可兑换/抵扣)',
    `frozen_points`   int unsigned    NOT NULL DEFAULT 0 COMMENT '冻结积分(退款回冲中等)',
    `level_id`        bigint unsigned DEFAULT NULL COMMENT '当前等级ID',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_points_user` (`user_id`),
    KEY `idx_points_level` (`level_id`),
    CONSTRAINT `fk_points_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_points_level` FOREIGN KEY (`level_id`) REFERENCES `member_levels` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='积分账户表';

-- ---------------------------------------------------------------
-- 10.2 积分变动流水表
-- ---------------------------------------------------------------
CREATE TABLE `points_transactions` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `points_account_id` bigint unsigned NOT NULL COMMENT '积分账户ID',
    `transaction_no`    varchar(48)     NOT NULL COMMENT '流水号(PTX-xxx)',
    `txn_type`          tinyint unsigned NOT NULL COMMENT '类型:\n  1签到获得\n  2消费获得\n  3活动奖励\n  4兑换商品(消耗)\n  5抵扣金额(消耗)\n  6管理员调整\n  7过期清零\n  8改签增减',
    `points`            int             NOT NULL DEFAULT 0 COMMENT '变动积分(正=获得 负=消耗)',
    `balance_before`    int unsigned    NOT NULL DEFAULT 0 COMMENT '变动前可用积分',
    `balance_after`     int unsigned    NOT NULL DEFAULT 0 COMMENT '变动后可用积分',
    `ref_type`          varchar(32)     NOT NULL DEFAULT '' COMMENT '关联业务类型',
    `ref_id`            bigint unsigned DEFAULT NULL COMMENT '关联业务ID',
    `expire_at`         date            DEFAULT NULL COMMENT '过期时间(如有)',
    `remark`            varchar(255)    NOT NULL DEFAULT '' COMMENT '备注',
    `created_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ptxn_no` (`transaction_no`),
    KEY `idx_ptxn_account` (`points_account_id`),
    KEY `idx_ptxn_type` (`txn_type`),
    CONSTRAINT `fk_ptxn_account` FOREIGN KEY (`points_account_id`) REFERENCES `points_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='积分流水表';


-- =====================================================================
-- 11. 会员等级与权益域
-- =====================================================================

-- ---------------------------------------------------------------
-- 11.1 会员等级定义表
-- 由平台运营配置的等级梯度
-- ---------------------------------------------------------------
CREATE TABLE `member_levels` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `level_name`      varchar(32)     NOT NULL COMMENT '等级名称(如"白银会员","黄金VIP")',
    `level_code`      varchar(16)     NOT NULL COMMENT '等级编码(bronze/silver/gold/platinum/diamond)',
    `icon_url`        varchar(512)    NOT NULL DEFAULT '' COMMENT '等级图标',
    `min_points`      int unsigned    NOT NULL DEFAULT 0 COMMENT '升级所需最低累计积分',
    `discount_rate`   decimal(4,3)    NOT NULL DEFAULT 1.000 COMMENT '折扣率(1.000=原价 0.900=九折)',
    `benefits_json`   json            DEFAULT NULL COMMENT '权益配置(免改签次数/生日礼包/专属客服等)',
    `growth_rate`     decimal(5,4)    NOT NULL DEFAULT 1.0000 COMMENT '积分获取倍率(如1.5=1.5倍积分)',
    `sort_order`      int unsigned    NOT NULL DEFAULT 0 COMMENT '排序(越大越高级)',
    `enabled_flag`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '启用: 0停用 1启用',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_level_code` (`level_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='会员等级定义表';

-- ---------------------------------------------------------------
-- 11.2 用户会员档案表
-- 每个用户的会员状态快照
-- ---------------------------------------------------------------
CREATE TABLE `member_profiles` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`             bigint unsigned NOT NULL COMMENT '用户ID',
    `current_level_id`    bigint unsigned DEFAULT NULL COMMENT '当前等级ID',
    `total_points_accumulated` int unsigned NOT NULL DEFAULT 0 COMMENT '累计获取总积分(历史)',
    `total_spend_amount`  decimal(14,2)  NOT NULL DEFAULT 0.00 COMMENT '历史总消费金额(元)',
    `total_order_count`    int unsigned    NOT NULL DEFAULT 0 COMMENT '历史总订单数',
    `free_change_count`    tinyint unsigned NOT NULL DEFAULT 0 COMMENT '剩余免费改签次数(权益)',
    `level_expired_at`     date            DEFAULT NULL COMMENT '等级过期时间(降级机制)',
    `created_at`           timestamp       NULL DEFAULT NULL,
    `updated_at`           timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_mp_user` (`user_id`),
    KEY `idx_mp_level` (`current_level_id`),
    CONSTRAINT `fk_mp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mp_level` FOREIGN KEY (`current_level_id`) FROM `member_levels` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户会员档案表';

-- ---------------------------------------------------------------
-- 11.3 会员权益记录表
-- 用户享有的权益快照（如领取的生日礼包、获得的优惠券等）
-- ---------------------------------------------------------------
CREATE TABLE `member_benefits` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`         bigint unsigned NOT NULL COMMENT '用户ID',
    `level_id`        bigint unsigned DEFAULT NULL COMMENT '享受此权益时的等级',
    `benefit_type`    tinyint unsigned NOT NULL DEFAULT 0 COMMENT '权益类型: 1免费改签 2生日礼包 3专属折扣券 4积分加成 5免排队',
    `benefit_value`   varchar(128)    NOT NULL DEFAULT '' COMMENT '权益值(如次数/百分比/金额)',
    `used_count`      int unsigned    NOT NULL DEFAULT 0 COMMENT '已使用次数',
    `total_count`     int unsigned    NOT NULL DEFAULT 0 COMMENT '总可用次数(0=无限)',
    `valid_from`      date            DEFAULT NULL COMMENT '有效期起',
    `valid_until`     date            DEFAULT NULL COMMENT '有效期止',
    `status`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0失效 1有效 2已用完',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_mb_user` (`user_id`),
    KEY `idx_mb_benefit_type` (`benefit_type`),
    KEY `idx_mb_valid` (`valid_until`),
    CONSTRAINT `fk_mb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='会员权益记录表';

-- ---------------------------------------------------------------
-- 11.4 签到记录表
-- 用户每日签到记录，用于积分发放和连续签到奖励
-- ---------------------------------------------------------------
CREATE TABLE `sign_in_records` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`         bigint unsigned NOT NULL COMMENT '用户ID',
    `sign_date`       date            NOT NULL COMMENT '签到日期',
    `sign_type`       tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1普通签到 2补签 3连续签到奖励',
    `consecutive_days` int unsigned   NOT NULL DEFAULT 1 COMMENT '连续签到天数(当日)',
    `points_awarded`  int unsigned    NOT NULL DEFAULT 0 COMMENT '获得积分数',
    `bonus_awarded`   tinyint unsigned NOT NULL DEFAULT 0 COMMENT '是否有额外奖励: 0否 1是',
    `signed_at`       datetime        NOT NULL COMMENT '签到时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_sign_user_date` (`user_id`, `sign_date`),
    KEY `idx_sign_date` (`sign_date`),
    CONSTRAINT `fk_sign_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='签到记录表';


-- =====================================================================
-- 12. 营销/促销引擎域
-- =====================================================================

-- ---------------------------------------------------------------
-- 12.1 折扣规则集表
-- 一组相关的折扣规则集合（如"新客首单立减"活动包含多条规则）
-- ---------------------------------------------------------------
CREATE TABLE `discount_rule_sets` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `set_name`          varchar(64)     NOT NULL COMMENT '规则集名称',
    `set_code`          varchar(32)     NOT NULL COMMENT '编码(唯一标识)',
    `set_type`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1满减 2折扣 3第N件优惠 4限时特价 5新人专享 6会员专享',
    `description`       varchar(255)    NOT NULL DEFAULT '' COMMENT '描述说明',
    `effective_from`    datetime        NOT NULL COMMENT '生效开始',
    `effective_until`   datetime        DEFAULT NULL COMMENT '生效截止(NULL=长期)',
    `usage_limit_total` int unsigned    DEFAULT NULL COMMENT '全场总使用上限(0=不限)',
    `usage_limit_per_user` int unsigned DEFAULT NULL COMMENT '每人限用次数(0=不限)',
    `used_count`        int unsigned    NOT NULL DEFAULT 0 COMMENT '已使用次数',
    `status`            tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0草稿 1启用 2已过期 3停用',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_dr_set_code` (`set_code`),
    KEY `idx_dr_set_type` (`set_type`),
    KEY `idx_dr_set_effective` (`effective_from`, `effective_until`),
    KEY `idx_dr_set_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='折扣规则集表';

-- ---------------------------------------------------------------
-- 12.2 折扣规则明细表
-- 规则集中的具体条件+优惠动作
-- ---------------------------------------------------------------
CREATE TABLE `discount_rule_items` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `rule_set_id`       bigint unsigned NOT NULL COMMENT '规则集ID',
    `condition_type`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '条件类型: \n  1订单金额>=\n  2指定品类\n  3指定时段\n  4会员等级>=\n  5新用户\n  6老用户复购',
    `condition_value`   decimal(12,2)   DEFAULT NULL COMMENT '条件阈值(如满100减20中的100)',
    `condition_extra`   json            DEFAULT NULL COMMENT '额外条件(如时段列表/等级列表/品类列表)',
    `action_type`       tinyint unsigned NOT NULL DEFAULT 1 COMMENT '动作类型:\n  1减固定金额\n  2打折\n  3赠送\n  4积分加倍',
    `action_value`      decimal(12,2)   DEFAULT NULL COMMENT '动作值(如减20/打八折)',
    `max_discount`      decimal(10,2)   DEFAULT NULL COMMENT '单笔最大优惠上限',
    `sort_order`        int unsigned    NOT NULL DEFAULT 0 COMMENT '匹配优先级(越小越先匹配)',
    `created_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dri_rule_set` (`rule_set_id`),
    CONSTRAINT `fk_dri_rule_set` FOREIGN KEY (`rule_set_id`) FROM `discount_rule_sets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='折扣规则明细表';

-- ---------------------------------------------------------------
-- 12.3 优惠券模板表
-- 平台或商家创建的可发放优惠券模板
-- ---------------------------------------------------------------
CREATE TABLE `coupon_templates` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `template_name`     varchar(64)     NOT NULL COMMENT '模板名称',
    `template_code`     varchar(32)     NOT NULL COMMENT '模板编码',
    `coupon_type`       tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1满减券 2折扣券 3兑换券 4运费/服务费券',
    `discount_value`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '面值(减X元或打X折)',
    `min_consumption`   decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '最低消费门槛',
    `valid_days`        smallint        DEFAULT NULL COMMENT '领取后N天有效(NULL=用起止时间)',
    `valid_from`        datetime        DEFAULT NULL COMMENT '固定有效期起',
    `valid_until`       datetime        DEFAULT NULL COMMENT '固定有效期止',
    `total_quantity`     int unsigned    DEFAULT 0 COMMENT '发行总量(0=不限)',
    `claimed_quantity`  int unsigned    NOT NULL DEFAULT 0 COMMENT '已领取数量',
    `per_user_limit`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '每人限领数量',
    `scope_stores`      json            DEFAULT NULL COMMENT '适用门店(NULL=全门店)',
    `scope_rooms`       json            DEFAULT NULL COMMENT '适用房型(NULL=全部)',
    `scope_weekdays`    json            DEFAULT NULL COMMENT '适用星期(NULL=全部)',
    `issuer_type`       tinyint unsigned NOT NULL DEFAULT 1 COMMENT '发行方: 1平台 2商家',
    `issuer_id`         bigint unsigned DEFAULT NULL COMMENT '发行方ID(franchisee_id或platform)',
    `status`            tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态: 0草稿 1发行中 2已领完 3已过期 4停发',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_coupon_tpl_code` (`template_code`),
    KEY `idx_coupon_tpl_issuer` (`issuer_type`, `issuer_id`),
    KEY `idx_coupon_tpl_status` (`status`),
    CONSTRAINT `fk_coupon_tpl_issuer` FOREIGN KEY (`issuer_id`) FROM `franchisees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='优惠券模板表';

-- ---------------------------------------------------------------
-- 12.4 用户优惠券表
-- 用户领取/持有的优惠券实例
-- ---------------------------------------------------------------
CREATE TABLE `user_coupons` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id`           bigint unsigned NOT NULL COMMENT '持有用户',
    `template_id`       bigint unsigned NOT NULL COMMENT '优惠券模板ID',
    `coupon_code`       varchar(48)     NOT NULL COMMENT '优惠券码(核销用)',
    `status`            tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0未使用 1已使用 2已过期 3已作废',
    `order_id`          bigint unsigned DEFAULT NULL COMMENT '使用的订单ID',
    `received_at`       timestamp       NULL DEFAULT NULL COMMENT '领取时间',
    `used_at`           timestamp       NULL DEFAULT NULL COMMENT '使用时间',
    `valid_from`        datetime        NOT NULL COMMENT '有效期起',
    `valid_until`       datetime        NOT NULL COMMENT '有效期止',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uc_coupon_code` (`coupon_code`),
    KEY `idx_uc_user` (`user_id`),
    KEY `idx_uc_template` (`template_id`),
    KEY `idx_uc_status` (`status`),
    KEY `idx_uc_valid` (`valid_until`),
    CONSTRAINT `fk_uc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_uc_template` FOREIGN KEY (`template_id`) FROM `coupon_templates` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户优惠券实例表';


-- =====================================================================
-- 13. 结算与对账域
-- =====================================================================

-- ---------------------------------------------------------------
-- 13.1 结算单表
-- 平台向商家发起的周期性结算
-- ---------------------------------------------------------------
CREATE TABLE `settlements` (
    `id`                  bigint unsigned NOT NULL AUTO_INCREMENT,
    `settlement_no`       varchar(48)     NOT NULL COMMENT '结算单号(SET-xxx)',
    `franchisee_id`       bigint unsigned NOT NULL COMMENT '结算对象(加盟商)',
    `settlement_cycle`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '结算周期类型: 1日结 2周结 3月结',
    `period_start`        datetime        NOT NULL COMMENT '结算周期起始',
    `period_end`          datetime        NOT NULL COMMENT '结算周期截止',
    `order_count`         int unsigned    NOT NULL DEFAULT 0 COMMENT '本期订单总数',
    `gross_income`        decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '本期总营收(订单金额合计)',
    `platform_fee_total`  decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '本期平台抽成总额',
    `merchant_income`     decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '本期商家应得',
    `refund_total`        decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '本期退款总额',
    `adjustment_amount`   decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '人工调增/减(正增负减)',
    `final_settlement`    decimal(14,2)   NOT NULL DEFAULT 0.00 COMMENT '最终结算金额',
    `settlement_status`   tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0待生成 1待核对 2已确认 3已付款 4有异议',
    `confirmed_at`        timestamp       NULL DEFAULT NULL COMMENT '确认时间',
    `confirmed_by`       bigint unsigned DEFAULT NULL COMMENT '确认人',
    `paid_at`            timestamp       NULL DEFAULT NULL COMMENT '付款时间',
    `remark`             varchar(500)    NOT NULL DEFAULT '' COMMENT '备注',
    `created_at`         timestamp       NULL DEFAULT NULL,
    `updated_at`         timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_settlement_no` (`settlement_no`),
    KEY `idx_settle_franchisee` (`franchisee_id`),
    KEY `idx_settle_period` (`period_start`, `period_end`),
    KEY `idx_settle_status` (`settlement_status`),
    CONSTRAINT `fk_settle_franchisee` FOREIGN KEY (`franchisee_id`) FROM `franchisees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='结算单表 - 周期性商家结算';

-- ---------------------------------------------------------------
-- 13.2 结算明细表
-- 结算单包含的具体订单明细
-- ---------------------------------------------------------------
CREATE TABLE `settlement_entries` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `settlement_id`   bigint unsigned NOT NULL COMMENT '结算单ID',
    `order_id`        bigint unsigned NOT NULL COMMENT '订单ID',
    `order_amount`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '订单金额',
    `platform_fee`    decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '该单抽成',
    `merchant_share`  decimal(10,2)   NOT NULL DEFAULT 0.00 COMMENT '该单商家分成',
    `entry_type`      tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1正常订单 2退款订单 3调整项',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_se_settlement` (`settlement_id`),
    KEY `idx_se_order` (`order_id`),
    CONSTRAINT `fk_se_settlement` FOREIGN KEY (`settlement_id`) FROM `settlements` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_se_order` FOREIGN KEY (`order_id`) FROM `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='结算明细表';

-- ---------------------------------------------------------------
-- 13.3 对账任务表
-- 定期将本地订单/支付记录与第三方支付平台对账
-- ---------------------------------------------------------------
CREATE TABLE `reconciliation_runs` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `run_no`            varchar(48)     NOT NULL COMMENT '对账批次号(REC-xxx)',
    `channel`           varchar(16)     NOT NULL COMMENT '对账渠道: wxpay/alipay',
    `run_date`          date            NOT NULL COMMENT '对账日期(T-1)',
    `run_type`          tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类型: 1自动定时 2手动触发 3异常补跑',
    `total_local`       int unsigned    NOT NULL DEFAULT 0 COMMENT '本地记录数',
    `total_remote`      int unsigned    NOT NULL DEFAULT 0 COMMENT '远程记录数',
    `match_count`       int unsigned    NOT NULL DEFAULT 0 COMMENT '匹配成功数',
    `diff_count`        int unsigned    NOT NULL DEFAULT 0 COMMENT '差异条目数',
    `run_status`        tinyint unsigned NOT NULL DEFAULT 0 COMMENT '状态: 0运行中 1成功(无差异) 2成功(有差异) 3失败',
    `started_at`        datetime        NOT NULL COMMENT '开始时间',
    `finished_at`       datetime        DEFAULT NULL COMMENT '完成时间',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_rec_run_no` (`run_no`),
    KEY `idx_rec_channel_date` (`channel`, `run_date`),
    KEY `idx_rec_status` (`run_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='对账任务表';

-- ---------------------------------------------------------------
-- 13.4 对账差异明细表
-- 对账发现的每一条不一致记录
-- ---------------------------------------------------------------
CREATE TABLE `reconciliation_differences` (
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `reconciliation_id` bigint unsigned NOT NULL COMMENT '对账任务ID',
    `diff_type`         tinyint unsigned NOT NULL DEFAULT 1 COMMENT '差异类型: 1本地有远程无 2远程有本地无 3金额不一致 4状态不一致',
    `local_transaction_no` varchar(48)  DEFAULT NULL COMMENT '本地流水号',
    `remote_transaction_no` varchar(48) DEFAULT NULL COMMENT '远程流水号',
    `local_amount`      decimal(10,2)   DEFAULT NULL COMMENT '本地金额',
    `remote_amount`     decimal(10,2)   DEFAULT NULL COMMENT '远程金额',
    `local_status`      tinyint unsigned DEFAULT NULL COMMENT '本地状态',
    `remote_status`     tinyint unsigned DEFAULT NULL COMMENT '远程状态',
    `diff_amount`       decimal(10,2)   DEFAULT NULL COMMENT '差额',
    `resolution_status` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '处理状态: 0待处理 1已核实 2已修正 3已忽略',
    `resolved_by`       bigint unsigned DEFAULT NULL COMMENT '处理人',
    `resolved_at`       timestamp       NULL DEFAULT NULL COMMENT '处理时间',
    `resolution_note`   varchar(500)    NOT NULL DEFAULT '' COMMENT '处理说明',
    `created_at`        timestamp       NULL DEFAULT NULL,
    `updated_at`        timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_rd_reconciliation` (`reconciliation_id`),
    KEY `idx_rd_resolution` (`resolution_status`),
    CONSTRAINT `fk_rd_reconciliation` FOREIGN KEY (`reconciliation_id`) FROM `reconciliation_runs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='对账差异明细表';


-- =====================================================================
-- 14. 审计日志域
-- =====================================================================

-- ---------------------------------------------------------------
-- 14.1 商户端操作日志
-- ---------------------------------------------------------------
CREATE TABLE `merchant_operation_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `merchant_user_id`bigint unsigned NOT NULL COMMENT '操作员ID',
    `module`          varchar(32)     NOT NULL COMMENT '模块: order/store/device/finance/marketing/system',
    `action`          varchar(32)     NOT NULL COMMENT '操作: create/update/delete/export/login/logout',
    `target_type`     varchar(32)     NOT NULL DEFAULT '' COMMENT '操作对象类型',
    `target_id`       bigint unsigned DEFAULT NULL COMMENT '操作对象ID',
    `request_method`  varchar(8)      NOT NULL DEFAULT '' COMMENT 'HTTP方法(GET/POST/PUT/DELETE)',
    `request_path`    varchar(255)    NOT NULL DEFAULT '' COMMENT '请求路径',
    `request_params`  json            DEFAULT NULL COMMENT '请求参数(脱敏)',
    `response_code`   smallint        DEFAULT NULL COMMENT 'HTTP响应码',
    `response_summary`varchar(255)    NOT NULL DEFAULT '' COMMENT '响应摘要',
    `ip_address`      varchar(45)     NOT NULL DEFAULT '' COMMENT 'IP地址',
    `user_agent`      varchar(255)    NOT NULL DEFAULT '' COMMENT 'User-Agent',
    `latency_ms`      int unsigned    DEFAULT NULL COMMENT '耗时(毫秒)',
    `operated_at`     datetime        NOT NULL COMMENT '操作时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_mol_operator` (`merchant_user_id`),
    KEY `idx_mol_module` (`module`),
    KEY `idx_mol_target` (`target_type`, `target_id`),
    KEY `idx_mol_operated` (`operated_at`),
    CONSTRAINT `fk_mol_operator` FOREIGN KEY (`merchant_user_id`) FROM `merchant_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='商户端操作审计日志';

-- ---------------------------------------------------------------
-- 14.2 商户端登录日志
-- ---------------------------------------------------------------
CREATE TABLE `merchant_login_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `merchant_user_id`bigint unsigned NOT NULL COMMENT '操作员ID',
    `login_method`    varchar(16)     NOT NULL DEFAULT 'password' COMMENT '登录方式: password/sms/wechat_scan',
    `ip_address`      varchar(45)     NOT NULL DEFAULT '' COMMENT '登录IP',
    `user_agent`      varchar(255)    NOT NULL DEFAULT '' COMMENT 'UA',
    `login_result`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '结果: 0失败 1成功',
    `failure_reason`  varchar(128)    NOT NULL DEFAULT '' COMMENT '失败原因',
    `logged_in_at`     datetime        NOT NULL COMMENT '登录时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_mll_user` (`merchant_user_id`),
    KEY `idx_mll_result` (`login_result`),
    KEY `idx_mll_logged_in` (`logged_in_at`),
    CONSTRAINT `fk_mll_user` FOREIGN KEY (`merchant_user_id`) FROM `merchant_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='商户端登录日志';


-- =====================================================================
-- 15. 风控域
-- =====================================================================

-- ---------------------------------------------------------------
-- 15.1 风控规则表
-- 运营配置的反作弊/风险检测规则
-- ---------------------------------------------------------------
CREATE TABLE `risk_rules` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `rule_name`       varchar(64)     NOT NULL COMMENT '规则名称',
    `rule_code`       varchar(32)     NOT NULL COMMENT '规则编码',
    `rule_category`   tinyint unsigned NOT NULL DEFAULT 1 COMMENT '类别:\n  1订单频率\n  2支付行为\n  3账号安全\n  4内容安全\n  5设备异常',
    `detect_pattern`  json            NOT NULL COMMENT '检测模式(JSON DSL):\n  { "window_minutes": 60, "threshold": 5, "actions": ["order_create"] }',
    `action_type`     tinyint unsigned NOT NULL DEFAULT 1 COMMENT '触发动作: 1仅记录 2拦截并提示 3拦截+标记 4自动拉黑 5人工复核',
    `punish_type`     tinyint unsigned DEFAULT NULL COMMENT '处罚: 1警告 2限制下单 3限制支付 4临时封号 5永久封号',
    `punish_duration` int unsigned    DEFAULT NULL COMMENT '处罚持续(小时,0=永久)',
    `enabled_flag`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '启用: 0禁用 1启用',
    `priority`        tinyint unsigned NOT NULL DEFAULT 5 COMMENT '优先级(1=最高)',
    `created_at`      timestamp       NULL DEFAULT NULL,
    `updated_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_risk_rule_code` (`rule_code`),
    KEY `idx_risk_category` (`rule_category`),
    KEY `idx_risk_enabled` (`enabled_flag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='风控规则配置表';

-- ---------------------------------------------------------------
-- 15.2 风控事件表
-- 规则命中时产生的事件记录
-- ---------------------------------------------------------------
CREATE TABLE `risk_events` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `rule_id`         bigint unsigned NOT NULL COMMENT '命中的规则',
    `user_id`         bigint unsigned DEFAULT NULL COMMENT '涉及用户',
    `event_type`      varchar(32)     NOT NULL COMMENT '事件类型',
    `severity`        tinyint unsigned NOT NULL DEFAULT 2 COMMENT '严重度: 1低 2中 3高 4极高',
    `event_detail`    json            DEFAULT NULL COMMENT '事件详情(命中时的上下文)',
    `action_taken`    tinyint unsigned NOT NULL DEFAULT 1 COMMENT '采取的动作',
    `punish_applied` tinyint unsigned DEFAULT NULL COMMENT '执行的处罚(如果有)',
    `punish_until`    datetime        DEFAULT NULL COMMENT '处罚解除时间',
    `is_whitelisted` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '白名单豁免: 0否 1是',
    `review_required`tinyint unsigned NOT NULL DEFAULT 0 COMMENT '需人工复核: 0否 1是',
    `reviewed_by`     bigint unsigned DEFAULT NULL COMMENT '复核人',
    `reviewed_at`     timestamp       NULL DEFAULT NULL COMMENT '复核时间',
    `review_result`   tinyint unsigned DEFAULT NULL COMMENT '复核结果: 1确认误报 2确认风险 3升级处置',
    `occurred_at`     datetime        NOT NULL COMMENT '事件发生时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_re_rule` (`rule_id`),
    KEY `idx_re_user` (`user_id`),
    KEY `idx_re_severity` (`severity`),
    KEY `idx_re_review` (`review_required`),
    KEY `idx_re_occurred` (`occurred_at`),
    CONSTRAINT `fk_re_rule` FOREIGN KEY (`rule_id`) FROM `risk_rules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='风控事件表';


-- =====================================================================
-- 16. 系统基础设施表
-- =====================================================================

-- ---------------------------------------------------------------
-- 16.1 幂等键表
-- 保证接口幂等性的去重表
-- ---------------------------------------------------------------
CREATE TABLE `idempotency_records` (
    `id`            varchar(36)     NOT NULL COMMENT '幂等键(UUID)',
    `request_hash`  varchar(64)     NOT NULL COMMENT '请求体SHA256(辅助去重)',
    `user_type`     varchar(16)     NOT NULL DEFAULT '' COMMENT '调用方: user/merchant/admin/system',
    `user_id`       bigint unsigned DEFAULT NULL COMMENT '调用者ID',
    `method`        varchar(8)      NOT NULL DEFAULT '' COMMENT 'HTTP方法',
    `endpoint`      varchar(128)    NOT NULL DEFAULT '' COMMENT '接口路径',
    `response_body` longtext        DEFAULT NULL COMMENT '首次响应体缓存(幂等返回)',
    `status_code`   smallint        DEFAULT NULL COMMENT '首次响应HTTP码',
    `expires_at`    timestamp       NOT NULL COMMENT '过期时间(通常24h)',
    `created_at`    timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_idempotency_hash` (`request_hash`),
    KEY `idx_idempotency_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='幂等键表 - 接口去重保证';

-- ---------------------------------------------------------------
-- 16.2 缓存锁表
-- 分布式锁/互斥锁的数据库后备方案(Redis挂了时降级)
-- ---------------------------------------------------------------
CREATE TABLE `cache_locks` (
    `key`            varchar(191)    NOT NULL COMMENT '锁Key',
    `owner`          varchar(64)     NOT NULL COMMENT '持有者标识(进程ID+线程ID)',
    `acquired_at`    timestamp       NOT NULL COMMENT '获取时间',
    `expires_at`     timestamp       NOT NULL COMMENT '过期时间(自动释放)',
    PRIMARY KEY (`key`),
    KEY `idx_lock_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='分布式锁表(Redis降级备用)';

-- ---------------------------------------------------------------
-- 16.3 配置变更日志表
-- 关键配置的变更审计
-- ---------------------------------------------------------------
CREATE TABLE `config_change_logs` (
    `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
    `config_group`    varchar(32)     NOT NULL COMMENT '配置分组: system/payment/discount/device',
    `config_key`      varchar(64)     NOT NULL COMMENT '配置键',
    `old_value`       text            DEFAULT NULL COMMENT '原值',
    `new_value`       text            DEFAULT NULL COMMENT '新值',
    `operator_type`   varchar(16)     NOT NULL DEFAULT 'admin' COMMENT '操作者类型',
    `operator_id`     bigint unsigned DEFAULT NULL COMMENT '操作者ID',
    `change_reason`   varchar(255)    NOT NULL DEFAULT '' COMMENT '变更原因',
    `changed_at`      datetime        NOT NULL COMMENT '变更时间',
    `created_at`      timestamp       NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ccl_group_key` (`config_group`, `config_key`),
    KEY `idx_ccl_changed` (`changed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='配置变更审计日志';

SET FOREIGN_KEY_CHECKS = 1;
