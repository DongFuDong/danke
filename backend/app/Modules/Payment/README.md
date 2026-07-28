# Payment Module

## 1. 模块职责

Payment 模块负责支付单、支付流水、退款执行腿、回调事实与支付状态真相。

## 2. 本模块拥有的业务边界

- 支付单入口占位
- 支付流水入口占位
- 退款执行腿入口占位
- 支付回调事实入口占位
- 幂等支付处理入口占位

## 3. 允许调用的中心/模块

- OrderCenter
- BookingCenter
- BillingCenter
- WalletCenter
- RefundCenter

## 4. 明确禁止承担的职责

- 不直接推进订单复杂状态
- 不直接推进预约复杂状态
- 不直接处理设备联动
- 不直接承接业务页面逻辑

## 5. 当前骨架文件说明

- `Controller/PaymentController.php`：仅示例 Controller 如何调用 Application Service
- `Application/Services/PaymentApplicationService.php`：支付应用服务占位
- `Domain/.gitkeep`：领域层占位目录
- `Infrastructure/.gitkeep`：基础设施层占位目录
- `Tests/.gitkeep`：模块测试目录占位

## 6. 对应 B 阶段设计来源

- B1 Laravel 模块化单体结构设计
- B40 支付中心模块边界与渠道抽象设计
- B41 支付回调与幂等补单机制设计
- B42 退款中心与售后规则设计
