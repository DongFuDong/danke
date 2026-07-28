# 门店与房间模块迁移映射

## 1. 迁移目标

把旧系统门店与房间相关表拆成可维护的领域模型，避免继续让旧字段散落在页面、控制器和临时兼容逻辑里。

## 2. 核心表映射

| 旧表 | 旧职责 | 新表/新模型建议 | 迁移备注 |
|---|---|---|---|
| `hy_store` | 门店主体 + 配置 + 第三方绑定 + 营业时间 | `stores`, `store_configs`, `store_third_party_bindings`, `business_hours` | 不可一表直迁 |
| `hy_store_pic` | 门头图、地图引导图 | `store_media` | `type=0` 与 `type=1` 需拆字段 |
| `hy_carport` | 房间主体 | `rooms` | 保留 `legacy_carport_id` |
| `hy_carport_cate` | 房间分类 + 旧默认价格 | `room_categories` | 价格字段不建议继续放分类主表 |
| `hy_wash_price` | 分时段价 | `segment_price_rules` / `segment_price_rule_items` | 需按分类归并 |
| `hy_store_price` | 套餐价/免押价 | `package_price_plans` | 保留旧 `store_price_id` 供订单映射 |
| `hy_member_day` | 会员日覆盖价格 | `member_day_rules` | 明确按周或按日的匹配方式 |

## 3. 字段映射建议

### 3.1 `hy_store`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `id` | `stores.legacy_store_id` | 保留旧主键映射 |
| `com_id` | `stores.franchisee_id` | 门店所属加盟商 |
| `store_name` | `stores.store_name` | 门店名称 |
| `type` | `stores.store_types` | 旧值是逗号串，如 `1,2` |
| `status` | `stores.status` | 映射到营业状态枚举 |
| `lat`, `lng` | `stores.geo_lat`, `stores.geo_lng` | 地理坐标 |
| `address` | `stores.address` | 地址 |
| `cover` | `store_configs.cover_media_id` 或 `store_media.is_cover=1` | 不建议继续字符串直挂 |
| `battery_warning_value` | `store_configs.battery_warning_value` | 设备配置 |
| `use_recharge` | `store_configs.use_recharge` | 运营开关 |
| `tq_book_flag`, `qb_book_flag` | `store_configs.tq_book_flag`, `store_configs.qp_book_flag` | 预订开关 |
| `tq_business_*`, `qp_business_*` | `business_hours` | 拆成独立营业时间配置 |
| `douyin_store_id`, `mt_store_id`, `mj_org_id` | `store_third_party_bindings` | 第三方平台绑定 |
| `clean_phone*`, `clean_start*`, `clean_end*`, `cleaner*` | `store_cleaning_configs` | 建议独立 |

### 3.2 `hy_store_pic`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `store_id` | `store_media.store_id` | 归属门店 |
| `type` | `store_media.media_type` | `0=storefront`, `1=map_guide` |
| `path` | `store_media.media_url` | 存储路径 |
| `is_cover` | `store_media.is_cover` | 门头封面 |

### 3.3 `hy_carport`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `id` | `rooms.legacy_carport_id` | 旧主键 |
| `store_id` | `rooms.store_id` | 所属门店 |
| `carport_cate_id` | `rooms.category_id` | 所属分类 |
| `carport_name` | `rooms.room_name` | 房间名称 |
| `type` | `rooms.business_type` | 台球/棋牌 |
| `status` | `rooms.state` | 房态 |
| `specs` | `room_feature_bindings` | 旧逗号串需拆分 |
| `pic`, `cover`, `covers` | `room_media` | 媒体资源 |
| `orders_id` | `room_runtime_snapshot.current_order_id` | 不建议保留在主体表 |
| `scene_id`, `qr` | `room_qr_codes` | 建议拆出 |

### 3.4 `hy_carport_cate`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `id` | `room_categories.legacy_category_id` | 旧主键 |
| `store_id` | `room_categories.store_id` | 所属门店 |
| `name` | `room_categories.category_name` | 分类名 |
| `type` | `room_categories.business_type` | 台球/棋牌 |
| `room_type` | `room_categories.room_size_type` | 小包/中包/大包 |
| `status` | `room_categories.status` | 分类状态 |
| `base_time/base_price/over_price/yajin` | 不建议直接保留在分类主表 | 应迁到默认价格规则或历史字段扩展表 |

### 3.5 `hy_wash_price`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `carport_cate_id` | `segment_price_rules.category_id` | 旧逻辑主要按分类生效 |
| `store_id` | `segment_price_rules.store_id` | 所属门店 |
| `start`, `end` | `segment_price_rule_items.start_time/end_time` | 时段 |
| `second_interval` | `segment_price_rule_items.duration_seconds` | 时段长度 |
| `price` | `segment_price_rule_items.hourly_price` | 当前实现更贴近该语义 |
| `price_per_second` | `segment_price_rule_items.price_per_second_cent` | 建议明确单位 |
| `yajin` | `segment_price_rule_items.deposit_amount` | 押金 |
| `min_spend` | `segment_price_rule_items.minimum_charge_amount` | 最低消费 |
| `min_spend_time` | `segment_price_rule_items.minimum_charge_duration_seconds` | 最低消费时长 |
| `no_deposit_list` | `segment_price_rule_items.package_duration_options` | 需统一单位 |

### 3.6 `hy_store_price`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `id` | `package_price_plans.legacy_store_price_id` | 旧主键 |
| `store_id` | `package_price_plans.store_id` | 所属门店 |
| `type` | `package_price_plans.business_type` | 台球/棋牌 |
| `plan_name` | `package_price_plans.plan_name` | 套餐名 |
| `plan_time` | `package_price_plans.duration_minutes` | 后台文案明确为分钟 |
| `plan_price` | `package_price_plans.sale_price` | 销售价 |
| `status` | `package_price_plans.status` | 启用状态 |

### 3.7 `hy_member_day`

| 旧字段 | 新去向 | 说明 |
|---|---|---|
| `id` | `member_day_rules.legacy_member_day_id` | 旧主键 |
| `store_id` | `member_day_rules.store_id` | 所属门店 |
| `week` | `member_day_rules.weekday` | 周几生效 |
| `day` | `member_day_rules.month_days` | 每月几号生效 |
| `time` | `member_day_rules.override_base_duration_minutes` | 覆盖基础时长 |
| `base_price` | `member_day_rules.override_base_price` | 覆盖基础价格 |
| `over_price` | `member_day_rules.override_over_price` | 覆盖超时价格 |

## 4. 迁移顺序建议

1. 先迁门店主体和媒体
2. 再迁房间分类和房间主体
3. 再迁分时段价格规则
4. 再迁套餐价
5. 最后迁会员日覆盖规则

## 5. 兼容层要求

迁移期至少要保留：

- `legacy_store_id`
- `legacy_carport_id`
- `legacy_category_id`
- `legacy_store_price_id`
- `legacy_member_day_id`

并在 SDK/接口层保留旧字段兼容：

- `storeName/store_name`
- `carportName/carport_name`
- `cate_name`
- `room_type`
- `status`
- `price_per_second`
- `no_deposit_list`

## 6. 高风险点

1. `hy_wash_price.price` 与 `base_price` 语义冲突。
2. `hy_store_price.plan_time` 的单位需要和历史订单再次对样。
3. `hy_member_day` 当前按门店唯一，后续若按房间分类细分，会涉及数据结构升级。
