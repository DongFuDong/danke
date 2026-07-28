# 门店与房间模块领域模型

## 1. 目标

本文件定义新系统在 C 阶段应采用的门店与房间领域模型，目标是把旧系统里混在 `hy_store`、`hy_carport`、`hy_carport_cate`、`hy_wash_price`、`hy_store_price`、`hy_member_day` 上的职责拆开。

## 2. 核心聚合

### 2.1 Store

门店主体，表示一个可营业的经营单元。

建议核心字段：

- `store_id`
- `franchisee_id`
- `store_name`
- `store_code`
- `store_types`：台球、棋牌，允许多值
- `status`
- `open_status`
- `address`
- `geo_lat`, `geo_lng`
- `contact_name`, `contact_phone`
- `renewed_at`, `expired_at`

不建议继续挂在 `Store` 主表上的信息：

- 门头图、地图引导图
- 抖音/美团/OAuth 绑定
- 保洁排班
- 营业时间
- 电池告警值

这些应拆到 `StoreConfig`、`StoreMedia`、`StoreThirdPartyBinding`、`BusinessHour`。

### 2.2 Room

房间主体，旧系统对应 `hy_carport`。

建议核心字段：

- `room_id`
- `store_id`
- `category_id`
- `legacy_carport_id`
- `room_code`
- `room_name`
- `business_type`：台球、棋牌、其他扩展
- `state`
- `is_enabled`
- `sort_order`

扩展字段建议单独建结构化表或 JSON：

- `spec_ids`
- `spec_names`
- `cover_media_id`
- `detail_media_ids`
- `qr_scene_code`
- `linked_device_ids`
- `linked_cupboard_door_id`

### 2.3 RoomCategory

房间分类，旧系统对应 `hy_carport_cate`。

建议核心字段：

- `category_id`
- `store_id`
- `name`
- `business_type`
- `room_size_type`：全部/小包/中包/大包
- `status`
- `sort_order`

注意：

- 分类只描述“房间归属”和“默认定价引用关系”。
- 分类本身不应继续保存价格真相。

### 2.4 RoomState

房间实时状态枚举，建议独立成状态机。

建议状态：

- `idle`
- `in_use`
- `maintenance`
- `renovation`
- `locked`
- `cleaning`
- `pending_cleaning`

附加说明：

- 预约时段不可直接复用 `RoomState`。
- 门店营业状态不可复用 `RoomState`。

### 2.5 PriceRule

价格规则聚合，负责替代旧 `hy_wash_price`、`hy_store_price`、`hy_member_day` 的混合语义。

建议拆成 3 类：

1. `SegmentPriceRule`
   - 对应旧 `wash_price`
   - 解决分时段价格、押金、最低消费、免押档位
2. `PackagePricePlan`
   - 对应旧 `store_price`
   - 解决套餐/免押固定价
3. `MemberDayRule`
   - 对应旧 `member_day`
   - 解决会员日价格覆盖

### 2.6 BusinessHour

营业时间模型，替代旧 `hy_store` 上的分散字段：

- `tq_business_time_flag`
- `tq_business_start`
- `tq_business_end`
- `qp_business_time_flag`
- `qp_business_start`
- `qp_business_end`

建议建成：

- `store_id`
- `business_type`
- `enabled`
- `start_time`
- `end_time`
- `cross_day`

## 3. 关键关系

### 3.1 Store -> RoomCategory -> Room

- 一个 `Store` 有多个 `RoomCategory`
- 一个 `RoomCategory` 有多个 `Room`
- 一个 `Room` 只属于一个 `RoomCategory`

### 3.2 Store / RoomCategory -> PriceRule

旧系统里价格通常按分类匹配，所以建议：

- `SegmentPriceRule` 默认挂在 `RoomCategory`
- 允许少量房间级覆盖，但要显式建“覆盖层”

### 3.3 Store -> BusinessHour

- 一个 `Store` 对每个 `business_type` 有一组营业时间
- 营业时间只决定“是否允许预订/开台”，不直接改变 `RoomState`

## 4. 建模约束

1. `Store`、`Room`、`PriceRule`、`BusinessHour` 必须分表，不再把所有字段堆进 `hy_store`。
2. `RoomCategory` 只负责分组，不负责成为价格真相。
3. 房间实时状态、预约时段状态、门店营业状态必须拆成三套模型。
4. 套餐价、分时段价、会员日覆盖必须独立建模并定义优先级。
5. 历史 `legacy_carport_id`、`legacy_store_id` 必须保留到迁移完成。

## 5. 建议的辅助值对象

### 5.1 RoomFeature

替代旧 `specs/spec_names`：

- `feature_code`
- `feature_name`
- `feature_group`

### 5.2 DepositPolicy

替代旧 `yajin` 与免押逻辑：

- `deposit_amount`
- `deposit_mode`
- `waiver_plan_ids`
- `waiver_member_card_ids`

### 5.3 ReservationSlot

替代旧前端 `available/sold/reserved` 的临时计算：

- `slot_start_at`
- `slot_end_at`
- `slot_status`
- `blocking_reason`

## 6. 从旧模型到新模型的最小映射

- `hy_store` -> `Store` + `StoreConfig` + `StoreThirdPartyBinding`
- `hy_store_pic` -> `StoreMedia`
- `hy_carport` -> `Room`
- `hy_carport_cate` -> `RoomCategory`
- `hy_wash_price` -> `SegmentPriceRule`
- `hy_store_price` -> `PackagePricePlan`
- `hy_member_day` -> `MemberDayRule`
