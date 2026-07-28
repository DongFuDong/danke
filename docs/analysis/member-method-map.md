# 用户与会员方法映射骨架

## 1. 文档目的

- 用途：固定旧系统中用户、会员、钱包、积分、权益相关方法到新模块的映射关系，避免后续继续把逻辑堆回 Controller。
- 适用任务编号：C11 / B12 / B13 / B14 / B15 / B16 / B17 / B18
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 核心 Controller

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Indent.php`

### 2.2 核心 Service / Adapter

- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/api/service/Card.php`
- `superEggshell-server/application/common/controller/Wechat.php`
- `superEggshell-server/application/common/controller/Douyin.php`
- `superEggshell-server/application/common/controller/MeiTuan.php`
- `superEggshell-server/application/common/controller/Cron.php`

## 3. 方法映射总表

| 旧文件路径 | 旧方法 | 当前职责 | 新模块建议 | 新服务建议 | 关联旧表 | 风险点 | 备注 |
|---|---|---|---|---|---|---|---|
| `Index.php` | `login()` | 微信小程序登录、查/建会员、生成 token | `UserCenter` | `WechatLoginService` | `hy_member`、`hy_member_login` | 登录和会员建档耦合 | 承接 B13 |
| `Index.php` | `register()` | 老注册、资料写入、推荐处理 | `UserCenter` + `MarketingCenter` | `LegacyRegisterMigrationService` | `hy_member` | 注册和营销混写 | 迁移期兼容入口 |
| `User.php` | `bindMobile()` | 手机号绑定、导入会员合并、余额迁移 | `UserCenter` | `BindMobileService` | `hy_member`、`hy_balance` | 接口直接改钱包 | 合并动作改为发事件 |
| `User.php` | `information()` | 个人中心聚合查询 | 聚合层 | `UserDashboardQueryService` | 多表聚合 | 聚合口径不稳定 | 不应回写业务表 |
| `User.php` | `signIn()` | 每日签到、积分发放 | `PointsCenter` | `SignInService` | `hy_member_sign`、`hy_member_integral` | 并发防重不足 | 承接 B16 |
| `User.php` | `balance()` | 查询余额 | `WalletCenter` | `WalletQueryService` | `hy_balance` | 用户接口直读钱包真相 | 读模型独立 |
| `User.php` | `card()` | 查询会员卡/权益 | `BenefitCenter` | `MemberBenefitQueryService` | `hy_member_card` | 权益类型不统一 | 承接 B17 |
| `User.php` | `coupon()` | 查询优惠券/卡券并处理过期 | `BenefitCenter` | `CouponQueryService` | `hy_member_coupon`、`hy_member_card` | 读接口带写副作用 | 状态修正应后台任务化 |
| `User.php` | `couponExchange()` | 抖音/美团券核销、生成权益资产 | `BenefitCenter` | `ThirdPartyVoucherExchangeService` | `hy_card_exchange_log`、`hy_member_card`、`hy_order_card` | 核销、权益、订单混写 | 承接 B17 |
| `User.php` | `couponExchangeLog()` | 查询第三方券兑换日志 | `BenefitCenter` | `VoucherExchangeLogQueryService` | `hy_card_exchange_log` | 与用户权益未统一投影 | 只做查询 |
| `User.php` | `couponExchangeLogDetail()` | 查询核销详情 | `BenefitCenter` | `VoucherExchangeLogQueryService` | `hy_card_exchange_log` | 详情字段口径待统一 | 只做查询 |
| `Indent.php` | `buyCard()` | 购卡/购券下单与支付 | `BenefitCenter` + `PaymentCenter` | `CreateBenefitOrderService` | `hy_order_card` | 购卡订单与支付强耦合 | 权益发放应听支付事件 |
| `Indent.php` | `recharge()` | 充值下单与支付 | `WalletCenter` + `PaymentCenter` | `CreateRechargeOrderService` | `hy_order_recharge` | 充值与钱包入账强耦合 | 承接 B15 |
| `Indent.php` | `rechargeList()` | 充值记录查询 | `WalletCenter` | `RechargeOrderQueryService` | `hy_order_recharge` | 统计字段口径待统一 | 查询侧重建 |
| `Indent.php` | `user_add_card()` | 用户领取平台卡券 | `MarketingCenter` + `BenefitCenter` | `GrantBenefitService` | `hy_order_card`、`hy_member_card` | 领券、建单、发券耦合 | 优先拆为发放策略 |
| `Index.php` | `user_add_card()` | 另一条领卡入口 | `MarketingCenter` + `BenefitCenter` | `GrantBenefitService` | `hy_order_card`、`hy_member_card` | 多入口重复逻辑 | 需要统一收口 |
| `Price.php` | `refreshBalance()` | 扣余额、写余额流水 | `WalletCenter` | `WalletDebitService` | `hy_balance`、`hy_member_balance` | 计费服务直改钱包 | 典型禁止下沉点 |
| `Price.php` | `orderRefundToBalance()` / `prebookRefundToBalance()` | 退款回余额 | `WalletCenter` + `RefundCenter` | `WalletRefundService` | `hy_balance`、`hy_member_balance` | 退款规则与钱包记账耦合 | 资金与业务状态应拆分 |
| `Card.php` | `cardValidate()` | 会员卡规则校验 | `BenefitCenter` / `DiscountCenter` | `BenefitRuleValidationService` | `hy_card`、`hy_member_card` | 规则散落在静态方法 | 统一进入权益规则层 |
| `Card.php` | `openValidate()` | 开台时权益可用性校验 | `BenefitCenter` / `DiscountCenter` | `BenefitAvailabilityService` | `hy_card`、`hy_member_coupon` | 与订单开台场景强耦合 | 新系统只返回校验结果 |
| `Wechat.php` | `getSessionKey()` | 微信登录换 session | `UserCenter` 基础设施 | `WechatIdentityGateway` | 无 | 适配器未独立 | 基础设施层保留 |
| `Wechat.php` | `getPhoneNumber()` | 微信手机号解密 | `UserCenter` 基础设施 | `WechatIdentityGateway` | 无 | 手机号绑定逻辑耦合业务 | 基础设施层保留 |
| `Cron.php` | `signFor()` | 定时签到/补偿逻辑 | `PointsCenter` | `SignInCompensationJob` | `hy_member_sign` | 批任务口径不清 | 后续单独审计 |

## 4. 关键方法分析模板

### 4.1 方法卡片模板

- 旧文件路径：
- 方法名：
- 调用入口：
- 当前职责：
- 依赖旧表：
- 依赖第三方：
- 当前风险点：
- 新系统归属：
- 新系统建议服务：

### 4.2 优先补充的 P0 方法

- `Index::login()`
- `User::bindMobile()`
- `User::information()`
- `Price::refreshBalance()`
- `User::couponExchange()`
- `Indent::buyCard()`
- `Indent::recharge()`

## 5. 旧表与方法关系

| 旧表 | 主要读写方法 | 当前问题 | 新系统建议 |
|---|---|---|---|
| `hy_member` | `login()`、`register()`、`bindMobile()`、`information()` | 用户与会员职责混杂 | 拆到 `users` / `member_profiles` |
| `hy_member_login` | `login()`、`Base::initialize()` | token/session 强耦合 | `user_sessions` |
| `hy_balance` | `balance()`、`refreshBalance()`、`recharge()` | 余额真相被多个服务直接修改 | `wallet_accounts` |
| `hy_member_balance` | `refreshBalance()`、退款相关方法 | 流水语义不稳 | `wallet_transactions` |
| `hy_member_integral` | `signIn()` | 缺幂等和细粒度分类 | `points_transactions` |
| `hy_member_card` | `card()`、`couponExchange()`、`buyCard()` | 权益实例与第三方字段混合 | `member_benefits` |
| `hy_order_card` | `buyCard()`、`user_add_card()` | 领券、购卡、支付、发放边界不清 | `benefit_orders` |

## 6. 业务规则

- Controller 只允许保留参数、鉴权、响应，不应继续编排登录、绑手机、发券、扣余额。
- 用户中心只管理身份与账号状态，不直接处理钱包或权益真相。
- 钱包真相只能由钱包中心的追加流水服务变更。
- 权益实例只能由权益中心发放、占用、确认、释放。
- 第三方券核销不能越过权益中心直接生成业务结果。

## 7. 风险点

- 同一业务存在多入口，容易漏改：如 `user_add_card()` 同时出现在 `Index.php` 和 `Indent.php`。
- 读接口夹带写逻辑，难以做缓存和幂等。
- `Price.php`、`Card.php` 静态方法被大量复用，替换时需要完整调用面梳理。
- 旧页面直接依赖字段名，迁移时需要兼容 DTO 或 SDK 层兜底。

## 8. 待确认问题

| 编号 | 问题 | 旧方法 | 当前判断 | 状态 |
|---|---|---|---|---|
| MM-001 | `register()` 是否还有真实线上流量 | `Index::register()` | 可能仅历史兼容 | OPEN |
| MM-002 | `coupon()` 是否仍承担“自动过期修正” | `User::coupon()` | 很可能是旧脏数据兜底 | OPEN |
| MM-003 | 第三方券核销失败后的补单入口在哪 | `User::couponExchange()` | 需要补充渠道侧回查链路 | OPEN |
| MM-004 | 钱包扣减和退款回补是否还有其他隐藏入口 | `Price.php` 系列方法 | 极可能存在 | OPEN |

## 9. 新系统建议

### 9.1 方法迁移原则

1. 先完成方法归属文档化，再决定代码迁移顺序。
2. 先拆查询聚合，再拆写操作编排。
3. 对旧静态方法优先做“新服务 + 兼容适配层”，不要直接页面换调用。

### 9.2 建议的 C 阶段实现顺序

- P0：`UserCenter` 登录与手机号绑定骨架
- P0：`WalletCenter` 余额账户与流水骨架
- P0：`BenefitCenter` 用户权益与使用流水骨架
- P1：`PointsCenter` 积分/签到骨架
- P1：用户端 `/api/user/**` 兼容与 SDK 适配

