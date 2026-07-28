# 设备指令设计模板

## 1. 文档目的

- 用途：沉淀订单事件到设备命令、协议适配、回执与补偿的分析模板。
- 适用任务编号：C3 / B10 / B52 / B53 / B54
- 最近更新时间：
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

- `superEggshell-server/application/api/controller/Client.php`
- `superEggshell-server/application/api/controller/Device.php`
- `superEggshell-server/application/common/service/K500DeviceService.php`
- `superEggshell-server/application/common/service/DeviceProtocolAdapter.php`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 新系统建议 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 4. 数据库表

| 表名 | 当前用途 | 指令编号/关联键 | 风险点 | 备注 |
|---|---|---|---|---|
| 待补充 | 待补充 | 待补充 | 待补充 | 待补充 |

## 5. 业务规则

- 哪些订单事件触发设备指令：
- 哪些设备失败不回滚订单：
- 哪些动作必须人工补偿：

## 6. 风险点

- 业务层直拼协议：
- 日志不统一：
- 回执与状态不一致：

## 7. 待确认问题

- 待补充

## 8. 新系统建议

- `DeviceCommandApplicationService`：
- `CommandDispatcher`：
- 协议适配层：
