# 预约锁设计模板

## 1. 文档目的

- 用途：沉淀预约时段锁、支付未完成释放、改期锁交换等分析模板。
- 适用任务编号：C3 / B32 / B33
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

- `superEggshell-server/application/api/controller/Prebook.php`
- `superEggshell-server/application/api/service/PrebookService.php`
- `superEggshell-server/application/common/controller/Prebook.php`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 新系统建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 4. 数据库表

| 表名 | 当前用途 | 锁粒度 | 风险点 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 业务规则

- 同房间同时间只能一个有效锁：
- 支付超时释放：
- 改期先锁新时段再释放旧时段：
- 续时冲突校验：

## 6. 风险点

- 并发冲突：
- 前端自己算时段：
- 清洁缓冲不一致：

## 7. 待确认问题

- 待补充

## 8. 新系统建议

- `BookingSlotLockService`：
- Redis / MySQL 分工：
- 释放策略：
