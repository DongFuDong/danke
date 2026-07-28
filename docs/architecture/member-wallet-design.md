# 会员档案、钱包与积分设计骨架

## 1. 文档目的

- 用途：承接 B14、B15、B16 中已经确认的会员资料、等级成长、钱包余额、充值、积分签到设计，为后续实现会员中心、钱包中心、积分中心提供统一骨架。
- 适用任务编号：C11 / B14 / B15 / B16
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 旧后端入口

- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/common/controller/Cron.php`

### 2.2 旧前端入口

- `superEggshell-user/pages/my/index.vue`
- `superEggshell-user/pages/subpackage1/my/wallet.vue`
- `superEggshell-user/pages/subpackage1/my/charge.vue`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 关联旧表 | 当前问题 |
|---|---|---|---|---|
| `User.php` | `information()` | 聚合个人资料、等级、余额、积分 | `hy_member`、`hy_level`、`hy_balance` | 聚合口径混杂 |
| `User.php` | `balance()` | 查询余额 | `hy_balance` | 用户接口直接查钱包 |
| `User.php` | `signIn()` | 签到发积分 | `hy_member_sign`、`hy_member_integral` | 防重不足 |
| `Index.php` | `recharge()` | 查询/发起充值相关逻辑 | `hy_recharge`、`hy_order_recharge` | 套餐、下单、支付耦合 |
| `Indent.php` | `recharge()` | 充值下单、支付 | `hy_order_recharge` | 订单与钱包入账耦合 |
| `Price.php` | `refreshBalance()` | 扣余额、写余额流水 | `hy_balance`、`hy_member_balance` | 计费直接改钱包 |
| `Price.php` | `orderRefundToBalance()` | 退款回余额 | `hy_balance`、`hy_member_balance` | 退款与钱包记账耦合 |

## 4. 旧表

| 旧表 | 当前用途 | 关键字段 | 新系统建议 |
|---|---|---|---|
| `hy_level` | 会员等级配置 | `level_name`、`total_money` | `member_levels` |
| `hy_member_info` | 门店会员备注 | `store_id`、`nick_name` | `member_store_profiles` |
| `hy_balance` | 钱包账户 | `com_id`、`balance`、`gift_balance` | `wallet_accounts` |
| `hy_member_balance` | 钱包流水 | `cate`、`number`、`old`、`surplus` | `wallet_transactions` |
| `hy_order_recharge` | 充值订单 | `out_trade_no`、`pay_money`、`sale_money` | `recharge_orders` |
| `hy_recharge` | 充值套餐 | `money`、`sale_money` | `recharge_plans` |
| `hy_member_integral` | 积分流水 | `cate`、`number` | `points_transactions` |
| `hy_member_sign` | 签到记录 | `member_id`、`integral` | `sign_in_records` |

## 5. 已确认业务规则

- 用户基础资料归用户中心，会员成长资料归会员中心，余额归钱包中心，积分归积分中心。
- `hy_member.total_money` 只作为历史消费统计和迁移参考，不再直接等于成长值。
- 每个用户在每个加盟商下有独立钱包账户。
- 钱包余额分为本金余额和赠送余额，且只能通过追加流水变化。
- 充值支付成功后，由支付中心发布事件，钱包中心分别入账本金与赠送金额。
- 积分和成长值分离：积分可消耗，成长值只用于等级衡量。
- 签到、订单完成、分享等成长或积分变更都应有独立流水或日志。

## 6. 设计骨架

### 6.1 会员中心

```text
MemberCenter 负责：
1. 会员档案
2. 会员等级
3. 成长值增长与回滚
4. 门店会员备注
5. 禁止开台限制
```

建议新表：

- `member_profiles`
- `member_levels`
- `member_growth_logs`
- `member_store_profiles`
- `member_opening_restrictions`

### 6.2 钱包中心

```text
WalletCenter 负责：
1. 钱包账户
2. 钱包流水
3. 充值订单
4. 余额消费
5. 余额退款
6. 人工调账
```

建议新表：

- `wallet_accounts`
- `wallet_transactions`
- `recharge_orders`
- `recharge_plans`
- `wallet_adjustments`

### 6.3 积分中心

```text
PointsCenter 负责：
1. 积分账户
2. 积分流水
3. 签到记录
4. 积分商城预留
```

建议新表：

- `points_accounts`
- `points_transactions`
- `sign_in_records`

## 7. 风险点

- `information()` 当前聚合太重，拆分后前端字段兼容压力较大。
- `refreshBalance()` 被订单和预约链路大量依赖，替换需要先做兼容层。
- 旧 `hy_member_balance` 里“本金余额”和“赠送余额”的语义不稳定，迁移需要谨慎解释。
- 积分和成长值在旧系统里都容易被 `total_money`、`integral` 混淆。

## 8. 待确认问题

| 编号 | 问题 | 当前判断 | 备注 |
|---|---|---|---|
| MW-001 | 历史余额账户按加盟商归属的补数规则是什么 | 需要迁移前单独定规则 | 影响 `wallet_accounts` 唯一键 |
| MW-002 | 积分是否要做过期机制 | B16 只留扩展口 | 影响表结构 |
| MW-003 | 成长值是否支持人工调账和回滚 | 建议支持日志化调账 | 需产品确认 |
| MW-004 | 前端“我的”页面是否继续一次性展示余额、积分、等级 | 建议保留聚合查询层 | 仅聚合，不回写真相 |

## 9. 新系统建议

### 9.1 实施建议

1. 先完成会员中心、钱包中心、积分中心的数据模型骨架。
2. 先落不可逆流水，再落聚合查询接口。
3. 钱包、积分、成长值的写路径都必须经过应用服务，不允许页面或其他中心直接改主表余额。

### 9.2 后续补充方向

- 成长值规则明细
- 签到防重与幂等方案
- 钱包对账口径
- 充值活动与赠送策略

