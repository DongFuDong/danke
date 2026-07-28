# M-FE-01 商户端扩展运营页面迁移波次计划

## 总览
- 迁移基线：`merchantSession + storeContext + semantic permissions`
- 页面分组：`store/**`、`device/**`、`wallet/**`、`statistic/**`、`cleaning/**`、`collab/**`
- 交付原则：新 SDK 可直连优先，缺失能力用 `src/api` compat wrapper 补口，页面只消费 DTO

## 波次一：门店配置
### 页面清单
- `src/pages/store/index.vue`
- `src/pages/store/profile.vue`
- `src/pages/store/business.vue`
- `src/pages/store/rooms.vue`
- `src/pages/store/pricing.vue`

### 依赖接口
- `storeApi.detail/update/media/updateMedia/businessHours/updateBusinessHours`
- `roomApi.list/categories/detail`
- `priceRuleApi.listPackagePricePlans/listSegmentRules`

### 角色差异
- 加盟商、店长：可编辑
- 员工：默认只读，编辑是否开放仅看语义权限
- 保洁：无页面权限

### 回归范围
- 切门店后门店资料、房间列表、价格摘要同步切换
- 修改营业状态/资料后不影响首页、房态、订单主闭环
- 无权限门店进入时走统一空态

## 波次二：设备
### 页面清单
- `src/pages/device/index.vue`
- `src/pages/device/public.vue`
- `src/pages/device/video.vue`
- `src/pages/device/access.vue`
- `src/pages/device/room-debug.vue`
- `src/pages/device/projector-remote.vue`
- `src/pages/device/monitor-view.vue`

### 依赖接口
- `deviceApi` compat wrapper
- 设备列表/绑定/编辑/状态查询
- 房间/门店级设备开关
- 监控播放地址与 token
- 投影红外遥控
- K500/调试相关详情与保存

### 角色差异
- 加盟商、店长：设备配置 + 控制 + 调试
- 员工：以查看和操作为主，是否可调试取决于权限
- 保洁：不开放设备管理页

### 回归范围
- 当前门店切换后设备列表、监控、调试房间一致切换
- 所有设备动作都经过 `DeviceActionPanel`
- 房态页已有设备相关入口不回退

## 波次三：财务与统计
### 页面清单
- `src/pages/wallet/index.vue`
- `src/pages/wallet/withdraw.vue`
- `src/pages/wallet/ledger.vue`
- `src/pages/wallet/withdraw-records.vue`
- `src/pages/statistic/index.vue`
- `src/pages/statistic/orders.vue`
- `src/pages/statistic/store-ranking.vue`

### 依赖接口
- `walletApi.getWalletSummary/listLedger/listWithdrawRequests/createWithdrawRequest`
- `statisticApi` compat wrapper
- `storeApi.dashboard`
- `merchantOrderApi.list`

### 角色差异
- 加盟商：全部可见
- 店长：按 finance / pricing 语义权限开放
- 员工：默认只读统计摘要，不开放提现
- 保洁：无权限

### 回归范围
- 钱包请求必须跟随当前门店 `storeId`
- 提现校验、流水分页、排行筛选统一通过 DTO 呈现
- 最小运营闭环首页摘要、订单数据不被统计页逻辑污染

## 波次四：保洁与员工协同
### 页面清单
- `src/pages/cleaning/index.vue`
- `src/pages/cleaning/detail.vue`
- `src/pages/collab/staff.vue`
- `src/pages/collab/visitors.vue`
- `src/pages/collab/visitor-detail.vue`
- `src/pages/collab/reminders.vue`

### 依赖接口
- `cleaningApi` compat wrapper
- `collabApi` / `visitorApi` compat wrapper
- 旧端提醒配置能力

### 角色差异
- 保洁：只开放 `cleaning/**`
- 员工：开放保洁任务查看、客户入口查看；账号管理只读
- 店长、加盟商：可见员工权限展示、访客维护、提醒设置

### 回归范围
- 清洁开始/完成后房态看板同步刷新
- 清洁页中的设备辅助动作统一走动作面板
- 员工/访客入口不影响核心订单和设备链路

## DTO / 组件复用
- `StatisticChartDTO`
- `StoreProfileView`
- `StoreRoomListItem`
- `PriceRuleSummaryCard`
- `DeviceBindingCard`
- `DeviceStatusCard`
- `MonitorStreamView`
- `CleaningTaskCard`
- `EmployeeAccountCard`
- `VisitorCard`
- `RevenueSummaryCard`
- `WalletFlowItem`
- `DeviceActionPanel`
- `StoreSwitchBar`
- `PermissionEmptyState`

## 回归清单
- 登录恢复
- 切门店后首页/房态/订单仍读取同一 current store
- 权限不足页统一进入 `PermissionEmptyState`
- 新页面返回后不污染核心 store 状态
- 主闭环 `登录 -> 切门店 -> 工作台 -> 房态 -> 订单 -> 基础动作` 保持可用
- 页面级统一行为已补齐到主要迁移页：分页页支持下拉刷新 / 上拉加载，入口页支持下拉刷新 / 错误重试 / 当前门店重载

## 遗留问题
- 设备/统计/协同部分页面仍有少量历史兼容字段，需要后续逐页收口
- 扩展运营页迁移文档已补齐，但商户端独立发布资料仍未单列 `docs/release/*`
- 真实联调账号、角色样本和设备/财务沙箱数据仍需补齐，当前以 `typecheck` / `test` / `qa:release` 和页面壳验收为主
