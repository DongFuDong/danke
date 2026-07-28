# 订单边界设计模板

## 1. 文档目的

- 用途：沉淀订单主生命周期、预约、支付、计费、设备、分享等模块边界设计。
- 适用任务编号：C3 / B36 / B32 / B34 / B39
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 旧系统入口

- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/controller/Prebook.php`
- `superEggshell-server/application/api/controller/Client.php`
- `superEggshell-server/application/api/controller/OrderShare.php`

### 2.2 关键方法

- 待补充

## 3. 边界设计概览

### 3.1 模块清单

- `OrderCenter`
- `BookingCenter`
- `PaymentCenter`
- `BillingCenter`
- `DeviceCenter`
- `ShareCenter`

### 3.2 模块职责表

| 模块 | 负责 | 不负责 | 依赖模块 | 备注 |
|---|---|---|---|---|
| `OrderCenter` | 待补充 | 待补充 | 待补充 | 待补充 |

## 4. 关键方法

| 旧文件路径 | 旧方法 | 新模块建议 | 新服务建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 数据库表

| 表名 | 当前用途 | 新模块归属 | 新表建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 6. 业务规则

### 6.1 边界规则

- 正式订单只归谁负责：
- 预约只归谁负责：
- 支付事实只归谁负责：
- 设备指令只归谁负责：

### 6.2 事件协作规则

- 待补充

## 7. 风险点

- 边界重复：
- 反向依赖：
- 页面绕过后端：
- 旧兼容层污染新模块：

## 8. 待确认问题

- 待补充

## 9. 新系统建议

### 9.1 推荐架构图

```mermaid
flowchart LR
    A[User / Merchant / Admin] --> B[OrderCenter]
    A --> C[BookingCenter]
    B --> D[BillingCenter]
    B --> E[PaymentCenter]
    B --> F[DeviceCenter]
    B --> G[ShareCenter]
    C --> D
    C --> E
    C --> G
```

### 9.2 迁移建议

- 待补充
