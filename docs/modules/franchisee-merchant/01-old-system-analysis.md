# 加盟商与商户模块旧系统分析

## 旧系统依据

### 1. 分析目标

本文件用于固定 C18 所需的旧系统证据集，避免后续大模型在实现加盟商、商户、门店、权限、分润、提现相关功能时，重复从零翻控制器、旧页面和旧表。

本文件的直接依据来自：

- 总设计文档《超级蛋壳_新系统完整设计文档.md》中的 B19、B20、B21、B22、B23、B24、B25
- 执行计划《超级蛋壳VibeCoding系统更新执行计划.md》中 B19-B25 对 C 阶段的约束
- 以下旧系统入口文件

### 2. 必须纳入分析的旧系统入口

#### 2.1 后端入口

- `superEggshell-server/application/api/controller/Base.php`
- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/Alliance.php`
- `superEggshell-server/application/api/controller/Company.php`
- `superEggshell-server/application/api/controller/Financial.php`
- `superEggshell-server/application/api/service/MemberOnlineRecordService.php`
- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/common/controller/Wechat.php`
- `superEggshell-server/application/common/controller/Cron.php`

#### 2.2 商户端页面入口

- `supereggshell-boss/pages/login/login.vue`
- `supereggshell-boss/pages/home/home.vue`
- `supereggshell-boss/pages/my/my.vue`
- `supereggshell-boss/pages/subpackage2/myStore/myStore.vue`
- `supereggshell-boss/pages/subpackage1/home/myStore/setStore.vue`

### 3. 旧控制器/服务职责拆解

| 旧文件 | 关键方法 | 当前职责 | 当前问题 |
|---|---|---|---|
| `Base.php` | `initialize()` | 同时处理用户端 token、商户端 token、体验门店 `STORE_AUTHCODE`、微信配置初始化 | 用户鉴权与商户鉴权混在一个基类；`current_store`、角色、登录域都在这里被隐式推导 |
| `Index.php` | `comList()` | 根据账号返回可选加盟商列表 | “账号可登录哪些加盟商”没有独立模型，仍靠 `staff + com` 即时拼装 |
| `Index.php` | `storeLogin()` | 商户账号登录、密码校验、微信 code 换 openid、登录 token 生成 | 登录、加盟商选择、微信绑定、session、当前门店上下文混在一个接口 |
| `Index.php` | `storeCleaningLogin()` | 保洁独立登录 | 保洁仍是独立登录分支，不在统一商户身份体系中 |
| `Index.php` | `resetPassword()` | 商户端密码找回/重置 | 账号凭据与身份域未拆分 |
| `Alliance.php` | `index()`、`index2()`、`storeStat()` | 商户首页、首页汇总、当前门店上下文、权限串输出 | 首页、权限、当前门店、经营数据耦合严重 |
| `Alliance.php` | `store()`、`storeDetail()`、`storeEdit()` | 门店列表、门店详情、门店信息/配置修改 | 门店资料、门店配置、第三方绑定、业务开关都直接写旧表 |
| `Alliance.php` | `withdraw()`、`agentWithdraw()`、`withdrawLog()`、`agentWithdrawLog()` | 加盟商/代理商提现申请与记录查询 | 钱包、提现、代理商账、手续费配置仍散在控制器 |
| `Alliance.php` | `coupon()`、`card()`、`sendCoupon()`、`sendCard()` | 商户发券、发卡、卡券查询 | 商户运营能力与权限、门店范围没有统一边界 |
| `Alliance.php` | `storeSimpleInfo()`、`balanceRecordList()`、`onlineRecordList()` | 商户端门店信息、余额流水、线上记录统计 | 运营、财务、统计接口混杂 |
| `Company.php` | `alliance()`、`allianceEdit()`、`allianceChange()` | 平台侧加盟商增删改查、状态变更 | 加盟商主体、代理关系、合同状态没有领域拆分 |
| `Company.php` | `store*()` | 平台侧门店管理 | 门店主体和门店配置耦合在一起 |
| `Company.php` | `balance()`、`apply()`、`audit()` | 平台侧加盟商余额调整、加盟申请、审核 | 资金动作与主体审核在同控制器 |
| `Financial.php` | `manageInfo()` | 商户端资金首页、提现口径、当前门店信息拼装 | 钱包口径依赖 `hy_com.balance`，还会混入第三方已完成订单金额 |
| `Financial.php` | `storeList()` | 门店切换辅助列表 | 当前门店上下文仍走页面和接口各自维护 |
| `Financial.php` | `balanceDetail()`、`reportDaily*()` | 余额流水与经营报表 | 报表口径与资金口径没有统一指标中心 |
| `MemberOnlineRecordService.php` | `add()` | 线上收入记录、平台分成、代理分成写入 | 代理分润仍从 `hy_staff_store.rate` 读取，权限表和分润规则耦合 |
| `Price.php` | `orderRefund()`、`orderRefundToBalance()` | 用户钱包退款、订单金额拆分 | 用户钱包、退款、计费、订单回写耦合；虽非商户主入口，但影响商户财务口径 |
| `Wechat.php` | `getSessionKey()` | 用户端/商户端共用微信 code2session，靠 `type` 区分 | 适配器复用，但登录域没有彻底分离 |
| `Cron.php` | 超时订单、余额相关定时任务 | 定时处理旧订单、旧余额、旧状态 | 生命周期、订单、资金仍靠旧任务直接兜底 |

### 4. 旧页面耦合点

| 页面 | 旧页面行为 | 暴露的问题 |
|---|---|---|
| `login.vue` | 先调 `comList` 取加盟商选项，再调 `storeLogin`；登录后写入 `token`、`franchiseeData`、`store_id` 到本地存储 | “账号选项 -> 登录 -> 当前门店上下文”是前端拼流程，不是后端标准契约 |
| `home.vue` | 依赖 `franchiseeData.auth`、`franchiseeData.authList.includes("数字")`、`storeId`、`storeName` 控制首页菜单与工具区 | 菜单和按钮权限是前端自己解释旧数字码 |
| `my.vue` | 依赖资金页摘要、提现限制、`login_type`、`store_id`、`franchiseeData` | 商户个人中心和资金中心没有清晰边界 |
| `myStore.vue` | 读取门店列表、切换门店后直接重写本地 `store_id` 并广播 `storeChaged` | 当前门店上下文主要由前端存储驱动 |
| `setStore.vue` | 修改门店封面、团购 ID、业务开关、保洁电话、营业时段等大量字段 | 门店资料、门店配置、第三方绑定、保洁配置全部落在一个页面和一张表上 |

### 5. 必须明确记录的旧表用途

以下旧表是 C18 验收硬要求，后续实现和迁移不能省略：

| 旧表 | 用途 | 旧系统中的证据 | 为什么必须拆分 |
|---|---|---|---|
| `hy_com` | 加盟商主体表，同时还塞了余额、代理字段、费率、收款信息 | `Company.php`、`Financial.php`、`Alliance.php` 都直接读取 `balance`、`agent_balance`、`withdraw_ratio`、`agent_id` | 主体、代理关系、结算规则、钱包真相混表 |
| `hy_staff` | 商户端账号表 | `Base::initialize()`、`Index::storeLogin()` 直接读取 `account_type`、`session_key`、`wx_last_store_id` | 登录身份、岗位、最近门店、微信绑定、session 混在一行 |
| `hy_staff_auth` | 按 `staff_id + store_id` 存一串 CSV 数字权限码 | `Alliance::index()` / `storeStat()` 输出 `auth`、`auth_list`；页面用 `authList.includes("数字")` | 菜单、接口、按钮、导出、字段权限无法分层 |
| `hy_staff_store` | 商户账号与门店关系，同时包含代理抽点 `rate` | `MemberOnlineRecordService::add()` 用它计算代理分润 | 门店范围和结算规则混表 |
| `hy_store` | 门店主体、门店资料、门店配置、第三方绑定、业务开关、保洁配置 | `Alliance.php` 和 `setStore.vue` 读写大量门店字段 | 主体、配置、生命周期、第三方绑定没有解耦 |
| `hy_com_balance` | 加盟商/代理商余额流水 | 商户提现和后台余额调整会写入这里 | 旧系统虽然有流水，但当前余额真相仍散落在 `hy_com.balance` / `agent_balance` |
| `hy_com_commission` | 佣金/分润记录 | `Company.php`、`Alliance.php` 汇总佣金金额 | 应结算分录和实际钱包入账没有区分 |
| `hy_com_withdraw` | 提现申请与提现记录 | `Alliance::withdrawLog()`、`agentWithdrawLog()` 查询这里 | 提现申请、审核、打款、状态回写没有独立模型 |

### 6. 旧流程梳理

#### 6.1 商户登录与加盟商选择流程

1. 商户端登录页输入账号密码。
2. 前端先调用 `Index::comList()` 获取当前账号可选加盟商。
3. 用户选择加盟商后调用 `Index::storeLogin()`。
4. `storeLogin()` 同时做：
   - 密码校验
   - 账号冻结判断
   - 加盟商冻结判断
   - 微信 `code2session`
   - 更新 `session_key`、`wx_last_login_time`
   - 生成旧 token
5. 登录成功后，前端继续调用首页上下文接口，写本地 `franchiseeData` 和 `store_id`。

#### 6.2 当前门店解析与切换流程

1. 前端在本地存 `store_id`。
2. `Alliance::index()`、`storeStat()` 等接口优先读请求里的 `store_id`。
3. 如果没有，就回退到 `hy_staff.wx_last_store_id`。
4. 如果还没有，再从账号类型、权限表或加盟商首个可用门店推导。
5. 一旦解析成功，又会把门店写回 `wx_last_store_id`。

这说明旧系统里“当前门店”既是前端存储字段，又是账号偏好字段，又被隐式当成权限入口，边界不清。

#### 6.3 旧权限输出流程

1. `hy_staff_auth.auth` 保存一串数字码。
2. `Alliance::index()`、`storeStat()` 把它拆成 `auth_list` 返回。
3. `home.vue` 等页面用 `authList.includes("1")`、`authList.includes("21")` 控菜单和功能。
4. 接口权限、菜单权限、按钮权限、数据范围都没有真正分开。

#### 6.4 加盟商/代理商资金流程

1. 当前余额真相直接读 `hy_com.balance`、`hy_com.agent_balance`。
2. 提现时在控制器里直接校验最小金额、最大金额、手续费。
3. 写 `hy_com_withdraw` 记录，再写 `hy_com_balance` 流水，最后回写 `hy_com.balance`。
4. 代理商与加盟商账分支相似，但没有统一抽象。

#### 6.5 代理分润计算流程

1. `MemberOnlineRecordService::add()` 读取 `store.platform_rate`。
2. 再读取 `hy_staff_store.rate` 作为代理分润比例。
3. 写入线上收入和代理/平台金额。

这说明旧系统把“谁能看哪些门店”和“代理能抽多少成”放在同一张关系表里。

## 新系统设计

### 1. 新系统必须固定的边界

根据 B19-B25，加盟商与商户模块在新系统里必须拆成以下中心：

- `FranchiseeCenter`：加盟商主体、代理关系、合同、生命周期
- `MerchantAccountCenter`：商户账号、登录身份、会话、偏好
- `StoreCenter`：门店主体、门店资料、第三方绑定、门店服务周期
- `MerchantPermissionCenter`：角色、权限、菜单、门店范围、兼容权限映射
- `SettlementCenter`：分润规则、结算分录、加盟商钱包、提现申请
- `PlatformAdmin`：后台编排层，只消费领域服务，不直接作为真相表所有者

### 2. 后续实现必须遵守的原则

1. 商户端登录域与用户端登录域彻底分开。
2. 当前门店只能是 session 上下文，不能扩大权限范围。
3. 加盟商主体、商户账号、门店主体、权限、结算资金必须分中心管理。
4. 旧 `authList.includes("数字")` 只能通过兼容层短期保留，不能再反向决定新接口设计。
5. 结算钱包与用户钱包必须是两套账，不允许复用用户钱包表。

## 待确认问题

1. `hy_staff.account_type = 5` 在旧数据中既像店长，也像加盟商管理员，迁移时需要一张更细的岗位映射表。
2. `Base::initialize()` 中 `STORE_AUTHCODE` 体验门店逻辑，C 阶段是否需要完整兼容，还是只保留最小桥接能力，还需要业务确认。
3. `hy_store.status` 同时承担营业状态、维护状态、暂停状态的语义，映射到新生命周期时需要一份冻结枚举表。
4. 保洁独立登录路径在第一阶段是继续兼容旧入口，还是直接改造成商户角色能力，需要在 C 阶段开始前统一口径。
