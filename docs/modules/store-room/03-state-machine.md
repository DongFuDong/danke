# 门店与房间模块状态机

## 1. 范围

本文件只定义门店与房间相关状态机，不包含订单状态机、支付状态机。

需要分开的 3 套状态：

1. 门店营业状态
2. 房间实时状态
3. 预约时段状态

## 2. 门店营业状态

旧字段：`hy_store.status`

旧值：

- `1` = 维修升级
- `2` = 营业中
- `3` = 暂停营业

建议新枚举：

- `maintenance_upgrade`
- `operating`
- `paused`

建议迁移事件：

- `open_store`
- `pause_store`
- `enter_maintenance`
- `resume_store`

## 3. 房间实时状态

旧字段：`hy_carport.status`

### 3.1 旧值归纳

用户端确认值：

- `0` = 空闲
- `1` = 使用中
- `2` = 维护中
- `3` = 装修中

商户端额外确认值：

- `4` = 锁台
- `5` = 清洁中
- `6` = 待保洁

### 3.2 建议新状态枚举

- `idle`
- `in_use`
- `maintenance`
- `renovation`
- `locked`
- `cleaning`
- `pending_cleaning`

### 3.3 建议流转

| 当前状态 | 可触发事件 | 下一个状态 | 说明 |
|---|---|---|---|
| `idle` | `start_order` | `in_use` | 开台/开局 |
| `idle` | `mark_maintenance` | `maintenance` | 人工维护 |
| `idle` | `mark_renovation` | `renovation` | 装修/停用 |
| `idle` | `lock_room` | `locked` | 商户锁台 |
| `idle` | `queue_cleaning` | `pending_cleaning` | 待保洁 |
| `pending_cleaning` | `start_cleaning` | `cleaning` | 保洁开始 |
| `cleaning` | `finish_cleaning` | `idle` | 保洁完成 |
| `in_use` | `finish_order` | `pending_cleaning` | 旧系统商户看板已有 `status=6` 语义 |
| `in_use` | `force_finish_order` | `pending_cleaning` | 异常关台后仍需保洁 |
| `maintenance` | `resume_room` | `idle` | 维修结束 |
| `renovation` | `resume_room` | `idle` | 装修结束 |
| `locked` | `unlock_room` | `idle` | 商户解锁 |

### 3.4 不允许的流转

至少应禁止：

- `maintenance -> in_use`
- `renovation -> in_use`
- `locked -> in_use`
- `cleaning -> in_use`

这些都应先回到 `idle`。

## 4. 预约时段状态

旧前端 `reservationPopup.vue` 使用的 slot 状态：

- `available`
- `sold`
- `reserved`

建议新状态：

- `available`
- `booked`
- `cleaning_reserved`
- `blocked`

建议映射：

- 旧 `sold` -> `booked` 或 `blocked`
- 旧 `reserved` -> `cleaning_reserved`

## 5. 状态来源拆分

### 5.1 旧系统问题

旧系统里至少有三种状态被混用：

1. `hy_store.status`
2. `hy_carport.status`
3. `reservationPopup.vue` 动态拼出来的 slot 状态

### 5.2 新系统要求

新系统必须满足：

- 门店营业状态只决定“门店是否开放”
- 房间实时状态只决定“房间当前是否可用”
- 预约时段状态只决定“某个时间片是否可预约”

三者不能共用同一个数字字段。

## 6. 建议的日志模型

为支持后续审计和重放，建议新增 `room_state_logs`：

- `room_id`
- `from_state`
- `to_state`
- `event`
- `operator_type`
- `operator_id`
- `source_module`
- `remark`
- `occurred_at`

## 7. 迁移注意事项

1. 旧用户端只识别 `0/1/2/3`，迁移初期需要做兼容映射。
2. 旧商户端看板依赖 `4/5/6`，新系统必须在商户端接口里保留这些语义。
3. 订单结束后是否一律进入 `pending_cleaning`，需要在业务上最终确认，但现有 B 端看板已经有这个状态。
