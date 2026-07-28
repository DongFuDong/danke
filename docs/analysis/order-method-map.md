# 订单方法映射模板

## 1. 文档目的

- 用途：固定旧系统订单相关方法与新系统模块的映射关系。
- 适用任务编号：C3 / B36 / B37 / 后续代码分析任务
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 核心 Controller

- `superEggshell-server/application/api/controller/Indent.php`
- `superEggshell-server/application/api/controller/Prebook.php`
- `superEggshell-server/application/api/controller/Client.php`
- `superEggshell-server/application/api/controller/Alliance.php`
- `superEggshell-server/application/api/controller/OrderShare.php`

### 2.2 关联 Service / Command / Job

- `superEggshell-server/application/api/service/Price.php`
- `superEggshell-server/application/common/controller/Prebook.php`
- `superEggshell-server/application/queuejob/PrebookNewOrderJob.php`
- `superEggshell-server/application/command/Prebook2Order.php`

## 3. 方法映射总表

| 旧文件路径 | 旧方法 | 当前职责 | 新模块建议 | 新服务建议 | 风险点 | 备注 |
|---|---|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 4. 关键方法分析

### 4.1 方法卡片模板

- 旧文件路径：
- 方法名：
- 调用入口：
- 当前职责：
- 依赖的数据库表：
- 依赖的第三方能力：
- 当前风险点：
- 新系统建议：

## 5. 数据库表

| 表名 | 当前用途 | 关联方法 | 当前风险点 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 6. 业务规则

- 方法复用关系：
- 幂等要求：
- 状态推进要求：
- 兼容层要求：

## 7. 风险点

- 一个方法承担多中心职责：
- 同一业务有多处入口：
- 命名不一致：
- 读写分散：

## 8. 待确认问题

- 是否存在重复但略有差异的方法：
- 哪些方法必须先做兼容层：
- 哪些方法已经只服务旧前端：

## 9. 新系统建议

### 8.1 方法迁移规则

- Controller 只保留参数、鉴权、响应
- Application Service 承接编排
- 领域状态机统一推进状态

### 8.2 拆分优先级

- P0：
- P1：
- P2：
