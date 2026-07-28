# 会员卡、优惠券与第三方券设计骨架

## 1. 文档目的

- 用途：承接 B17、B18 中已确认的权益中心设计，固定会员卡、优惠券、第三方券的统一建模和用户端接口方向。
- 适用任务编号：C11 / B17 / B18
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 旧后端入口

- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/service/Card.php`
- `superEggshell-server/application/common/controller/Douyin.php`
- `superEggshell-server/application/common/controller/MeiTuan.php`

### 2.2 旧前端入口

- `superEggshell-user/pages/subpackage1/my/card.vue`
- `superEggshell-user/pages/subpackage1/my/coupond.vue`
- `superEggshell-user/pages/subpackage1/my/getCoupond.vue`
- `superEggshell-user/pages/subpackage1/my/couponExchangeLog.vue`
- `superEggshell-user/pages/store/couponConfirm.vue`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 关联旧表 | 当前问题 |
|---|---|---|---|---|
| `User.php` | `card()` | 查询用户会员卡/次数卡/时长卡 | `hy_member_card` | 实例语义不统一 |
| `User.php` | `coupon()` | 查询优惠券/卡券并处理过期 | `hy_member_coupon`、`hy_member_card` | 读接口有写副作用 |
| `User.php` | `couponExchange()` | 抖音/美团券核销并生成权益 | `hy_card_exchange_log`、`hy_member_card`、`hy_order_card` | 核销、订单、权益混写 |
| `User.php` | `couponExchangeLog()` / `couponExchangeLogDetail()` | 查询第三方券核销记录 | `hy_card_exchange_log` | 与权益记录分离 |
| `Index.php` | `coupon()` / `card()` / `cardDetail()` / `couponsForBook()` | 用户端下单前权益展示与选券 | `hy_member_coupon`、`hy_member_card` | 页面接口边界不清 |
| `Indent.php` | `buyCard()` | 购卡/购券下单与支付 | `hy_order_card` | 支付成功后直接发权益 |
| `Indent.php` | `user_add_card()` | 用户领取平台卡券 | `hy_member_card`、`hy_order_card` | 发放入口重复 |
| `Card.php` | `cardValidate()` / `openValidate()` / `validateTimeRules()` | 权益可用性校验 | `hy_card`、`hy_member_card`、`hy_member_coupon` | 规则散落 |

## 4. 旧表

| 旧表 | 当前用途 | 关键字段 | 新系统建议 |
|---|---|---|---|
| `hy_card` | 卡券模板 | 免费时长、次数、可用时间窗、房型范围 | `benefit_templates` |
| `hy_member_card` | 用户持有卡券 / 第三方券混合实例 | `card_id`、`surplus`、`status`、`dy_*`、`mt_*` | `member_benefits` |
| `hy_member_coupon` | 抵扣券实例 | `money`、`need_money`、`status` | `member_benefits` |
| `hy_order_card` | 卡券购买订单 | `order_no`、`order_type`、`pay_money` | `benefit_orders` |
| `hy_card_exchange_log` | 第三方券核销日志 | `third_order_no`、`hx_result` | `benefit_usage_logs` |

## 5. 已确认业务规则

- 权益模板和用户权益实例必须拆开建模。
- 会员卡、次数卡、续时券、优惠券、抵扣券、第三方团购券统一进入权益中心。
- 订单使用卡券时，只允许写权益使用流水，不允许多个模块散落改状态和扣次数。
- 第三方券核销成功后，先写核销流水，再转换为用户权益。
- 用户端正式接口统一走 `/api/user/**`，页面不再自己解释核心规则。
- 后续优惠编排固定按“免费时长类权益 -> 现金减免类券 -> 赠送余额 -> 本金余额 -> 现金支付补足”顺序进行。

## 6. 设计骨架

### 6.1 权益中心边界

```text
BenefitCenter 负责：
1. 权益模板
2. 用户权益实例
3. 权益发放
4. 权益占用 / 确认 / 释放 / 逆转
5. 第三方券核销日志
6. 权益使用流水
```

### 6.2 建议新表

- `benefit_templates`
- `member_benefits`
- `benefit_usage_logs`
- `benefit_orders`

### 6.3 用户端接口方向

- `GET /api/user/benefits`
- `GET /api/user/coupons`
- `POST /api/user/benefits/exchanges/third-party`
- `GET /api/user/benefit-exchange-logs`
- 订单/预约侧仅消费“可用权益列表、预占用结果、核销结果”

## 7. 风险点

- `hy_member_card` 混入大量第三方平台字段，迁移时需要先做资产分类。
- 购卡、领卡、第三方券核销都可能生成权益实例，若不统一发放入口会重复造资产。
- `coupon()` 等接口存在查券顺手改状态的问题，后续缓存和投影会很难做。
- 下单前选券逻辑散落在页面和接口中，若不统一编排容易继续返工。

## 8. 待确认问题

| 编号 | 问题 | 当前判断 | 备注 |
|---|---|---|---|
| MB-001 | 第三方券退款是否允许逆核销 | 需要渠道规则确认 | 影响 `benefit_usage_logs` 设计 |
| MB-002 | 旧 `hy_member_coupon` 和 `hy_member_card` 是否都迁成 `member_benefits` | 是 | 但需要保留资产类型区分 |
| MB-003 | 购卡订单与领卡订单是否共用 `benefit_orders` | 建议共用 | 通过 `order_scene/order_type` 区分 |
| MB-004 | 用户端页面还依赖哪些旧字段名，如 `coupon_num`、`cardTypeList` | 需要前端迁移清单 | 影响兼容层 |

## 9. 新系统建议

### 9.1 实施建议

1. 先建立权益模板、权益实例、权益流水三层骨架。
2. 再把购卡、领券、第三方券核销统一到权益发放服务。
3. 最后补下单前权益校验与占用能力。

### 9.2 后续补充方向

- 权益状态机
- 第三方券核销适配器
- 用户端权益兼容 DTO
- 与 DiscountCenter 的正式协作接口

