# 加盟商与商户模块迁移方案

## 旧系统依据

### 1. 迁移对象范围

C18 对加盟商与商户模块的迁移分析，至少要覆盖以下旧表：

- `hy_com`
- `hy_staff`
- `hy_staff_auth`
- `hy_staff_store`
- `hy_store`
- `hy_com_balance`
- `hy_com_commission`
- `hy_com_withdraw`

并且要与以下旧入口行为保持一致性理解：

- `Index::comList()` / `storeLogin()` / `storeCleaningLogin()`
- `Base::initialize()`
- `Alliance::index()` / `storeStat()` / `store()` / `withdraw()` / `agentWithdraw()`
- `Company.php` 的加盟商、门店、余额调整相关入口
- `Financial::manageInfo()` / `storeList()` / `balanceDetail()`

### 2. 旧表当前用途复核

| 旧表 | 当前用途 | 迁移时的主要风险 |
|---|---|---|
| `hy_com` | 加盟商主体、代理关系、费率、余额、收款信息 | 一张表承担多个领域真相，拆表时最容易漏字段归属 |
| `hy_staff` | 商户账号、岗位、session 残影、openid、最近门店 | 登录域与岗位域没有分开 |
| `hy_staff_auth` | CSV 数字权限码 | 权限粒度过粗，且依赖前端解释 |
| `hy_staff_store` | 门店范围 + 代理抽点 rate | 权限范围和结算规则混表 |
| `hy_store` | 门店主体、资料、配置、第三方绑定 | 字段归属跨 StoreCenter / DeviceCenter / PricingCenter |
| `hy_com_balance` | 加盟商/代理商钱包流水 | 旧流水口径与 `hy_com.balance` 可能不一致 |
| `hy_com_commission` | 佣金/分润分录 | 应结算事实与实际钱包入账未分离 |
| `hy_com_withdraw` | 提现申请与提现状态 | 提现申请、审核、打款耦合 |

## 新系统设计

### 1. 总体迁移映射

| 旧表 | 新表 | 迁移原因 |
|---|---|---|
| `hy_com` | `franchisees`、`franchisee_profiles`、`franchisee_agent_relations`、`franchisee_contracts`、`franchisee_settlement_profiles`、`franchisee_wallets` | 主体、代理关系、合同、结算档案、钱包必须拆开 |
| `hy_staff` | `merchant_users`、`merchant_user_memberships`、`merchant_user_identities`、`merchant_sessions`、`merchant_user_preferences` | 账号、岗位、身份凭据、session、偏好分表 |
| `hy_staff_auth` | `merchant_roles`、`merchant_permissions`、`merchant_role_permissions`、`merchant_user_roles`、`legacy_permission_mappings` | CSV 权限拆成结构化角色权限 |
| `hy_staff_store` | `merchant_user_store_scopes`、`settlement_rules` | 门店范围和代理费率拆开 |
| `hy_store` | `stores`、`store_profiles`、`store_feature_flags`、`store_business_hours`、`store_third_party_bindings`、`store_images`、`store_subscriptions`、`store_status_logs` | 门店主体、配置、资料、生命周期拆开 |
| `hy_com_balance` | `franchisee_wallet_transactions` | 结算钱包流水独立化 |
| `hy_com_commission` | `settlement_entries` | 应结算分录独立化 |
| `hy_com_withdraw` | `withdraw_requests`、`withdraw_payout_records` | 提现申请与出款执行拆开 |

### 2. 重点字段迁移

#### 2.1 `hy_com`

| 旧字段 | 新去向 | 备注 |
|---|---|---|
| `id` | `franchisees.legacy_id` | 保留旧 ID 映射 |
| `com_name` | `franchisees.name` | 加盟商名称 |
| `status` | `franchisees.status` + 生命周期投影 | 不再单独决定是否可经营 |
| `agent_id` | `franchisee_agent_relations.parent_franchisee_id` | 代理关系独立表 |
| `sell_ratio` / `agent_sell_ratio` | `settlement_rule_versions.*` | 分润规则版本化 |
| `withdraw_ratio` / `agent_withdraw_ratio` | `settlement_rule_versions.*` | 提现费率版本化 |
| `balance` / `agent_balance` | `franchisee_wallets.opening_balance` | 钱包真相迁出主体表 |
| 收款二维码/银行卡等字段 | `franchisee_settlement_profiles` | 结算档案 |

#### 2.2 `hy_staff`

| 旧字段 | 新去向 | 备注 |
|---|---|---|
| `id` | `merchant_users.legacy_staff_id` | 保留追溯 |
| `com_id` | `merchant_user_memberships.franchisee_id` | membership 归属加盟商 |
| `account` / `mobile` / `password` | `merchant_user_identities` | 账号、手机号、密码凭据独立化 |
| `openid` / `unionid` | `merchant_user_identities` | 微信身份凭据 |
| `account_type` | `merchant_user_memberships.position_code` | 需额外映射表辅助 |
| `session_key` / `wx_last_login_time` | `merchant_sessions` | 会话真相 |
| `wx_last_store_id` | `merchant_sessions.current_store_id` + `merchant_user_preferences.last_store_id` | 会话上下文与偏好分离 |

#### 2.3 `hy_staff_auth`

| 旧字段 | 新去向 | 备注 |
|---|---|---|
| `staff_id` | 先映射到 `merchant_user_memberships.id` | 先完成账号 -> membership 映射 |
| `store_id` | `merchant_user_store_scopes.store_id` | 门店范围 |
| `auth` | `legacy_permission_mappings` + 角色权限初始化 | 兼容层生成旧 `authList` |

#### 2.4 `hy_staff_store`

| 旧字段 | 新去向 | 备注 |
|---|---|---|
| `staff_id` | `merchant_user_memberships.id` | scope 归属岗位 |
| `store_id` | `merchant_user_store_scopes.store_id` | 门店范围 |
| `rate` | `settlement_rule_versions.agent_rate` | 明确迁入结算域 |

#### 2.5 `hy_store`

| 旧字段组 | 新去向 | 备注 |
|---|---|---|
| `com_id`、`store_name`、核心状态字段 | `stores` | 门店主体 |
| 封面、地址、简介、展示资料 | `store_profiles` | 门店资料 |
| 业务开关、可用功能 | `store_feature_flags` | 门店功能配置 |
| 营业时段/提前营业/棋牌时段 | `store_business_hours` | 结构化时段 |
| 抖音/美团门店 ID 等 | `store_third_party_bindings` | 第三方绑定 |
| 服务周期/有效期相关 | `store_subscriptions` | 门店服务周期 |
| 状态变化轨迹 | `store_status_logs` | 生命周期审计 |

#### 2.6 `hy_com_balance`

- 迁入 `franchisee_wallet_transactions`
- 不再与 `hy_com.balance` 共存为双真相

#### 2.7 `hy_com_commission`

- 迁入 `settlement_entries`
- 标准化记录：
  - 结算主体
  - 来源订单/业务单
  - 正负向金额
  - 状态
  - 规则版本

#### 2.8 `hy_com_withdraw`

- 申请主单迁入 `withdraw_requests`
- 实际打款记录迁入 `withdraw_payout_records`

### 3. 兼容策略

#### 3.1 登录兼容

旧路径：

- `/api/index/comList`
- `/api/index/storeLogin`
- `/api/index/storeCleaningLogin`

新策略：

- 保留旧路径桥接到 `/api/merchant/auth/**`
- 内部服务真相全部基于 merchant 登录域

#### 3.2 门店上下文兼容

旧前端依赖：

- `store_id`
- `store_name`
- `franchiseeData`

新策略：

- 新真相是 `merchant_sessions.current_store_id`
- 兼容层仍可生成旧摘要
- 但所有接口都必须重新校验数据范围

#### 3.3 权限兼容

旧前端依赖：

- `auth`
- `authList`

新策略：

- 新真相是角色 + 权限 + 菜单 + 范围
- 兼容层通过 `legacy_permission_mappings` 生成旧数字权限输出

### 4. 建议迁移顺序

1. 创建加盟商、商户账号、门店、权限、结算相关新表。
2. 迁移 `hy_com` 到加盟商主体、代理关系、结算档案、初始钱包。
3. 迁移 `hy_staff` 到商户账号、membership、identity、session/偏好。
4. 迁移 `hy_staff_auth`、`hy_staff_store` 到门店范围与角色权限。
5. 初始化 `legacy_permission_mappings`，保障旧页面可继续使用 `authList`。
6. 迁移 `hy_store` 到门店主体、资料、功能开关、第三方绑定、生命周期。
7. 迁移 `hy_com_commission` 到 `settlement_entries`。
8. 迁移 `hy_com_balance` 到 `franchisee_wallet_transactions`。
9. 迁移 `hy_com_withdraw` 到提现申请与出款记录。
10. 打开旧接口兼容层，逐步切流到 `/api/merchant/**` 与 `/api/admin/**`。

### 5. 迁移风险

1. `hy_staff.account_type` 无法单独决定岗位，需要结合权限和门店范围补判。
2. `hy_com.balance` 与 `hy_com_balance` 汇总可能存在历史差异，需要对账规则。
3. `hy_store` 字段过宽，错误归属会导致 StoreCenter 再次变成大杂烩。
4. `hy_staff_store.rate` 一旦漏迁，会把代理分润继续绑在权限关系上。

## 待确认问题

1. `franchisee_agent_relations` 与 `franchisee_relationships` 的最终表命名需要先冻结，再写迁移脚本。
2. 当 `hy_com.balance` 与流水汇总不一致时，以哪一边作为 opening balance 需要产品/财务给出统一口径。
3. 保洁旧表与旧登录路径的字段映射尚未写成单独迁移清单，后续若直接动 C20/C21 类实现前需要先补。
