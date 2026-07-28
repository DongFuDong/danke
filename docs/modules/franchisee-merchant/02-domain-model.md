# 加盟商与商户模块领域模型

## 旧系统依据

### 1. 旧模型为什么必须重建

旧系统在加盟商与商户这一层最核心的问题，不是“字段不够”，而是职责没有分层：

- `hy_com` 同时承担加盟商主体、代理关系、提现费率、分润费率、钱包余额
- `hy_staff` 同时承担商户账号、岗位、微信绑定、最近门店、会话残影
- `hy_staff_auth` 同时承担页面权限和接口权限的来源
- `hy_staff_store` 同时承担门店范围和代理分润比例
- `hy_store` 同时承担门店主体、资料、配置、第三方绑定、保洁配置

这些混杂关系已经在 `Base.php`、`Index.php`、`Alliance.php`、`Company.php`、`Financial.php` 中形成交叉依赖。

### 2. 旧领域对象的实际混用方式

| 旧概念 | 实际载体 | 混用表现 |
|---|---|---|
| 加盟商主体 | `hy_com` | 主体信息、余额、代理关系、分润费率、提现费率混在一起 |
| 商户账号 | `hy_staff` | 登录身份、岗位、openid、session_key、最近门店混在一起 |
| 门店权限 | `hy_staff_auth` | CSV 数字权限码直接给前端页面解释 |
| 门店范围 | `hy_staff_store` | 与代理结算比例放在同一张关系表 |
| 门店主体 | `hy_store` | 资料、封面、业务开关、第三方 ID、保洁配置混在一起 |
| 提现与结算 | `hy_com_balance`、`hy_com_commission`、`hy_com_withdraw` | 钱包、应结算、提现申请不是一条清晰的资金链 |

## 新系统设计

### 1. 中心拆分

#### 1.1 FranchiseeCenter

负责：

- 加盟商主体
- 代理商/加盟商关系
- 加盟商合同
- 加盟商生命周期状态
- 加盟商结算档案

建议表：

- `franchisees`
- `franchisee_profiles`
- `franchisee_agent_relations`
- `franchisee_contracts`
- `franchisee_status_logs`
- `franchisee_settlement_profiles`

#### 1.2 MerchantAccountCenter

负责：

- 商户登录账号主体
- 商户账号身份凭据
- 会话与单点登录
- 当前门店上下文
- 登录日志与安全控制

建议表：

- `merchant_users`
- `merchant_user_memberships`
- `merchant_user_identities`
- `merchant_sessions`
- `merchant_login_logs`
- `merchant_user_preferences`

#### 1.3 StoreCenter

负责：

- 门店主体
- 门店资料
- 门店功能开关
- 门店第三方绑定
- 门店服务周期
- 门店状态日志

建议表：

- `stores`
- `store_profiles`
- `store_feature_flags`
- `store_business_hours`
- `store_images`
- `store_third_party_bindings`
- `store_subscriptions`
- `store_status_logs`

#### 1.4 MerchantPermissionCenter

负责：

- 商户岗位身份
- 门店范围真相
- 角色、权限、菜单
- 旧数字权限码兼容映射
- 权限变更审计

建议表：

- `merchant_roles`
- `merchant_permissions`
- `merchant_role_permissions`
- `merchant_user_roles`
- `merchant_user_store_scopes`
- `merchant_menus`
- `legacy_permission_mappings`
- `merchant_permission_change_logs`

#### 1.5 SettlementCenter

负责：

- 分润规则与版本
- 结算分录
- 加盟商/代理商结算钱包
- 提现申请
- 打款记录

建议表：

- `settlement_rules`
- `settlement_rule_versions`
- `settlement_entries`
- `franchisee_wallets`
- `franchisee_wallet_transactions`
- `withdraw_requests`
- `withdraw_payout_records`

### 2. 核心聚合

| 聚合 | 聚合根 | 说明 |
|---|---|---|
| 加盟商 | `franchisees` | 经营主体，不再等同于钱包 |
| 商户账号 | `merchant_users` | 登录主体，不再直接等于岗位 |
| 商户岗位归属 | `merchant_user_memberships` | 账号在某加盟商下的岗位身份与数据范围起点 |
| 门店 | `stores` | 门店主体，只承载主标识和生命周期关键字段 |
| 商户角色 | `merchant_roles` | 菜单/API/按钮/导出/字段权限的角色承载体 |
| 结算规则 | `settlement_rules` | 规则定义；历史命中通过版本冻结 |
| 加盟商钱包 | `franchisee_wallets` | 加盟商/代理商结算钱包，不与用户钱包混用 |

### 3. 账号、岗位、门店范围模型

#### 3.1 账号与岗位分离

- `merchant_users` 是登录主体
- `merchant_user_memberships` 是“这个账号在某加盟商下是什么岗位”
- 同一个账号允许拥有多个 membership

这样才能支持：

- 一个账号跨多个加盟商
- 一个账号在同一加盟商下拥有不同角色组合
- 店长、员工、保洁统一归入一个商户端登录域

#### 3.2 门店范围真相

门店范围不能再从前端 `store_id`、`wx_last_store_id`、权限 CSV 中临时推导，必须来自：

- `merchant_user_memberships`
- `merchant_user_store_scopes`
- `merchant_user_roles`
- `merchant_role_permissions`
- `data_scope_version`

`current_store_id` 只能存放在：

- `merchant_sessions.current_store_id`

必要时再同步到：

- `merchant_user_preferences.last_store_id`

### 4. 角色与权限模型

权限必须分层：

- 菜单权限
- API 权限
- 按钮权限
- 导出权限
- 字段权限

不允许再出现以下旧模式：

- 页面直接判断 `authList.includes("数字")`
- token 中塞一个 `role=2` 就当全部权限来源
- 用 `store_id` 替代数据范围校验

### 5. 合同与生命周期模型

#### 5.1 加盟商合同

加盟商合同应单独建模到 `franchisee_contracts`，至少表达：

- 生效中
- 即将到期
- 已到期
- 已冻结
- 已解约
- 已续签

#### 5.2 门店服务周期

门店可经营性不能只靠 `hy_store.status` 决定，至少需要：

- `manual_status`
- `effective_status`
- `subscription_status`
- `lifecycle_guard_result`

#### 5.3 生命周期守卫

统一通过 `LifecyclePolicy` 判断：

- 商户端是否允许写操作
- 门店是否允许营业
- 用户端是否允许下单/预约
- 结算和提现是否允许继续推进

### 6. 分润与提现模型

#### 6.1 代理关系

代理关系必须独立于商户账号和门店授权关系，建议由：

- `franchisee_agent_relations`

承载。

#### 6.2 分润规则

分润规则必须版本化，建议由：

- `settlement_rules`
- `settlement_rule_versions`

承载。

#### 6.3 钱包与提现

加盟商侧资金链路必须是：

1. `settlement_entries` 记录应结算事实
2. `franchisee_wallet_transactions` 记录实际结算钱包流水
3. `withdraw_requests` 记录提现申请
4. `withdraw_payout_records` 记录出款执行

这条链路必须与用户钱包完全隔离。

## 待确认问题

1. 物理表命名在设计文档中同时出现过 `franchisee_relationships` 与 `franchisee_agent_relations`，C 阶段落库前需要冻结为一个正式名称。
2. `hy_store` 中一部分字段更像设备域、房间域或价格域配置，迁移时需要再做一次字段归属清单。
3. 老数据里 `account_type` 与真实岗位并不总是一一对应，membership 的初始化规则需要单独形成迁移映射表。
