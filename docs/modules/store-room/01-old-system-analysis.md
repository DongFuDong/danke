# 门店与房间模块旧系统分析

## 1. 文档目标

本文件用于给后续 C 阶段实现任务提供可直接复用的上下文，聚焦旧系统里门店、房间、房间分类、价格、房态、初始化逻辑的真实入口、真实字段和真实耦合点。

本文件的证据来源：

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/Alliance.php`
- `superEggshell-server/application/api/controller/Store.php`
- `superEggshell-server/application/api/controller/Company.php`
- `superEggshell-server/application/api/controller/Carport.php`
- `superEggshell-server/application/common/service/GenerateStoreService.php`
- `superEggshell-user/pages/index/index.vue`
- `superEggshell-user/pages/store/index.vue`
- `superEggshell-user/pages/store/list.vue`
- `superEggshell-user/pages/subpackage1/store/detail.vue`
- `superEggshell-user/components/reservationPopup.vue`
- `supereggshell-boss/pages/board/board.vue`
- `supereggshell-boss/pages/subpackage2/board/deviceManage.vue`
- `supereggshell-boss/pages/subpackage2/board/roomDetail.vue`
- `supereggshell-boss/pages/subpackage1/home/myStore/setStore.vue`

## 2. 旧系统核心入口

### 2.1 用户端入口

- `Index::store()` / `Index::storeDetail()`
  - 返回门店列表、门店详情、门店图片、距离、充值活动、WiFi、用户在该加盟商下的余额。
- `Index::carport()` / `Index::carportDetail()`
  - 返回房间列表、房间详情、当前价格、当前订单、免押套餐、会员日覆盖价格。
- `Index::carportChooseList()`
  - 返回“按分类分组的房间选择弹层”，旧页面 `pages/store/index.vue` 直接依赖它。
- `Index::carportEditDetail1()`
  - 返回房间编辑详情、`wash_price_list`、关联储物柜、二维码。

### 2.2 商户端入口

- `Alliance::index()`
  - 返回当前门店上下文、`store_id`、`store_name`、`store_status`、`auth`、`auth_list`。
- `Alliance::index2()`
  - 返回看板首页摘要，包括 `show_notice_flag`、`expire_days`、`notice_content`、`total/card/game/recharge/zq/qp/tai_time`。
- `Alliance::carportPageList()`
  - 返回 B 端房间列表、房态、当前订单摘要、最近结束时间、分类信息。
- `Alliance::storeDetail()` / `Alliance::storeEdit()`
  - 返回和修改商户端门店配置、图片、地图引导图、OAuth 绑定状态、营业时间、保洁设置等。
- `Store::carportCate()` / `Store::carportCateEdit()`
  - 返回和维护房间分类及分时段价格规则。

### 2.3 平台后台入口

- `admin/Company::storePrice*`
  - 维护 `hy_store_price`，即免押/套餐价。
- `admin/Vip::dayEdit()`
  - 维护 `hy_member_day`，即会员日价格覆盖。

### 2.4 初始化入口

- `GenerateStoreService::createStore()`
- `GenerateStoreService::createCarport()`

这两个方法决定了旧系统新开门店时会自动创建哪些分类、房间、价格段和设备。

## 3. 旧表用途总表

以下 7 张表是本模块后续迁移必须覆盖的最小集合。

| 旧表 | 旧用途 | 旧系统证据 | 迁移结论 |
|---|---|---|---|
| `hy_store` | 门店主体、门店资料、门店配置、第三方绑定、营业开关、保洁配置 | `Index::storeDetail()`、`Alliance::storeDetail()`、`Alliance::storeEdit()`、`setStore.vue` | 新系统必须拆成 `Store` 主体 + `StoreConfig` + `StoreMedia/GuideMedia` + `StoreThirdPartyBinding` |
| `hy_store_pic` | 门店图片和地图引导图，`type=0` 门头图，`type=1` 地图引导图 | `Index::storeDetail()`、`Alliance::storeDetail()`、`Alliance::storeEdit()` | 新系统不能继续和 `hy_store` 混存，应独立为媒体资源表 |
| `hy_carport` | 房间/台位主体，旧系统里“房间”基本等于 `carport` | `Index::carport()`、`Index::carportDetail()`、`Alliance::carportPageList()`、`GenerateStoreService::createCarport()` | 新系统命名统一为 `Room`，保留旧 `carport_id` 作为迁移映射 |
| `hy_carport_cate` | 房间分类，承载 `name/type/room_type/status` 和旧基础价格字段 | `Store::carportCate()`、`Store::carportCateEdit()` | 新系统应映射为 `RoomCategory`，价格不要继续和分类强耦合 |
| `hy_wash_price` | 分时段价格规则，含押金、最低消费、免押档位、时段 | `Index::carportChooseList()`、`Index::carportDetail()`、`Store::carportCateEdit()` | 新系统应拆为 `PriceRule`/`PriceSegment` |
| `hy_store_price` | 免押/套餐价，按门店和类型维护 `plan_name/plan_time/plan_price` | `Index::carportDetail()`、`Client::createOrder*()`、`Prebook::*()`、`admin/Company::storePrice*()` | 新系统应作为 `PackagePricePlan`，不能继续挂在门店详情里直接拼装 |
| `hy_member_day` | 会员日价格覆盖，按 `store_id + week/day` 匹配当前日期，覆盖基础价格 | `Index::carport()`、`Index::carportDetail()`、`admin/Vip::dayEdit()` | 新系统应作为 `MemberDayRule`，明确优先级和生效日历 |

## 4. 旧状态值

### 4.1 门店状态 `hy_store.status`

`Alliance::index()` 和 `Alliance::index2()` 已明确旧状态值：

- `1` = `维修升级`
- `2` = `营业中`
- `3` = `暂停营业`

用户端首页在选默认门店时使用 `status !== 1 && status !== 3` 作为“优先可营业门店”，等价于优先选择 `2`。

### 4.2 房间状态 `hy_carport.status`

用户端和商户端对同一个字段的展示口径并不完全一致。

用户端 `pages/subpackage1/store/detail.vue` 依赖：

- `0` = 空闲中
- `1` = 已使用/进行中
- `2` = 维护中
- `3` = 装修中

商户端 `board.vue` / `deviceManage.vue` 依赖：

- `0` = 空闲
- `1` = 对局中
- `2` = 维修
- `3` = 装修
- `4` = 锁台
- `5` = 清洁中
- `6` = 待保洁

结论：

- 新系统必须把 `RoomState` 设计成独立枚举，不能再让各页面自己解释数字。
- 用户端可见状态是商户端状态的一个子集，不能共用一套直接透传的展示文案。

### 4.3 预约时段状态

`reservationPopup.vue` 不是直接使用 `hy_carport.status`，而是自己在前端生成 slot 状态：

- `available`
- `sold`
- `reserved`

旧前端约定：

- `sold` = 已售/不可预订
- `reserved` = 预留保洁

这说明“房间实时状态”和“预约时段状态”在新系统里必须分成两套模型。

## 5. 旧价格字段含义

### 5.1 `hy_carport_cate` 上的旧基础字段

旧代码长期同时使用以下字段：

- `base_time`
- `base_price`
- `over_price`
- `yajin`

这些字段在旧系统里既像“分类默认价格”，又会被 `wash_price` 和 `member_day` 覆盖，职责不清。

### 5.2 `hy_wash_price` 的字段含义

`Store::carportCateEdit()`、`Index::carportDetail()`、`GenerateStoreService::createCarport()` 可确认这些字段语义：

- `start`, `end`: 时段起止
- `second_interval`: 当前时段覆盖的秒数
- `price`: 该时段每小时价格
- `price_per_second`: 每秒价格，旧代码里是“分/秒”
- `yajin`: 押金
- `min_spend`: 最低消费金额
- `min_spend_time`: 按 `min_spend / price_per_second` 推导出的最小时长
- `no_deposit_list`: 免押档位列表，旧默认值是 `[1..9]`
- `base_price`, `over_price`: 旧字段仍在表里，但实际大量逻辑已经改成直接用 `price`

结论：

- 旧系统对 `price` 与 `base_price` 的语义存在历史混用，新系统必须统一一套口径。
- `no_deposit_list` 的单位在旧代码里存在“小时/分钟”混读现象，见 `Client`/`Prebook` 相关逻辑，需要单列为迁移风险。

### 5.3 `hy_store_price`

从 `admin/Company::storePriceEdit()` 和 `Index::carportDetail()` 可确认：

- `plan_name`: 套餐名称
- `plan_time`: 套餐时长，旧后台文案是“时长（分）”
- `plan_price`: 套餐价格
- `type`: 对应房间类型（台球/棋牌）
- `status`: 是否可售

用途：

- 用户端开台/预约时用于“免押套餐”
- 订单会记录 `store_price_id`

### 5.4 `hy_member_day`

从 `Index::carport()`、`Index::carportDetail()` 和 `admin/Vip::dayEdit()` 可确认：

- 按 `store_id` 命中
- 通过 `week` 或 `day` 判断今天是否是会员日
- 命中后直接覆盖：
  - `base_price`
  - `time`
  - `over_price`

结论：

- 旧系统的会员日不是一条通用营销规则，而是价格覆盖规则。

## 6. 初始化逻辑

`GenerateStoreService::createStore()` / `createCarport()` 已确认：

- 门店默认：
  - `store.status = 1`
  - `battery_warning_value = 10`
  - `store.type` 按是否有台球/棋牌列表拼成 `1`、`2`、`1,2`
- 自动创建分类：
  - 台球分类：`name=台球`, `type=1`
  - 棋牌分类：`name=棋牌`, `type=2`
- 自动创建 2 个分时段价格：
  - `00:00:00 -> 12:00:00`
  - `12:00:00 -> 00:00:00`
- 默认价格模板：
  - `price = 30`
  - `price_per_second = 0.8333`
  - `yajin = 100`
  - `min_spend = 30`
  - `min_spend_time = 3600`
  - `second_interval = 43200`
  - `no_deposit_list = [1..9]`
- 自动命名房间：
  - 台球 `A01`, `A02`, ...
  - 棋牌 `Q01`, `Q02`, ...

## 7. 用户端依赖字段

### 7.1 首页和门店列表

`pages/index/index.vue`、`pages/store/list.vue` 依赖：

- `id`
- `storeName/store_name`
- `status`
- `lat`, `lng`
- `address`
- `distance`

### 7.2 门店详情

`Index::storeDetail()` 返回且用户端实际依赖：

- `storeName/store_name`
- `address`
- `wifiName`, `wifiPassword`
- `cover`
- `pics`
- `map_pics`
- `balance`
- `recharge`
- `store_type`
- `carport_types`

### 7.3 房间列表与房间详情

`pages/store/index.vue`、`pages/subpackage1/store/detail.vue`、`reservationPopup.vue` 依赖：

- `id`
- `carportName/carport_name`
- `cover`, `pic`, `covers`
- `type`
- `carport_cate_id`
- `cate_name`, `cate_type`
- `status`
- `specs`, `spec_names`
- `wash_price`
- `basic_price.yajin/base_time/base_price`
- `base_time`, `base_price`, `over_price`
- `price_per_second`
- `min_spend`
- `yajin`
- `no_deposit_list`
- `no_deposit_data_list`
- `store_price`
- `booked_times`
- `orders`

## 8. 商户端依赖字段

### 8.1 首页和看板

`Alliance::index()`、`Alliance::index2()`、`board.vue` 依赖：

- `store_id`
- `store_name`
- `store_status`
- `auth`
- `auth_list`
- `show_notice_flag`
- `expire_days`
- `notice_content`
- `total/card/game/recharge/zq/qp/tai_time`

### 8.2 房间看板与设备管理

`Alliance::carportPageList()`、`deviceManage.vue`、`roomDetail.vue` 依赖：

- `id`
- `carport_name`
- `status`, `status_text`
- `cate_name`
- `room_type`
- `spec_names`
- `orders_id`
- `member`
- `card`
- `platform`
- `order_amount`
- `order_duration`
- `order_start_time`
- `order_end_time`
- `last_order_end_time`

### 8.3 商户门店设置页

`Alliance::storeDetail()` / `storeEdit()`、`setStore.vue` 依赖：

- `cover`
- `pics`
- `map_pics`
- `store_qrcode`
- `manager_qrcode`
- `useRecharge`
- `tqBookFlag`
- `qbBookFlag`
- `overClean`
- `batteryWarningValue`
- `cleanPhone1/2/3`
- `cleanStart1/2/3`
- `cleanEnd1/2/3`
- `cleaner1/2/3`
- `ballmissReturnDepositFlag`
- `tqBusinessTimeFlag`
- `tqBusinessStart`
- `tqBusinessEnd`
- `qpBusinessTimeFlag`
- `qpBusinessStart`
- `qpBusinessEnd`
- `douyinStoreId`
- `mtStoreId`
- `mjOrgId`
- `timingReturnFlag`
- `initTempVal`
- `showTimingFlag`
- `timingNoDeposit`
- `showAd`

## 9. 旧系统主要问题

1. `hy_store` 同时承载主体、运营配置、媒体引用、第三方绑定和营业时间。
2. `hy_carport_cate` 与 `hy_wash_price` 共同承担价格真相，且 `price` / `base_price` 语义不统一。
3. `hy_carport.status` 在用户端和商户端展示口径不同。
4. 预约时段状态和房间状态混在前端临时逻辑里。
5. `hy_store_price`、`hy_member_day` 都会覆盖价格，但旧代码没有明确优先级文档。
6. 初始化逻辑写死在服务里，没有统一的“门店模板/房间模板/价格模板”概念。
