# 用户与会员旧表映射骨架

## 1. 文档目的

- 用途：固定旧系统用户、会员、钱包、积分、权益相关表到新系统模型的映射关系，避免后续迁移过程中语义反复变化。
- 适用任务编号：C11 / B12 / B13 / B14 / B15 / B16 / B17 / B18
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧表来源

### 2.1 旧 SQL 与数据源

- `superEggshell-server/database/0_super_eggshell.sql`
- `super_eggshell.sql`
- `super_eggshell_local.sql`

### 2.2 读写这些表的主要代码

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/api/service/Card.php`

## 3. 旧表到新模型映射总表

| 旧表 | 旧用途 | 关键旧字段 | 新系统主归属 | 新表建议 | 迁移重点 | 风险点 |
|---|---|---|---|---|---|---|
| `hy_member` | 用户身份 + 会员资料混合表 | `openid`、`mobile`、`level_id`、`integral`、`total_money` | `UserCenter` + `MemberCenter` | `users`、`user_auth_identities`、`member_profiles` | 一表拆三层 | 语义最复杂 |
| `hy_member_login` | 登录态/session 表 | `session_key`、`last_login_time` | `UserCenter` | `user_sessions`、`user_login_events` | 旧 token 兼容 | 鉴权迁移风险高 |
| `hy_level` | 会员等级模板 | `level_name`、`total_money` | `MemberCenter` | `member_levels` | 将消费门槛转成长值规则 | 旧升级口径混乱 |
| `hy_member_info` | 门店会员备注 | `member_id`、`store_id`、`nick_name` | `MemberCenter` | `member_store_profiles` | 仅保留门店私域信息 | 容易和用户昵称混淆 |
| `hy_balance` | 余额账户 | `com_id`、`balance`、`gift_balance` | `WalletCenter` | `wallet_accounts` | 每加盟商一个账户 | 历史加盟商归属需补齐 |
| `hy_member_balance` | 余额流水 | `cate`、`number`、`old`、`surplus` | `WalletCenter` | `wallet_transactions` | 改成不可逆记账 | 流水字段语义不一致 |
| `hy_order_recharge` | 充值订单 | `out_trade_no`、`pay_money`、`sale_money` | `WalletCenter` + `PaymentCenter` | `recharge_orders` | 支付与入账解耦 | 与分润字段耦合 |
| `hy_recharge` | 充值套餐 | `money`、`sale_money` | `WalletCenter` / 配置中心 | `recharge_plans` | 套餐配置版本化 | 老字段需重新解释 |
| `hy_member_integral` | 积分流水 | `cate`、`number`、`orders_id` | `PointsCenter` | `points_transactions` | 分类细化 | 缺幂等、缺过期 |
| `hy_member_sign` | 签到记录 | `member_id`、`integral` | `PointsCenter` | `sign_in_records` | 增加唯一约束 | 并发签到风险 |
| `hy_card` | 卡券模板 | 免费时长、次数、时间窗 | `BenefitCenter` | `benefit_templates` | 统一模板模型 | 规则字段很多 |
| `hy_member_card` | 用户卡券 / 第三方券实例 | `card_id`、`surplus`、`status`、`dy_*`、`mt_*` | `BenefitCenter` | `member_benefits` | 去掉第三方平台字段污染 | 资产语义混杂 |
| `hy_member_coupon` | 抵扣券实例 | `money`、`need_money`、`status` | `BenefitCenter` | `member_benefits` | 合并为权益实例 | 券规则与卡规则平行 |
| `hy_order_card` | 购卡购券订单 | `order_no`、`order_type`、`pay_money` | `BenefitCenter` + `PaymentCenter` | `benefit_orders` | 订单与权益发放解耦 | 旧状态字段需重释义 |
| `hy_card_exchange_log` | 第三方券核销日志 | `platform`、`third_order_no`、`hx_result` | `BenefitCenter` | `benefit_usage_logs` | 先保留核销事实，再转资产 | 逆核销规则待定 |
| `hy_goods` / `hy_goods_classify(type=2)` | 积分商城商品/分类复用 | `goods_type=2` | `PointsCenter` / 后续商城 | 待独立积分商城模型 | 第一阶段可只做兼容记录 | 暂不作为真相 |

## 4. 重点字段映射

### 4.1 用户与账号

| 旧字段 | 新字段建议 | 备注 |
|---|---|---|
| `hy_member.id` | `users.legacy_member_id` | 历史追溯字段 |
| `hy_member.openid` | `user_auth_identities.identity_value` | `identity_type=wechat_openid` |
| `hy_member.mobile` | `users.primary_mobile` + `user_auth_identities.identity_value` | 手机号唯一性由身份表维护 |
| `hy_member.status` | `users.status` | 冻结/注销口径统一 |

### 4.2 会员与成长

| 旧字段 | 新字段建议 | 备注 |
|---|---|---|
| `hy_member.level_id` | `member_profiles.level_id` | |
| `hy_member.total_money` | `member_profiles.paid_amount_total` + 迁移初始化成长值 | 不能再单独代表成长值 |
| `hy_member.time_long` | `member_profiles.total_usage_minutes` | |
| `hy_member.order_num` | `member_profiles.completed_order_count` | |

### 4.3 钱包

| 旧字段 | 新字段建议 | 备注 |
|---|---|---|
| `hy_balance.balance` | `wallet_accounts.principal_balance` | 本金余额 |
| `hy_balance.gift_balance` | `wallet_accounts.gift_balance` | 赠送余额 |
| `hy_member_balance.number` | `wallet_transactions.amount` | 本次变动值 |
| `hy_member_balance.cate` | `wallet_transactions.transaction_type` | 需要重新枚举 |

### 4.4 积分与权益

| 旧字段 | 新字段建议 | 备注 |
|---|---|---|
| `hy_member.integral` | `points_accounts.available_points` | 当前积分余额 |
| `hy_member_integral.number` | `points_transactions.points_delta` | |
| `hy_member_card.surplus` | `member_benefits.remaining_value` | 次数/分钟/额度统一抽象 |
| `hy_member_coupon.money` | `member_benefits.remaining_value` | 金额券统一为权益资产 |

## 5. 已确认业务规则

- 登录身份、手机号、session 真相不再放在会员表里。
- 钱包余额按加盟商隔离，门店只作为交易发生地，不决定账户真相。
- 钱包必须区分本金余额与赠送余额。
- 积分、成长值、累计消费是三套不同语义。
- 会员卡、优惠券、第三方券统一沉淀为权益模板与权益实例。
- 第三方券核销金额进入 `benefit_usage_logs`，不伪装成真钱支付流水。

## 6. 风险点

- `hy_member` 拆分后，旧代码依赖面很广，迁移顺序必须谨慎。
- `hy_member_balance` 旧字段语义不统一，历史回放需要规则说明。
- `hy_member_card` 同时挂第三方平台字段，迁移时需要先做资产分类。
- `hy_order_card` 与 `hy_card_exchange_log` 存在一对多/多对一关联不清的情况。
- 积分商城复用商品模型，后续若不单独梳理容易污染用户域设计。

## 7. 待确认问题

| 编号 | 问题 | 关联旧表 | 当前判断 | 状态 |
|---|---|---|---|---|
| MT-001 | 旧 `hy_balance.com_id` 为空或错误时如何确定钱包归属 | `hy_balance` | 需要迁移补数规则 | OPEN |
| MT-002 | `hy_member.total_money` 是否全量迁入成长初始值 | `hy_member` | 建议只作为迁移初始参考，不做唯一真相 | OPEN |
| MT-003 | 第三方券日志是否需要保留原平台全部原文字段 | `hy_card_exchange_log` | 建议保留原始 payload 摘要 | OPEN |
| MT-004 | 旧 `hy_member_coupon` 与 `hy_member_card` 是否有重复资产 | `hy_member_coupon`、`hy_member_card` | 很可能存在重复表达 | OPEN |

## 8. 新系统建议

### 8.1 新表分层建议

- 用户身份层：`users`、`user_auth_identities`、`user_sessions`、`user_login_events`、`user_merge_records`
- 会员资料层：`member_profiles`、`member_levels`、`member_growth_logs`、`member_store_profiles`、`member_opening_restrictions`
- 钱包层：`wallet_accounts`、`wallet_transactions`、`recharge_orders`、`recharge_plans`、`wallet_adjustments`
- 积分层：`points_accounts`、`points_transactions`、`sign_in_records`
- 权益层：`benefit_templates`、`member_benefits`、`benefit_usage_logs`、`benefit_orders`

### 8.2 迁移建议

1. 先做旧表字段语义字典。
2. 再做主键、外键、唯一索引和数据归属补齐。
3. 最后做旧接口兼容层和新查询投影。

