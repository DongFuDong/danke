# 发布检查表

## 构建闸门
- [x] `npm run typecheck` 通过
- [x] `npm run test` 通过
- [x] `npm run build:h5:test` 通过
- [x] `npm run build:h5:staging` 通过
- [x] `npm run build:h5:prod` 通过
- [x] `npm run qa:release` 通过并留档

## 配置核对
- [x] 四套环境文件包含发布、灰度、登录路由相关键
- [x] `public/runtime-config.json` 可作为运行时覆盖层
- [ ] 联调环境的 `baseURL`、版本号、发布渠道已替换成真实值
- [ ] 灰度白名单、`fallbackUrl`、兼容提示已按上线批次确认

## 页面与诊断
- [x] 启动日志、灰度提示、诊断复制文本无乱码
- [x] “我的”页可复制环境、版本、灰度、用户标识、最近请求 trace、最近埋点
- [x] 预约确认、支付结果、订单详情关键发布路径文案无乱码
- [ ] `pages.json` 标题与联调环境页面展示再次人工确认

## 埋点与排障
- [x] `page_view` 覆盖首页、门店、预约、确认、结果、订单列表、订单详情、我的
- [x] `booking_submit_click` 已接入预约确认页
- [x] `payment_launch` 已接入支付发起前
- [x] `payment_success` 已接入支付成功直跳与结果页补单成功
- [x] `order_detail_view` 已接入订单详情加载成功
- [x] `coupon_apply` 已接入卡券选择 / 取消
- [ ] 联调环境抓取至少一组真实 `traceId`

## 上线门槛
- [ ] 门店联调通过
- [ ] 预约联调通过
- [ ] 价格联调通过
- [ ] 支付联调通过
- [ ] 订单联调通过
- [ ] 会员联调通过
- [ ] 卡券主路径联调通过
- [ ] 消息域如未联通，已在灰度期隐藏入口

## 回滚演练
- [ ] 非白名单账号访问灰度拦截正常
- [ ] 白名单账号访问新版本正常
- [ ] 关闭灰度后立即放量成功
- [ ] `fallbackUrl` 指向旧入口后可正常跳转
