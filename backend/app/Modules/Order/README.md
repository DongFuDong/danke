# Order Module

## 1. 模块职责

Order 模块负责正式使用订单主生命周期，包括创建正式订单后的业务推进、续时、换房、结束、评价与订单事件记录。

## 2. 本模块拥有的业务边界

- 正式使用订单聚合
- 续时子单编排入口
- 换房业务入口
- 提前离场与结束流程入口
- 订单事件流水占位

## 3. 允许调用的中心/模块

- BillingCenter
- PaymentCenter
- DeviceCenter
- RoomCenter
- ShareCenter

## 4. 明确禁止承担的职责

- 不直接维护支付真相
- 不直接拼设备协议或厂商指令
- 不直接计算价格规则
- 不直接访问旧系统 Controller 逻辑

## 5. 当前骨架文件说明

- `Controller/OrderController.php`：仅示例 Controller 如何调用 Application Service
- `Application/Services/OrderApplicationService.php`：订单应用服务占位
- `Domain/.gitkeep`：领域层占位目录
- `Infrastructure/.gitkeep`：基础设施层占位目录
- `Tests/.gitkeep`：模块测试目录占位

## 6. 对应 B 阶段设计来源

- B1 Laravel 模块化单体结构设计
- B36 订单主生命周期模块边界设计
- B37 订单状态机、续时子单和异常流转设计
