# Booking Module

## 1. 模块职责

Booking 模块负责预约生命周期、时段占用、改期、预约续时与预约转正式订单编排。

## 2. 本模块拥有的业务边界

- 预约单聚合入口
- 时段占用与释放入口
- 预约改期入口
- 预约续时入口
- 预约转正式订单编排入口

## 3. 允许调用的中心/模块

- BillingCenter
- PaymentCenter
- OrderCenter
- RoomCenter
- ShareCenter

## 4. 明确禁止承担的职责

- 不直接创建正式订单真相
- 不直接发设备命令
- 不直接推进支付交易状态
- 不直接拼价格规则

## 5. 当前骨架文件说明

- `Controller/BookingController.php`：仅示例 Controller 如何调用 Application Service
- `Application/Services/BookingApplicationService.php`：预约应用服务占位
- `Domain/.gitkeep`：领域层占位目录
- `Infrastructure/.gitkeep`：基础设施层占位目录
- `Tests/.gitkeep`：模块测试目录占位
- 新系统正式预约模块命名为 `Booking`
- 现有空目录 `Reservation` 视为历史占位，C4 不继续扩展，不作为新开发入口

## 6. 对应 B 阶段设计来源

- B1 Laravel 模块化单体结构设计
- B32 预约与时段模块边界设计
- B33 预约状态机和时段锁设计
- B34 预约支付、退款、转单和设备联动设计
