# 订单状态机模板

## 1. 文档目的

- 用途：沉淀正式订单、预约订单、续时子单的状态机分析模板。
- 适用任务编号：C3 / B6 / B37 / B33
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 旧状态相关代码

- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/controller/Alliance.php`
- `superEggshell-server/application/api/controller/Client.php`
- `superEggshell-server/application/api/controller/Prebook.php`

### 2.2 关键方法

- 待补充

## 3. 状态机清单

### 3.1 正式订单状态机

- 旧状态：
- 新状态：
- 展示态：
- 实现态：

### 3.2 预约状态机

- 旧状态：
- 新状态：

### 3.3 续时子单状态机

- 旧状态：
- 新状态：

## 4. 关键方法

| 旧文件路径 | 旧方法 | 当前状态推进职责 | 新状态机建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 数据库表

| 表名 | 状态字段 | 当前含义 | 新建议 | 备注 |
|---|---|---|---|---|
| `hy_order_game` | 待补充 | 待补充 | 待补充 | 待补充 |
| `hy_prebook` | 待补充 | 待补充 | 待补充 | 待补充 |

## 6. 业务规则

### 6.1 状态流转规则

- 合法流转：
- 非法流转：
- 重复回调：
- 异常退款：

### 6.2 幂等规则

- 待补充

## 7. 风险点

- 一个状态多重语义：
- 页面直接改状态：
- 支付和业务状态混写：
- 设备失败回滚业务：

## 8. 待确认问题

- 哪些旧状态已经废弃但仍被页面使用：
- 哪些状态是展示口径不是落库口径：
- 哪些异常流转需要人工介入：

## 9. 新系统建议

### 9.1 状态流转图

```mermaid
stateDiagram-v2
    [*] --> PENDING_PAYMENT
    PENDING_PAYMENT --> IN_USE
    IN_USE --> WAIT_FINAL_PAYMENT
    WAIT_FINAL_PAYMENT --> COMPLETED
    IN_USE --> EXCEPTION
    WAIT_FINAL_PAYMENT --> REFUNDING
    REFUNDING --> REFUNDED
```

### 9.2 设计建议

- 统一状态机入口：
- 统一校验器：
- 统一状态日志：
