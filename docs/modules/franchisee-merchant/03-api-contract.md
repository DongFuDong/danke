# 加盟商与商户模块接口契约

## 旧系统依据

### 1. 旧商户端接口入口

旧商户端核心接口分散在：

- `Index.php`
- `Alliance.php`
- `Financial.php`
- `Company.php`

其中当前商户端最核心的旧接口包括：

| 旧接口/方法 | 作用 |
|---|---|
| `Index::comList()` | 登录前根据账号查可选加盟商 |
| `Index::storeLogin()` | 商户登录、微信绑定、session 写入、token 生成 |
| `Index::storeCleaningLogin()` | 保洁独立登录 |
| `Index::resetPassword()` | 商户端密码重置 |
| `Alliance::index()` | 商户首页上下文、首页数据、权限串 |
| `Alliance::storeStat()` | 当前门店上下文摘要 |
| `Alliance::store()` | 可切换门店列表 |
| `Alliance::storeDetail()` / `storeEdit()` | 门店详情、门店配置 |
| `Alliance::withdraw()` / `agentWithdraw()` | 商户/代理提现 |
| `Alliance::withdrawLog()` / `agentWithdrawLog()` | 提现记录 |
| `Financial::manageInfo()` | 商户资金首页摘要 |
| `Financial::storeList()` | 门店切换列表 |
| `Financial::balanceDetail()` | 余额流水/资金明细 |

### 2. 旧页面对接口的真实预期

#### 2.1 登录页 `login.vue`

预期流程是：

1. 输入账号密码
2. 先调 `comList`
3. 如果返回多个加盟商，前端弹窗选择
4. 再调 `storeLogin`
5. 登录成功后再调 `getStoreInfo`
6. 前端写本地 `franchiseeData`、`store_id`

#### 2.2 首页 `home.vue`

预期后端直接返回：

- `auth`
- `authList`
- `storeId`
- `storeName`
- 首页经营数据

#### 2.3 门店切换页 `myStore.vue`

预期：

- 直接返回可切换门店列表
- 选中后前端改本地 `store_id`
- 再触发页面刷新

#### 2.4 我的页 `my.vue`

预期：

- 钱包摘要
- 提现限制
- 当前门店和加盟商摘要

这些预期说明：旧接口契约是“页面驱动”的，不是“领域驱动”的。

## 新系统设计

### 1. 路由入口统一原则

长期正式入口必须统一为：

- `/api/merchant/**`
- `/api/admin/**`

旧入口：

- `/api/index/**`
- `/api/alliance/**`
- `/api/financial/**`

只能作为兼容层保留，不能继续承载新业务真相。

### 2. 商户端登录与自上下文接口

#### 2.1 `GET /api/merchant/auth/account-options`

替代：

- `/api/index/comList`

作用：

- 根据账号查询可登录的加盟商/岗位选项

建议返回：

- `merchant_user_id`
- `display_name`
- `memberships[]`
  - `membership_id`
  - `franchisee_id`
  - `franchisee_name`
  - `position_code`
  - `scope_mode`
  - `default_store_id`

#### 2.2 `POST /api/merchant/auth/login`

替代：

- `/api/index/storeLogin`

作用：

- 账号密码校验
- 选定 membership
- 生成 merchant session

建议请求：

- `account`
- `password`
- `membership_id`
- `wechat_code`（按需）

建议返回：

- `access_token`
- `session_id`
- `merchant_user_id`
- `membership_id`
- `franchisee_id`
- `current_store_id`
- `data_scope_version`
- `requires_wechat_bind`

#### 2.3 `POST /api/merchant/auth/wechat-bind`

作用：

- 拆分微信绑定
- 兼容旧 `storeLogin` 中“密码校验 + 微信绑定 + 登录”混合链路

#### 2.4 `POST /api/merchant/auth/logout`

作用：

- 注销当前 merchant session

#### 2.5 `POST /api/merchant/auth/password/reset`

替代：

- `/api/index/resetPassword`

### 3. 商户端当前账号与权限接口

#### 3.1 `GET /api/merchant/me/context`

作用：

- 替代旧 `franchiseeData` 存储包

建议返回分层结构：

- `account`
- `membership`
- `session`
- `current_store`
- `permission_summary`
- `legacy.franchiseeData`

其中：

- `legacy.franchiseeData` 只用于兼容旧页
- 新页面不得再把它作为主 DTO

#### 3.2 `GET /api/merchant/me/menus`

作用：

- 替代前端硬编码菜单与 `authList.includes("数字")`

#### 3.3 `GET /api/merchant/me/permissions`

作用：

- 返回 API/按钮/导出/字段权限集合

### 4. 商户端门店上下文接口

#### 4.1 `GET /api/merchant/stores`

替代：

- `Alliance::store()`
- `Financial::storeList()`

规则：

- 只能返回当前 membership 有权限看到的门店

#### 4.2 `GET /api/merchant/stores/current`

替代：

- `Alliance::storeStat()`

作用：

- 返回当前门店上下文

#### 4.3 `PUT /api/merchant/stores/current`

作用：

- 切换 `merchant_sessions.current_store_id`

规则：

- `X-Store-Id` 或 `store_id` 只能作为上下文输入
- 后端必须经过 `MerchantDataScopeService` 校验
- 切换成功只改变上下文，不改变门店授权范围

### 5. 商户端首页、资金、门店配置接口

#### 5.1 `GET /api/merchant/dashboard/summary`

替代：

- `Alliance::index()`
- `Alliance::index2()`

作用：

- 首页经营摘要
- 首页工具入口权限摘要

#### 5.2 `GET /api/merchant/finance/wallet-summary`

替代：

- `Financial::manageInfo()`

作用：

- 加盟商结算钱包摘要
- 可提现金额摘要
- 提现配置摘要

#### 5.3 `GET /api/merchant/finance/ledger`

替代：

- `Financial::balanceDetail()`

#### 5.4 `GET /api/merchant/finance/withdraw-requests`

替代：

- `Alliance::withdrawLog()`
- `Alliance::agentWithdrawLog()`

#### 5.5 `POST /api/merchant/withdraw-requests`

替代：

- `Alliance::withdraw()`
- `Alliance::agentWithdraw()`

#### 5.6 `GET /api/merchant/stores/{store_id}/profile`

替代：

- 旧门店详情/配置读取接口

#### 5.7 `PUT /api/merchant/stores/{store_id}/profile`

替代：

- `setStore.vue` 旧保存流程

### 6. 平台后台接口契约

#### 6.1 加盟商管理

- `GET /api/admin/franchisees`
- `POST /api/admin/franchisees`
- `GET /api/admin/franchisees/{id}`
- `PUT /api/admin/franchisees/{id}`
- `PUT /api/admin/franchisees/{id}/status`

#### 6.2 门店管理

- `GET /api/admin/stores`
- `GET /api/admin/stores/{id}`
- `PUT /api/admin/stores/{id}/profile`
- `PUT /api/admin/stores/{id}/status`

#### 6.3 商户账号与角色

- `GET /api/admin/merchant-users`
- `GET /api/admin/merchant-roles`
- `GET /api/admin/merchant-users/{id}/permissions`
- `PUT /api/admin/merchant-users/{id}/permissions`

#### 6.4 提现与结算

- `GET /api/admin/withdraw-requests`
- `POST /api/admin/withdraw-requests/{id}/approve`
- `POST /api/admin/withdraw-requests/{id}/reject`
- `POST /api/admin/withdraw-requests/{id}/payout`

### 7. 兼容接口映射

| 旧接口 | 新接口 | 兼容说明 |
|---|---|---|
| `/api/index/comList` | `/api/merchant/auth/account-options` | 旧接口继续返回老字段，新服务内部以 membership 为真相 |
| `/api/index/storeLogin` | `/api/merchant/auth/login` + `/api/merchant/auth/wechat-bind` | 兼容期允许旧入口内部转调两段式登录 |
| `/api/index/storeCleaningLogin` | `/api/merchant/auth/login` | 保洁作为 merchant membership 的一种岗位 |
| `/api/index/resetPassword` | `/api/merchant/auth/password/reset` | 保留短信找回能力，迁入商户登录域 |
| `/api/alliance/index` | `/api/merchant/dashboard/summary` + `/api/merchant/me/context` | 旧 `auth/authList/store_id/store_name` 通过兼容摘要生成 |
| `/api/alliance/storeStat` | `/api/merchant/stores/current` | 当前门店上下文 |
| `/api/alliance/store` | `/api/merchant/stores` | 统一门店列表与门店范围校验 |
| `/api/financial/manageInfo` | `/api/merchant/finance/wallet-summary` | 资金首页与当前门店信息解耦 |
| `/api/financial/storeList` | `/api/merchant/stores` | 不再单独保留门店切换列表接口 |
| `/api/financial/balanceDetail` | `/api/merchant/finance/ledger` | 迁入统一资金明细接口 |

### 8. 契约层必须固定的规则

1. 商户端 token 与用户端 token 必须彻底分离。
2. `X-Store-Id` 只能表示当前操作上下文，不能证明权限。
3. 所有单门店 merchant 接口都必须校验：
   - membership 状态
   - 门店范围
   - 生命周期守卫
4. `franchiseeData`、`auth`、`authList`、`store_id`、`store_name` 只能出现在兼容层或 `legacy` 摘要中。

## 待确认问题

1. 旧 `franchiseeData` 的兼容 DTO 还需要冻结一份正式字段清单，否则后续页面迁移会各自猜字段。
2. 首页经营摘要与资金摘要中一些金额口径在 `Alliance.php` 与 `Financial.php` 并不一致，替代接口发布前需要统一指标字典。
3. 保洁兼容期到底保留独立 payload，还是直接完全复用 `me/context` 结构，需要在前端迁移前统一。
