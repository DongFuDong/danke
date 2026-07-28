# 用户与会员主流程分析骨架

## 1. 文档目的

- 用途：沉淀旧系统中登录、手机号绑定、个人资料、余额、积分、会员卡、优惠券、第三方券的主流程分析结果，作为后续 C 阶段实现和持续补充的固定入口。
- 适用任务编号：C11 / B12 / B13 / B14 / B15 / B16 / B17 / B18
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 后端入口

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/api/service/Card.php`
- `superEggshell-server/application/common/controller/Wechat.php`
- `superEggshell-server/application/common/controller/Douyin.php`
- `superEggshell-server/application/common/controller/MeiTuan.php`
- `superEggshell-server/application/common/controller/Cron.php`

### 2.2 前端关联页面

- `superEggshell-user/pages/register/index.vue`
- `superEggshell-user/pages/my/index.vue`
- `superEggshell-user/pages/subpackage1/my/wallet.vue`
- `superEggshell-user/pages/subpackage1/my/charge.vue`
- `superEggshell-user/pages/subpackage1/my/card.vue`
- `superEggshell-user/pages/subpackage1/my/coupond.vue`
- `superEggshell-user/pages/subpackage1/my/getCoupond.vue`
- `superEggshell-user/pages/subpackage1/my/couponExchangeLog.vue`
- `superEggshell-user/pages/store/couponConfirm.vue`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 关联旧表 | 备注 |
|---|---|---|---|---|
| `Index.php` | `login()` | 小程序 `code` 登录、创建/更新会员、生成 token | `hy_member`、`hy_member_login` | 登录和会员创建未拆分 |
| `Index.php` | `register()` | 老注册流程、手机号/资料写入、推荐关系处理 | `hy_member` | 注册、推荐、登录耦合 |
| `User.php` | `bindMobile()` | 微信手机号绑定、导入会员合并、余额迁移 | `hy_member`、`hy_balance` | 绑定手机号直接改余额 |
| `User.php` | `information()` | 个人中心聚合资料、等级、余额、卡券数 | `hy_member`、`hy_level`、`hy_balance`、`hy_member_card` | 聚合口径混乱 |
| `User.php` | `signIn()` | 每日签到、积分发放 | `hy_member_sign`、`hy_member_integral`、`hy_member` | 缺少强幂等 |
| `User.php` | `balance()` | 查询用户余额 | `hy_balance` | 直接从用户接口查钱包 |
| `User.php` | `card()` | 查询会员卡/权益 | `hy_member_card` | 用户接口直接消费权益模型 |
| `User.php` | `coupon()` | 查询优惠券、处理过期状态 | `hy_member_coupon`、`hy_member_card` | 存在“读接口顺手改状态” |
| `User.php` | `couponExchange()` | 抖音/美团券核销并生成卡券资产 | `hy_card_exchange_log`、`hy_member_card`、`hy_order_card` | 第三方券、权益、订单混写 |
| `Indent.php` | `buyCard()` | 购卡/购券下单、支付、发权益 | `hy_order_card`、`hy_member_card` | 支付和发券未解耦 |
| `Indent.php` | `recharge()` | 充值下单与支付 | `hy_order_recharge`、`hy_balance` | 充值与钱包入账未解耦 |
| `Price.php` | `refreshBalance()` | 余额扣减、流水写入 | `hy_balance`、`hy_member_balance` | 计费服务直接改钱包 |
| `Card.php` | `cardValidate()` / `openValidate()` | 卡券可用性校验 | `hy_card`、`hy_member_card`、`hy_member_coupon` | 规则散落、依赖订单上下文 |
| `Wechat.php` | `getSessionKey()` / `getPhoneNumber()` | 微信登录与手机号解密 | 无 | 应下沉为基础设施适配器 |

## 4. 旧表与当前业务事实

| 旧表 | 当前用途 | 关键字段 | 当前问题 | 新系统建议归属 |
|---|---|---|---|---|
| `hy_member` | 用户身份、手机号、昵称头像、等级、积分、累计消费混合表 | `openid`、`mobile`、`integral`、`level_id`、`total_money` | 一张表承载多中心职责 | `users` + `user_auth_identities` + `member_profiles` |
| `hy_member_login` | 登录态与 session 信息 | `member_id`、`session_key`、`last_login_time` | 与旧 token 强耦合 | `user_sessions` + `user_login_events` |
| `hy_level` | 等级定义 | `level_name`、`total_money` | 以消费额直接充当成长规则 | `member_levels` |
| `hy_member_info` | 门店侧会员备注 | `member_id`、`store_id`、`nick_name` | 与用户基础昵称语义混杂 | `member_store_profiles` |
| `hy_balance` | 余额账户 | `member_id`、`com_id`、`balance`、`gift_balance` | 本金与赠送余额规则只靠业务约定 | `wallet_accounts` |
| `hy_member_balance` | 余额流水 | `cate`、`number`、`old`、`surplus` | 缺少稳定交易号、幂等键 | `wallet_transactions` |
| `hy_order_recharge` | 充值订单 | `out_trade_no`、`pay_money`、`sale_money` | 充值、支付、入账耦合 | `recharge_orders` |
| `hy_recharge` | 充值套餐 | `money`、`gift_money` | 套餐规则和运营配置耦合 | `recharge_plans` |
| `hy_member_integral` | 积分流水 | `cate`、`number`、`orders_id` | 分类粗糙、缺幂等 | `points_transactions` |
| `hy_member_sign` | 签到记录 | `member_id`、`integral` | 缺唯一约束和防重 | `sign_in_records` |
| `hy_card` | 平台卡券模板 | 时长、次数、可用时间窗等 | 模板规则与实现强耦合 | `benefit_templates` |
| `hy_member_card` | 用户持有卡券 / 第三方券混合资产 | `card_id`、`surplus`、`dy_*`、`mt_*` | 权益实例和第三方字段混杂 | `member_benefits` |
| `hy_member_coupon` | 抵扣券 | `money`、`need_money`、`status` | 与会员卡模型平行，规则重复 | `member_benefits` |
| `hy_order_card` | 卡券购买订单 | `order_no`、`order_type`、`pay_money` | 订单、支付、权益发放耦合 | `benefit_orders` |
| `hy_card_exchange_log` | 第三方券核销日志 | `hx_*`、`dy_*`、`mt_*` | 核销日志与权益消费日志分离 | `benefit_usage_logs` |

## 5. 主流程清单

### 5.1 登录与账号流程

1. 用户端 `uni.login`
2. `Index::login()` 调微信 `code2session`
3. 查/建 `hy_member`
4. 写 `hy_member_login`
5. 返回旧 token
6. 后续请求通过 `Base::initialize()` 反查登录态

### 5.2 手机号绑定与导入会员合并流程

1. 用户端发起微信手机号授权
2. `User::bindMobile()` 调 `Wechat::getPhoneNumber()`
3. 按手机号查是否存在旧导入会员
4. 如存在，当前接口直接迁移余额或覆盖资料
5. 返回绑定结果

### 5.3 个人中心聚合流程

1. `User::information()` 聚合 `hy_member`
2. 顺带查等级、余额、可用卡券数、成长进度
3. 前端页面直接使用该聚合结果展示“我的”

### 5.4 钱包余额流程

1. `Index::recharge()` / `Indent::recharge()` 创建充值订单
2. 支付回调写充值结果
3. 直接修改 `hy_balance`
4. 写 `hy_member_balance`
5. 订单消费时由 `Price::refreshBalance()` 直接扣余额
6. 退款时直接回余额

### 5.5 积分与签到流程

1. 用户调用 `User::signIn()`
2. 查今日是否已签到
3. 写 `hy_member_sign`
4. 增加 `hy_member.integral`
5. 写 `hy_member_integral`

### 5.6 会员卡 / 优惠券 / 第三方券流程

1. 用户购卡：`Indent::buyCard()`
2. 购卡成功后发放 `hy_member_card`
3. 用户查看权益：`User::card()` / `User::coupon()`
4. 下单时通过 `Card.php` 判断能否使用
5. 第三方券核销：`User::couponExchange()`
6. 写 `hy_card_exchange_log`
7. 再生成 `hy_member_card` 或 `hy_order_card`

## 6. 已确认业务规则

- 用户中心只负责“这个人是谁、能不能登录、绑定了哪些身份、当前 session 是否有效”。
- 登录成功但未绑定手机号允许先进入浏览态，交易类写接口由“已绑定手机号”约束拦截。
- 手机号绑定触发导入会员合并时，用户中心只负责发合并事件，不直接改钱包和卡券表。
- 每个用户在每个加盟商下独立拥有一个钱包账户；不同加盟商余额不能通用。
- 钱包余额必须拆为本金余额和赠送余额，且只能通过不可逆流水变更。
- 积分和成长值是两套独立体系；`hy_member.total_money` 不能再兼作成长值真相。
- 会员卡、优惠券、第三方券统一进入权益中心，订单侧只消费权益校验/占用结果。
- 第三方券核销成功后，先沉淀核销流水，再转换为用户权益。

## 7. 风险点

- `hy_member` 过载，导致用户、会员、钱包、权益规则无法独立演进。
- `User::bindMobile()` 直接迁移余额，后续极易引发并发与审计问题。
- `User::information()` 把多个中心口径揉在一起，前端很难平滑切分。
- `User::coupon()` 这类读接口存在顺手改状态的副作用。
- `Price::refreshBalance()` 让计费服务直接操作钱包真相。
- 第三方券核销、购卡订单、用户权益实例三者耦合，补偿链路不清晰。
- 旧 token 依赖 `hy_member_login.session_key + last_login_time`，不利于标准中间件化。

## 8. 待确认问题

| 编号 | 问题 | 涉及旧路径 | 当前判断 | 需要谁确认 |
|---|---|---|---|---|
| MF-001 | 旧 token 的灰度兼容期要持续多久 | `Index::login()`、`Base::initialize()` | C 阶段应先兼容读取，再统一切 Bearer | 产品 / 技术 |
| MF-002 | 导入会员合并时，昵称、手机号、等级、余额、卡券谁优先 | `User::bindMobile()` | 应拆成事件驱动补偿，不在绑定接口直接拍板 | 产品 / 业务 |
| MF-003 | 旧 `com_id/store_id` 不一致时历史余额归属如何补齐 | `hy_balance`、`hy_member_balance` | 需要迁移脚本规则 | 数据 / 技术 |
| MF-004 | 积分是否存在过期规则 | `hy_member_integral` | 旧系统基本无清晰过期机制 | 产品 |
| MF-005 | 第三方券核销失败或退款时是否支持逆核销 | `couponExchange()`、`hy_card_exchange_log` | 需要和渠道规则对齐 | 产品 / 渠道 |
| MF-006 | 旧页面是否仍依赖 `coupon_num`、`balance`、`integral` 一次性聚合返回 | `pages/my/index.vue` | 大概率仍依赖，需兼容层过渡 | 前端 / 技术 |

## 9. 新系统建议

### 9.1 模块边界建议

- `UserCenter`：登录、手机号绑定、账号状态、登录态、合并事件。
- `MemberCenter`：会员档案、等级、成长值、门店会员备注、禁止开台。
- `WalletCenter`：余额账户、充值、消费、退款回余额、手工调账。
- `PointsCenter`：积分账户、积分流水、签到记录。
- `BenefitCenter`：会员卡、优惠券、第三方券、权益使用流水。
- `MarketingCenter`：发券、领券、邀请、活动发放策略。

### 9.2 后续分析建议

1. 先补 `User.php`、`Index.php`、`Indent.php` 的逐方法行为卡片。
2. 再补旧表字段语义和状态枚举映射。
3. 最后补用户端页面对接口字段的真实依赖和兼容清单。

