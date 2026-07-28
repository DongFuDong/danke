# 门店与房间模块接口契约

## 1. 文档目标

本文件记录旧系统用户端、商户端、平台后台接口，并给出新系统建议契约，供后续模块实现直接参考。

## 2. 用户端旧接口

| 旧接口 | 旧用途 | 旧页面 |
|---|---|---|
| `POST /index/store` | 门店列表 | `pages/index/index.vue`, `pages/store/list.vue`, `pages/store/index.vue` |
| `GET /index/storeDetail` | 门店详情 | `pages/index/index.vue`, `pages/subpackage1/store/detail.vue` |
| `POST /index/carport` | 房间列表 | `pages/subpackage1/store/detail.vue` |
| `POST /index/carportDetail` | 房间详情 | `components/reservationPopup.vue`, `pages/subpackage1/store/detail.vue` |
| `POST /index/carportChooseList` | 按分类分组的房间选择弹层 | `pages/store/index.vue` |
| `POST /index/recharge` | 充值活动/套餐 | `pages/store/index.vue` |
| `POST /index/coupon` | 优惠券/卡券列表 | `pages/index/index.vue`, `pages/store/index.vue` |

## 3. 商户端旧接口

| 旧接口 | 旧用途 | 旧页面 |
|---|---|---|
| `POST /api/alliance/index` | 当前门店上下文 + 权限 + 首页汇总 | 商户首页 |
| `POST /api/alliance/index2` | 新版首页看板汇总 | `pages/board/board.vue` |
| `POST /api/alliance/carportPageList` | 房间分页看板列表 | `pages/board/board.vue` |
| `POST /api/alliance/storeDetail` | 门店配置详情 | `setStore.vue` |
| `POST /api/alliance/storeEdit` | 保存门店配置 | `setStore.vue` |
| `POST /api/store/carportCate` | 房间分类列表 | 房间分类页 |
| `POST /api/store/carportCateEdit` | 房间分类/分时段价格维护 | 房间分类编辑页 |
| `GET /api/index/carportEditDetail1` | 房间编辑详情 | 设备管理/房间详情辅助入口 |

## 4. 平台后台旧接口

| 旧入口 | 旧用途 |
|---|---|
| `admin/Company::storePrice*` | 套餐价维护 |
| `admin/Vip::dayEdit()` | 会员日价格维护 |
| `admin/Company::carportCate*` | 房间分类与价格维护 |
| `admin/Company::carportEdit()` | 房间主体维护 |

## 5. 新系统建议接口分层

## 5.1 用户端

### 门店

- `GET /api/user/stores`
  - 查询附近门店
- `GET /api/user/stores/{storeId}`
  - 查询门店详情

### 房间

- `GET /api/user/stores/{storeId}/rooms`
  - 查询门店房间列表
- `GET /api/user/stores/{storeId}/room-categories`
  - 查询房间分类与分类摘要
- `GET /api/user/rooms/{roomId}`
  - 查询房间详情
- `GET /api/user/rooms/{roomId}/reservation-slots`
  - 查询预约时段

### 价格

- `GET /api/user/stores/{storeId}/package-price-plans`
  - 查询套餐价
- `GET /api/user/rooms/{roomId}/price-preview`
  - 查询当前时段价格摘要

## 5.2 商户端

### 当前门店上下文

- `GET /api/merchant/current-store`
  - 代替旧 `Alliance::index()` 中的门店上下文部分

### 看板

- `GET /api/merchant/stores/{storeId}/dashboard`
  - 代替旧 `index2()`
- `GET /api/merchant/stores/{storeId}/rooms`
  - 代替旧 `carportPageList()`

### 门店设置

- `GET /api/merchant/stores/{storeId}`
- `PATCH /api/merchant/stores/{storeId}`
- `GET /api/merchant/stores/{storeId}/media`
- `PUT /api/merchant/stores/{storeId}/media`
- `GET /api/merchant/stores/{storeId}/business-hours`
- `PUT /api/merchant/stores/{storeId}/business-hours`

### 房间与分类

- `GET /api/merchant/stores/{storeId}/room-categories`
- `POST /api/merchant/stores/{storeId}/room-categories`
- `PATCH /api/merchant/room-categories/{categoryId}`
- `GET /api/merchant/rooms/{roomId}`
- `PATCH /api/merchant/rooms/{roomId}`
- `POST /api/merchant/rooms/{roomId}/state-transitions`

### 价格规则

- `GET /api/merchant/room-categories/{categoryId}/segment-price-rules`
- `PUT /api/merchant/room-categories/{categoryId}/segment-price-rules`
- `GET /api/merchant/stores/{storeId}/package-price-plans`
- `PUT /api/merchant/stores/{storeId}/package-price-plans`

## 5.3 平台后台

- `GET /api/admin/stores`
- `GET /api/admin/stores/{storeId}`
- `PATCH /api/admin/stores/{storeId}`
- `GET /api/admin/stores/{storeId}/package-price-plans`
- `PUT /api/admin/stores/{storeId}/package-price-plans`
- `GET /api/admin/stores/{storeId}/member-day-rules`
- `PUT /api/admin/stores/{storeId}/member-day-rules`

## 6. 必须保留的返回字段摘要

### 6.1 用户端门店详情最小返回

- `storeId`
- `storeName`
- `address`
- `distance`
- `cover`
- `pics`
- `mapPics`
- `wifiName`
- `wifiPassword`
- `rechargeActivities`

### 6.2 用户端房间详情最小返回

- `roomId`
- `roomName`
- `roomState`
- `categoryId`
- `categoryName`
- `businessType`
- `features`
- `cover`
- `gallery`
- `currentPrice`
- `segmentPriceRules`
- `packagePricePlans`
- `depositAmount`
- `minimumChargeAmount`
- `reservationSlots`

### 6.3 商户端房间看板最小返回

- `roomId`
- `roomName`
- `roomState`
- `roomStateText`
- `categoryId`
- `categoryName`
- `roomType`
- `featureNames`
- `currentOrder`
- `lastOrderEndAt`

## 7. 旧到新的接口拆分原则

1. 旧 `storeDetail()` 拆成门店主体、媒体、第三方绑定、营业时间 4 类数据。
2. 旧 `carportDetail()` 拆成房间主体、价格摘要、预约时段 3 类数据。
3. 旧 `carportPageList()` 只保留看板所需摘要字段，不再混入过多价格真相。
4. 套餐价与会员日都必须有独立接口，不继续藏在门店详情/房间详情里。
