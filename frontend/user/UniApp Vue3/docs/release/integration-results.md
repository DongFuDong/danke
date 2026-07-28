# 联调结果

## 基线结论
- 本地发布闸门已通过：`npm run typecheck`、`npm run test`、`npm run build:h5:test`、`npm run build:h5:staging`、`npm run build:h5:prod`
- 本轮按“发布基线闭环”收口，未接入真实联调账号、样本门店、支付沙箱的数据域统一标记为 `blocked`
- 真实联调时必须补齐：样本账号、样本门店、样本订单、可用卡券、支付沙箱、关键 `traceId`

| 业务域 | 入口页 | 依赖 API | 样本账号 / 数据 | 预期结果 | 实际结果 | 状态 | 责任人 | 日期 | 关键 TraceId |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 门店 | `/src/pages/home/index`、`/src/pages/store/detail` | `storeApi.list/detail` | 缺少联调账号、样本门店 | 门店列表、门店详情、城市切换链路可用 | 页面、SDK、本地构建已通过；待真实门店数据验证 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 预约 | `/src/pages/booking/index` | `bookingApi.getBookableRooms`、`bookingApi.getRoomAvailableSlots` | 缺少可预约门店、房间、时段样本 | 仅展示后端返回时段，售罄时可阻断提交 | 页面与 DTO 已接通；待真实时段数据联调 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 价格 | `/src/pages/booking/confirm` | `bookingApi.previewBookingPrice` | 缺少价格试算样本 | 试算金额、优惠变化以后端返回为准 | 试算接线已完成，待真实价格样本验证 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 卡券 | `/src/pages/booking/confirm`、`/src/pages/me/coupons` | `benefitApi.listCoupons` | 缺少可用卡券样本 | 可展示可用卡券并记录 `coupon_apply` 埋点 | SDK、页面、埋点已就位；待真实卡券样本验证 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 支付 | `/src/pages/booking/confirm`、`/src/pages/booking/result` | `bookingApi.createBooking`、`bookingApi.createBookingPayment`、`bookingApi.getBookingDetail` | 缺少支付沙箱、样本预约号 | 可发起支付、可落结果页、可补拿订单号 | 支付流转与结果页已接线；待真实支付联调 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 订单 | `/src/pages/order/index`、`/src/pages/order/detail` | `orderApi.list/detail/pay/refund` | 缺少样本订单、可补支付订单 | 列表、详情、继续支付、取消入口可用 | 页面、DTO、埋点已接通；待真实订单样本验证 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 会员 | `/src/pages/me/index` | `profileApi`、`walletApi`、`pointsApi`、`benefitApi` | 缺少会员联调账号 | 余额、积分、卡券摘要与诊断入口可用 | 会员摘要、诊断入口、本地冒烟已完成；待真实账号验证 | blocked | 待分配 | 2026-06-12 | 待补充 |
| 消息 | `/src/pages/content/messages` | `messageApi.list`、`messageApi.unreadSummary` | 缺少消息样本账号与未读消息数据 | 消息列表、未读摘要、清空能力可用 | 页面与 SDK 已存在；待真实消息数据联调 | blocked | 待分配 | 2026-06-12 | 待补充 |

## 本地 QA 记录
- `typecheck`：通过
- `test`：通过
- `build:h5:test`：通过
- `build:h5:staging`：通过
- `build:h5:prod`：通过
- 当前不阻塞核心闭环的剩余项：真实联调数据、支付沙箱、业务 trace 采样
