# Room Module

## 1. 模块职责

Room 模块负责房间资料、房间分类、房间图片、设施标签与房态状态机协作。

## 2. 本模块拥有的业务边界

- 房间主档入口占位
- 房间分类入口占位
- 房间图片入口占位
- 房间设施入口占位
- 房态状态机入口占位

## 3. 允许调用的中心/模块

- StoreCenter
- OrderCenter
- BookingCenter
- DeviceCenter
- CleaningCenter

## 4. 明确禁止承担的职责

- 页面不得直接改房态
- 不直接承担订单支付逻辑
- 不直接承担价格计算逻辑
- 不直接拼设备协议

## 5. 当前骨架文件说明

- `Controller/RoomController.php`：仅示例 Controller 如何调用 Application Service
- `Application/Services/RoomApplicationService.php`：房间应用服务占位
- `Domain/.gitkeep`：领域层占位目录
- `Infrastructure/.gitkeep`：基础设施层占位目录
- `Tests/.gitkeep`：模块测试目录占位

## 6. 对应 B 阶段设计来源

- B1 Laravel 模块化单体结构设计
- B26 门店与房间模块边界设计
- B28 房间/台位资料、分类和设施标签设计
- B29 房态状态机和房态流水设计
