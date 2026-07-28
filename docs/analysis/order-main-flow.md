# 订单主流程分析模板

## 1. 文档目的

- 用途：沉淀旧系统订单主流程分析结果，供后续大模型和人工持续复用。
- 适用任务编号：C3 / B36 / B37 / 后续订单中心重构任务
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 Controller 入口

- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/controller/Prebook.php`
- `superEggshell-server/application/api/controller/Client.php`
- `superEggshell-server/application/api/controller/Alliance.php`
- `superEggshell-server/application/api/controller/OrderShare.php`

### 2.2 Service / Common / Queue

- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/common/controller/Prebook.php`
- `superEggshell-server/application/queuejob/PrebookNewOrderJob.php`
- `superEggshell-server/application/command/Prebook2Order.php`

### 2.3 前端关联页面

- `superEggshell-user/pages/subpackage1/store/submitOrder.vue`
- `superEggshell-user/pages/subpackage1/order/orderDetail.vue`
- `supereggshell-boss/pages/order/order.vue`

## 3. 主流程概览

### 3.1 主链路清单

1. 用户扫码开台
2. 商户手动开台
3. 预约创建与支付
4. 预约转正式订单
5. 正式订单续时
6. 正式订单结束
7. 退款与异常处理

### 3.2 流程图占位

```mermaid
flowchart TD
    A[入口] --> B[订单创建]
    B --> C[计费与支付]
    C --> D[状态推进]
    D --> E[设备联动]
    E --> F[结束/退款/异常]
```

## 4. 关键方法

| 文件路径 | 关键方法 | 当前职责 | 输入 | 输出 | 备注 |
|---|---|---|---|---|---|
| `Indent.php` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |
| `Prebook.php` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |
| `Client.php` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 数据库表

| 表名 | 当前用途 | 关键字段 | 写入入口 | 读取入口 | 备注 |
|---|---|---|---|---|---|
| `hy_order_game` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |
| `hy_order_game_sub` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |
| `hy_prebook` | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 6. 业务规则

### 6.1 已确认规则

- 正式使用订单与预约订单边界：
- 支付、退款、设备、分享的职责边界：
- 续时与换房规则：

### 6.2 旧系统隐含规则

- 待补充

## 7. 风险点

- Controller 直连业务过多：
- 状态字段分散：
- 设备与订单耦合：
- 金额规则分散：

## 8. 待确认问题

- 哪些入口已废弃但仍有线上流量：
- 哪些状态字段仍被旧前端直接消费：
- 哪些订单类型必须继续兼容：

## 9. 新系统建议

### 9.1 模块拆分建议

- `OrderCenter`：
- `BookingCenter`：
- `PaymentCenter`：
- `BillingCenter`：
- `DeviceCenter`：
- `ShareCenter`：

### 9.2 迁移建议

- 第一阶段：
- 第二阶段：
- 第三阶段：
