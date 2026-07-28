# 加盟商与商户模块待确认问题

## 旧系统依据

从旧系统代码、旧页面和旧表可以确认，目前存在以下明显“不确定但必须落库前明确”的问题来源：

1. `hy_staff.account_type` 与真实岗位并不总是一致。
2. `Base.php` 里同时存在用户端 token、商户端 token、体验授权码登录。
3. `hy_store.status`、`hy_com.status` 在旧代码里承载了过多业务语义。
4. `hy_staff_auth` 数字权限码不是自解释模型。
5. `hy_com.balance` 与 `hy_com_balance` 可能存在历史不一致。
6. 保洁仍有独立登录链路，不完全服从商户账号体系。

这些问题如果不先冻结口径，后续模型实现时极容易各自做出不同假设。

## 新系统设计

根据 B19-B25，新系统已经明确了方向：

- 商户登录域与用户登录域分开
- 当前门店只代表上下文，不代表权限
- 角色、菜单、按钮、数据范围统一模型化
- 加盟商主体、代理关系、结算、提现独立建模
- 加盟商合同与门店生命周期要通过统一策略守卫

下面这些问题，是在这个设计方向之下仍需进一步确认的具体点。

## 待确认问题

### 1. 旧商户账号如何映射到新岗位

需要确认：

- `hy_staff` 每类旧记录如何映射到：
  - `franchisee_admin`
  - `agent_admin`
  - `store_manager`
  - `employee`
  - `cleaner`
  - 是否还需要 `brand_operator`

原因：

- 旧 `account_type` 不足以独立判断岗位
- 还必须结合：
  - `hy_staff_auth`
  - `hy_staff_store`
  - `com_id`
  - 实际授权门店范围

### 2. 代理关系真相表最终命名

需要确认最终是否统一为：

- `franchisee_agent_relations`

还是：

- `franchisee_relationships`

原因：

- 当前设计资料中两种名称都出现过
- 若不冻结，会导致迁移脚本、模型、接口文档命名不一致

### 3. 门店生命周期字段如何冻结

需要确认旧 `hy_store.status` 对应的新语义拆分：

- `manual_status`
- `effective_status`
- `subscription_status`
- `merchant_writable`

原因：

- 旧状态既像营业状态，又像维护状态，还可能夹带暂停/到期语义

### 4. 保洁兼容策略

需要确认第一阶段是否：

1. 保留旧 `storeCleaningLogin` 完整兼容路径
2. 或只保留桥接入口，内部统一落到 merchant membership

原因：

- 这会直接影响 C 阶段登录接口和商户端前端壳层设计

### 5. 旧权限码 `23/41/42/43/44` 的最终含义

当前只得到初步判断，但还缺完整证据。

需要在更多旧页面、旧菜单或线上数据中补证据，确保：

- 映射到的菜单权限正确
- 映射到的按钮权限正确
- 不会因为误判导致功能缺失或越权

### 6. 结算钱包 opening balance 的对账口径

需要确认当以下两者不一致时：

- `hy_com.balance`
- `hy_com_balance` 流水汇总

应采用哪条规则：

1. 以主体表余额为准
2. 以流水汇总为准
3. 以主体表为准但保留差异调整单
4. 其他人工对账规则

### 7. `hy_store` 字段的最终归属边界

需要冻结哪些字段属于：

- `StoreCenter`
- `DeviceCenter`
- `RoomCenter`
- `PricingCenter`

原因：

- 如果不先定边界，后续门店迁移容易把旧 `hy_store` 直接原样搬进新 `stores`，又回到大表模式

### 8. 兼容版 `franchiseeData` DTO 的正式字段清单

旧商户端当前依赖：

- `auth`
- `authList`
- `storeId`
- `storeName`
- `accountType`

需要确认兼容期是否固定成一个正式 DTO，并明确：

- 哪些字段继续保留
- 哪些字段只放 `legacy`
- 哪些字段必须从新接口主对象移除

### 9. 首页/资金页的金额口径替代方案

需要确认旧接口中的以下金额口径如何统一替代：

- 首页经营额
- 钱包余额
- 可提现余额
- 第三方订单已完成金额
- 平台分润/代理分润展示口径

原因：

- `Alliance.php` 与 `Financial.php` 的金额口径并不完全一致

### 10. 旧接口下线条件

需要确认以下接口何时可以正式下线：

- `/api/index/comList`
- `/api/index/storeLogin`
- `/api/index/storeCleaningLogin`
- `/api/alliance/index`
- `/api/alliance/store`
- `/api/alliance/storeStat`
- `/api/financial/manageInfo`

建议至少同时满足：

1. 新 `/api/merchant/**` 契约已稳定
2. 商户端页面不再依赖 `authList.includes("数字")`
3. 当前门店切换已改成 session 真相驱动
4. 登录兼容期结束并完成回归验证
