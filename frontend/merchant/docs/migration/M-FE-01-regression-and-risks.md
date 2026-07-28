# M-FE-01 商户端扩展运营页面回归与遗留清单

## 本波修改文件列表
- `docs/migration/M-FE-01-wave-plan.md`
- `docs/migration/M-FE-01-regression-and-risks.md`
- `src/pages/store/index.vue`
- `src/pages/store/profile.vue`
- `src/pages/store/business.vue`
- `src/pages/store/rooms.vue`
- `src/pages/store/pricing.vue`
- `src/pages/device/index.vue`
- `src/pages/device/public.vue`
- `src/pages/device/video.vue`
- `src/pages/device/access.vue`
- `src/pages/device/monitor-view.vue`
- `src/pages/device/room-debug.vue`
- `src/pages/device/projector-remote.vue`
- `src/pages/wallet/index.vue`
- `src/pages/wallet/withdraw.vue`
- `src/pages/wallet/ledger.vue`
- `src/pages/wallet/withdraw-records.vue`
- `src/pages/statistic/index.vue`
- `src/pages/statistic/orders.vue`
- `src/pages/statistic/store-ranking.vue`
- `src/pages/cleaning/index.vue`
- `src/pages/cleaning/detail.vue`
- `src/pages/collab/staff.vue`
- `src/pages/collab/visitors.vue`
- `src/pages/collab/visitor-detail.vue`
- `src/pages/collab/reminders.vue`

## 本波页面清单
### 波次一
- `store/index`
- `store/profile`
- `store/business`
- `store/rooms`
- `store/pricing`

### 波次二
- `device/index`
- `device/public`
- `device/video`
- `device/access`
- `device/room-debug`
- `device/projector-remote`
- `device/monitor-view`

### 波次三
- `wallet/index`
- `wallet/withdraw`
- `wallet/ledger`
- `wallet/withdraw-records`
- `statistic/index`
- `statistic/orders`
- `statistic/store-ranking`

### 波次四
- `cleaning/index`
- `cleaning/detail`
- `collab/staff`
- `collab/visitors`
- `collab/visitor-detail`
- `collab/reminders`

## 角色差异说明
- 加盟商：四波能力默认最全
- 店长：与加盟商接近，但仍受 `page.*` / `action.*` 语义权限约束
- 员工：默认偏只读，不开放提现、门店高风险编辑、设备高风险调试
- 保洁：只开放 `cleaning/**`，其余域统一走无权限空态

## 组件复用清单
- `DeviceActionPanel`
- `StoreSwitchBar`
- `WorkbenchMetricCard`
- `PermissionEmptyState`
- `SectionCard`
- `BoardRoomCardPanel`
- `MerchantOrderCardPanel`

## DTO 复用清单
- `RevenueSummaryCard`
- `WalletFlowItem`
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

## 回归清单
### 每波通用
- 登录恢复成功
- 切门店后首页、房态、订单读取同一 current store
- 权限不足页进入 `PermissionEmptyState`
- 新页面返回后不污染核心 store 状态
- 页面级下拉刷新、错误重试、当前门店重载已在主要迁移页统一

### 波次一专项
- 门店资料、营业状态、房间列表、价格摘要按当前门店加载
- 编辑成功后详情刷新，首页/房态不脏

### 波次二专项
- 设备绑定、状态、控制、监控、调试页都跟随当前门店/房间
- 动作面板触发后状态刷新正确

### 波次三专项
- 钱包余额、流水、提现记录分页正常
- 营收图表、订单统计、门店排行使用统一 DTO 映射

### 波次四专项
- 保洁任务开始/完成刷新房态
- 员工权限展示与 session 权限一致
- 访客维护入口与详情链路可走通

### 主闭环不回退
- `登录 -> 切门店 -> 工作台 -> 房态 -> 订单 -> 基础动作` 仍是上线门槛

## 遗留问题
- 扩展页尚未形成独立 `docs/release/*` 发布资料
- 高频分页页已补齐下拉刷新/上拉加载：`wallet/ledger`、`wallet/withdraw-records`、`collab/visitors`、`collab/visitor-detail`
- 入口页已补齐下拉刷新 / 错误重试：`store/index`、`store/profile`、`store/business`、`store/rooms`、`store/pricing`、`device/index`、`device/public`、`device/video`、`device/access`、`device/monitor-view`、`device/room-debug`、`device/projector-remote`、`wallet/index`、`wallet/withdraw`、`statistic/index`、`statistic/orders`、`statistic/store-ranking`、`cleaning/index`、`cleaning/detail`、`collab/staff`、`collab/reminders`
- 仍需后续继续裁剪少量历史兼容字段和旧接口返回口径
- 少数页面仍有历史兼容字段和旧接口返回口径，需要后续逐步继续裁剪
- 真实联调数据与角色样本仍需补齐，当前已通过 `npm run typecheck`、`npm run test`、`npm run qa:release`
