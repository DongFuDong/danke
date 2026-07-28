# 支付幂等模板

## 1. 文档目的

- 用途：沉淀支付回调、补单、退款回调的幂等分析模板。
- 适用任务编号：C3 / B41 / B40 / B42
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

- `superEggshell-server/application/api/controller/Notifyfy.php`
- `superEggshell-server/application/api/controller/Notify.php`
- `superEggshell-server/application/api/model/OrderPayRecord.php`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 新系统建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 4. 数据库表

| 表名 | 当前用途 | 幂等键 | 风险点 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 业务规则

- 支付成功幂等：
- 退款成功幂等：
- 人工补单幂等：

## 6. 风险点

- 重复回调：
- 渠道查单补事实：
- 业务和资金事实混写：

## 7. 待确认问题

- 待补充

## 8. 新系统建议

- `PaymentCenter` 统一入口：
- `callback_identity` 规则：
- `idempotency_records` 规则：
