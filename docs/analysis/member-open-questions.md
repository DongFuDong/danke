# 用户与会员开放问题清单骨架

## 1. 文档目的

- 用途：集中沉淀用户与会员域分析过程中的待确认问题，避免登录、钱包、积分、权益口径散落在对话和临时笔记里。
- 适用任务编号：C11 及后续用户中心、会员中心、钱包中心、权益中心实现任务
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 当前问题涉及的入口

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/api/service/Card.php`
- `superEggshell-server/application/common/controller/Wechat.php`
- `superEggshell-server/application/common/controller/Douyin.php`
- `superEggshell-server/application/common/controller/MeiTuan.php`

### 2.2 当前问题涉及的旧表

- `hy_member`
- `hy_member_login`
- `hy_balance`
- `hy_member_balance`
- `hy_member_integral`
- `hy_member_sign`
- `hy_member_card`
- `hy_member_coupon`
- `hy_order_card`
- `hy_card_exchange_log`

## 3. 已确认规则

- 用户中心只负责身份、手机号、账号状态和登录态。
- 手机号绑定引起的合并动作必须改为事件驱动，不能由绑定接口直接迁余额和卡券。
- 钱包余额必须按加盟商隔离，且拆本金余额与赠送余额。
- 积分和成长值是两套独立体系。
- 会员卡、优惠券、第三方券统一进入权益中心，订单只消费结果。
- 用户端会员相关正式接口统一走 `/api/user/**`。

## 4. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 问题指向 | 备注 |
|---|---|---|---|---|
| `Index.php` | `login()` | 登录建档发 token | 旧 token 兼容、账号首次建档 | 待确认灰度策略 |
| `User.php` | `bindMobile()` | 绑手机号 + 合并导入会员 | 合并优先级、跨中心补偿 | 风险最高 |
| `User.php` | `information()` | 个人中心聚合 | 聚合字段拆分顺序 | 前端依赖广 |
| `Price.php` | `refreshBalance()` | 直接扣余额 | 钱包迁移策略 | 需尽早替换 |
| `User.php` | `couponExchange()` | 第三方券核销发权益 | 核销失败补单、逆核销 | 渠道规则相关 |

## 5. 问题清单

| 编号 | 问题描述 | 涉及旧代码路径 | 涉及旧表 | 当前判断 | 风险点 | 需要谁确认 | 状态 |
|---|---|---|---|---|---|---|---|
| MQ-001 | 旧 token 与新 Bearer token 并行多久 | `Index::login()`、`Base::initialize()` | `hy_member_login` | C 阶段必须先兼容再切换 | 登录态迁移风险 | 产品 / 技术 | OPEN |
| MQ-002 | 手机号绑定时，导入会员与微信账号合并优先级如何判定 | `User::bindMobile()` | `hy_member`、`hy_balance`、`hy_member_card` | 应改成事件驱动，但合并规则需明确 | 容易错迁资产 | 产品 / 业务 | OPEN |
| MQ-003 | 历史余额账户若 `com_id` 缺失或错配，如何归属到加盟商钱包 | `User::balance()`、`Price::refreshBalance()` | `hy_balance` | 需要数据迁移规则 | 钱包真相不稳 | 数据 / 技术 | OPEN |
| MQ-004 | 积分是否存在过期、清零、补录场景 | `User::signIn()` | `hy_member_integral` | 旧系统规则弱 | 后续积分商城受影响 | 产品 | OPEN |
| MQ-005 | 旧 `total_money` 中哪些金额能迁入成长值，哪些只算消费统计 | 多支付回调、`Base::levelUp()` | `hy_member` | 应分离消费统计和成长初始化 | 等级回放风险 | 产品 / 技术 | OPEN |
| MQ-006 | 第三方券核销后退款是否允许逆核销，还是只做本地权益冲销 | `User::couponExchange()` | `hy_card_exchange_log` | 待结合渠道条款 | 资金与权益补偿复杂 | 产品 / 渠道 | OPEN |
| MQ-007 | 旧用户端页面还依赖哪些一次性聚合字段 | `pages/my/index.vue`、`wallet.vue`、`coupond.vue` | 无 | 很可能依赖 `balance`、`coupon_num`、`integral` | 前端迁移成本 | 前端 / 技术 | OPEN |
| MQ-008 | 旧 `hy_member_coupon` 与 `hy_member_card` 是否存在同类资产重复记录 | `User::coupon()`、`User::card()` | `hy_member_coupon`、`hy_member_card` | 高概率存在 | 资产迁移重复发放 | 数据 / 技术 | OPEN |
| MQ-009 | 充值订单、购卡订单、第三方券核销订单是否都需要保留原旧订单号映射 | `Indent::buyCard()`、`Indent::recharge()`、`couponExchange()` | `hy_order_card`、`hy_order_recharge` | 建议保留 legacy_no | 对账和客服追溯需要 | 产品 / 财务 | OPEN |

## 6. 风险点

- 账号合并如果不先定清规则，极易造成余额、积分、权益错迁。
- 旧用户端页面字段依赖不清，会拖慢 `/api/user/**` 新接口落地。
- 第三方券的“支付属性”与“权益属性”边界若不先锁定，后续会反复返工。
- 积分、成长值、累计消费三者历史口径如果不切开，等级体系无法稳定实现。

## 7. 待确认问题模板

### 7.1 单题模板

- 问题编号：
- 问题标题：
- 背景说明：
- 旧代码路径：
- 关键方法：
- 关联旧表：
- 当前推测：
- 可能影响：
- 建议结论：
- 最终确认结果：

## 8. 新系统建议

### 8.1 分析阶段建议

1. 所有开放问题先落文档，再推动代码实现。
2. 能由 B13-B18 已确认设计回答的问题，不再重新口头讨论。
3. 需要产品确认的问题，优先按“影响范围 + 是否阻塞 C 阶段”排序。

### 8.2 实施前必须确认的事项

- 登录灰度与兼容策略
- 手机号绑定与账号合并规则
- 钱包归属与历史补数规则
- 第三方券退款/逆核销规则
- 用户端聚合字段兼容策略

