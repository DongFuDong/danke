# 加盟商与商户模块权限映射

## 旧系统依据

### 1. 旧权限真相

旧系统权限主要来自：

- `hy_staff_auth.auth`
- `Alliance::index()` / `storeStat()` 输出的 `auth`、`auth_list`
- 商户前端页面中的 `authList.includes("数字")`

也就是说：

1. 权限真相是每个 `staff_id + store_id` 一条 CSV 数字串。
2. 前端自己解释数字码。
3. 菜单、API、按钮、导出、字段权限没有分层。

### 2. 已确认出现在旧页面/旧数据中的数字权限码

#### 2.1 当前商户首页与常用页面确认使用的首批权限码

- `1`
- `11`
- `12`
- `20`
- `21`
- `22`
- `24`
- `25`
- `26`
- `27`
- `31`
- `32`
- `33`
- `34`
- `35`
- `36`
- `37`
- `38`

#### 2.2 旧数据中还出现但当前页面未完全证明用途的权限码

- `23`
- `41`
- `42`
- `43`
- `44`

### 3. 旧权限模型的问题

1. 页面显示权限和接口权限没有分开。
2. 数字权限码没有稳定命名空间。
3. 不能表达字段脱敏、导出权限、敏感财务权限。
4. 门店范围与权限码是两套分散逻辑。

## 新系统设计

### 1. 新权限真相表

建议统一由以下表承载：

- `merchant_roles`
- `merchant_permissions`
- `merchant_role_permissions`
- `merchant_user_roles`
- `merchant_menus`
- `legacy_permission_mappings`
- `merchant_permission_change_logs`

### 2. 新权限编码规则

建议命名规范：

- 菜单：`merchant.menu.<domain>.<resource>`
- API/动作：`merchant.<domain>.<resource>.<action>`

例如：

- `merchant.menu.dashboard.stats`
- `merchant.dashboard.stats.view`
- `merchant.store.config.update`
- `merchant.finance.withdraw.apply`

### 3. 旧数字权限码到新权限编码的首批映射

| 旧码 | 旧含义（当前判断） | 新菜单权限 | 新接口/按钮权限建议 |
|---|---|---|---|
| `1` | 首页统计 | `merchant.menu.dashboard.stats` | `merchant.dashboard.stats.view` |
| `11` | 卡项/卡券配置 | `merchant.menu.marketing.cards` | `merchant.marketing.card.view`、`merchant.marketing.card.update` |
| `12` | 充值套餐配置 | `merchant.menu.marketing.recharge` | `merchant.marketing.recharge.view`、`merchant.marketing.recharge.update` |
| `20` | 价格规则 | `merchant.menu.pricing.rules` | `merchant.pricing.rule.view`、`merchant.pricing.rule.update` |
| `21` | 门店配置 | `merchant.menu.store.config` | `merchant.store.config.view`、`merchant.store.config.update` |
| `22` | 会员管理 | `merchant.menu.member.manage` | `merchant.member.view`、`merchant.member.update` |
| `24` | 保洁管理 | `merchant.menu.cleaning.manage` | `merchant.cleaning.task.view`、`merchant.cleaning.task.assign` |
| `25` | 助教管理 | `merchant.menu.coach.manage` | `merchant.coach.view`、`merchant.coach.update` |
| `26` | 助教订单 | `merchant.menu.coach.orders` | `merchant.coach.order.view`、`merchant.coach.order.update` |
| `27` | 访客/到访管理 | `merchant.menu.visitor.manage` | `merchant.visitor.view`、`merchant.visitor.update` |
| `31` | 房间/台位管理 | `merchant.menu.room.manage` | `merchant.room.view`、`merchant.room.update` |
| `32` | 公共设备管理 | `merchant.menu.device.public` | `merchant.device.public.view`、`merchant.device.public.update` |
| `33` | 监控设备管理 | `merchant.menu.device.video` | `merchant.device.video.view`、`merchant.device.video.update` |
| `34` | 门禁管理 | `merchant.menu.device.access` | `merchant.device.access.view`、`merchant.device.access.update` |
| `35` | 柜体/柜门管理 | `merchant.menu.device.cupboard` | `merchant.device.cupboard.view`、`merchant.device.cupboard.update` |
| `36` | 泰拟/提醒配置 | `merchant.menu.store.taini_notice` | `merchant.store.taini_notice.view`、`merchant.store.taini_notice.update` |
| `37` | K500/中控设备管理 | `merchant.menu.device.k500` | `merchant.device.k500.view`、`merchant.device.k500.update` |
| `38` | 设备调试 | `merchant.menu.device.debug` | `merchant.device.debug.view`、`merchant.device.debug.manage` |

### 4. 第二批旧权限码映射建议

| 旧码 | 当前理解 | 建议新权限 |
|---|---|---|
| `23` | 会员余额调整或会员资金动作 | `merchant.member.balance.adjust` |
| `41` | 房态/开台类动作 | `merchant.room.board.start` |
| `42` | 监控观看/查看动作 | `merchant.device.video.watch` |
| `43` | 设备控制动作 | `merchant.device.public.control` |
| `44` | 旧数据中出现，具体语义未冻结 | 待确认 |

### 5. 建议的菜单分组

1. 工作台
   - 首页统计
2. 营销
   - 卡项/卡券
   - 充值套餐
3. 门店运营
   - 门店配置
   - 价格规则
   - 房间管理
   - 会员管理
   - 访客管理
   - 保洁管理
   - 助教管理
   - 助教订单
4. 设备
   - 公共设备
   - 视频监控
   - 门禁
   - 柜体
   - K500
   - 调试

### 6. 兼容输出规则

#### 6.1 旧 `auth`

旧逻辑里：

- `auth = 1` 常被当成全权限
- `auth = 0` 再配合 `authList`

新系统建议：

- 只有在“当前 membership 对当前上下文拥有全量 franchisee_admin 风格权限”时，兼容层才输出 `auth = 1`
- 其他情况统一输出 `auth = 0`，并通过 `legacy_permission_mappings` 生成 `authList`

#### 6.2 旧 `authList`

要求：

- 只在兼容适配器生成
- 保持稳定顺序
- 输出字符串数组，与旧前端习惯一致

### 7. 权限与数据范围必须分离

是否允许执行动作，最终必须同时满足：

1. 有对应权限码
2. membership 状态可用
3. 目标门店在 `merchant_user_store_scopes` 内
4. 门店/加盟商生命周期允许当前动作

不能再出现“有 `authList` 就默认能操作任何门店”的旧模式。

## 待确认问题

1. `44` 的业务语义目前仍不清楚，需要从更多旧页面或线上数据补证据后再冻结映射。
2. 退款、余额调整、远程设备控制这类高风险动作，后续很可能需要比菜单权限更细的按钮级权限清单，仍需补一轮动作 inventory。
3. 兼容层是否还要继续输出 `auth = 1`，还是统一只输出 `authList`，需要在商户端页面迁移策略冻结前确认。
