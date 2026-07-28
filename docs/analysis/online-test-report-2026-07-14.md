# 线上环境测试报告

## 基本信息
- 测试日期：2026-07-14
- 测试时间：20:20 - 20:26（Asia/Shanghai）
- 测试目标：
  - 后端 API：`https://backendtest.chaojidank.com`
  - 管理后台：`https://admintest.chaojidank.com/login`
- 测试方式：接口冒烟 + 三端主链路验证 + 真实测试订单创建与回收
- 测试账号：
  - 后台：`admin / admin123456`
  - 商户端：`test_owner_17 / Test@123456`
  - 用户端：`POST /api/user/auth/wechat-login` 演示登录

## 测试范围
1. 域名、静态资源、健康检查
2. 后台登录与核心页面接口
3. 商户端登录、上下文、门店、订单接口
4. 用户端登录、门店、房间、订单接口
5. 用户端锁单、下单
6. 三端订单可见性
7. 测试数据回收

## 一、环境连通性

### 1.1 健康检查
| 检查项 | 结果 | 说明 |
| --- | --- | --- |
| `GET /up` | 通过 | `200` |
| `GET /api/open/health` | 通过 | `200` |
| `GET /api/admin/health` | 通过 | `200` |
| `GET /api/merchant/health` | 通过 | `200` |
| `GET /api/user/health` | 通过 | `200` |
| `GET https://admintest.chaojidank.com/login` | 通过 | `200` |

### 1.2 管理后台静态资源
| 资源 | 结果 | 说明 |
| --- | --- | --- |
| `/assets/index-BmKqa4Qb.js` | 通过 | `200` |
| `/assets/index-BNWxloPU.css` | 通过 | `200` |

### 1.3 CORS 预检
| 项目 | 结果 |
| --- | --- |
| `OPTIONS /api/admin/auth/login` | `204` |
| `Access-Control-Allow-Origin` | `*` |
| `Access-Control-Allow-Methods` | `POST` |
| `Access-Control-Allow-Headers` | `authorization,content-type,x-requested-with,x-trace-id,accept` |

说明：
- 当前浏览器访问未被阻塞。
- 但返回头与此前约定的显式白名单策略不完全一致，存在部署漂移。

## 二、后台链路测试

### 2.1 登录与鉴权
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/admin/auth/login` | 通过 | Trace: `01KXG910WQ3KX373R37KR1TSZE` |
| `GET /api/admin/me` | 通过 | Trace: `01KXG92EC2NJ7WCGF0M52ZV5GT` |

### 2.2 核心业务接口
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `GET /api/admin/stores?page=1&page_size=3` | 通过 | 返回 1 家门店：`超级蛋壳测试门店` |
| `GET /api/admin/dashboard/overview` | 通过 | 返回汇总看板 |
| `GET /api/admin/analysis/overview` | 通过 | 返回分析概览 |
| `GET /api/admin/third-party-platforms/overview` | 通过 | 返回第三方平台概览 |
| `GET /api/admin/devices/health-dashboard` | 通过 | 返回设备健康面板 |
| `GET /api/admin/orders?page=1&page_size=5` | 通过 | 可查询测试订单 |

### 2.3 结论
- 后台线上管理页与线上 API 已经连通。
- 基础登录、门店、看板、分析、第三方平台、设备健康均可正常取数。

## 三、商户端链路测试

### 3.1 登录与上下文
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `GET /api/merchant/auth/account-options?account=test_owner_17` | 通过 | 返回 2 个选项 |
| `POST /api/merchant/auth/login` | 通过 | Trace: `01KXG911FAK6M1R5CY69SSAQFE` |
| `GET /api/merchant/me/context` | 通过 | 返回当前商户上下文 |
| `GET /api/merchant/me/menus` | 通过 | 返回 5 组菜单 |
| `GET /api/merchant/current-store` | 通过 | 当前门店：`超级蛋壳测试门店` |
| `GET /api/merchant/stores` | 通过 | 返回 1 家门店 |
| `GET /api/merchant/stores/4/dashboard` | 通过 | 门店工作台取数正常 |
| `GET /api/merchant/orders?page=1&page_size=5` | 通过 | 可查询测试订单 |

### 3.2 业务动作测试
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/merchant/orders/manual-start` | 失败 | `500`，异常 `OrderStateTransitionException`，Trace: `01KXG9CVNWQEHV221XSRW13Q45` |

### 3.3 结论
- 商户端登录、上下文、门店、订单读取已通。
- 商户端订单动作存在状态机异常兜底缺失，当前不能视为完整闭环通过。

## 四、用户端链路测试

### 4.1 登录与基础读取
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/user/auth/wechat-login` | 通过 | Trace: `01KXG912Z6BDYRRWVPN592CNPB` |
| `GET /api/user/me` | 通过 | 返回演示用户 |
| `GET /api/user/profile` | 通过 | 返回本地调试用户资料 |
| `GET /api/user/stores?page=1&page_size=3` | 通过 | 返回 1 家门店 |
| `GET /api/user/stores/4/rooms?page=1&page_size=3` | 通过 | 返回 1 个房间 |
| `GET /api/user/orders?page=1&page_size=5` | 通过 | 可查询测试订单 |

### 4.2 可约与锁单
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `GET /api/user/rooms/2/available-slots` | 通过 | 返回 2 个可约时段 |
| `POST /api/user/bookings/lock` | 通过 | Trace: `01KXG96ZZT6BHYFW2AA0Q0KZ6S` |

锁单结果：
- `lock_no`: `BL-JGEQGA7IQAEL`
- `lock_token`: `2c9ad05b-3d1e-4f9f-a05f-38891413f0fe`

### 4.3 下单
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/user/orders` | 通过 | Trace: `01KXG98NXZYFSQW5WXYF7GSC0G` |

订单结果：
- 订单号：`ORD-20260714202242WVW4HA`
- 下单时间：2026-07-14 20:22:42
- 使用时间：2026-07-15 12:00:00 至 2026-07-15 13:00:00
- 订单状态：`PENDING_PAYMENT`
- 应付金额：`0.00`

### 4.4 支付
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/user/orders/ORD-20260714202242WVW4HA/pay` | 失败 | `422`，`amount validation.min.numeric`，Trace: `01KXG9E6ECPC8GJXE60905K5SF` |

### 4.5 结论
- 用户端登录、门店、房间、可约时段、锁单、下单均已连通。
- 零金额订单当前无法继续支付或自动流转，导致用户主链路中断。

## 五、三端订单可见性

对订单 `ORD-20260714202242WVW4HA` 的验证结果：

| 端 | 查询结果 | 订单状态 |
| --- | --- | --- |
| 用户端 | 可查询 | `PENDING_PAYMENT` |
| 商户端 | 可查询 | `PENDING_PAYMENT` |
| 管理后台 | 可查询 | `PENDING_PAYMENT` |

说明：
- 三端对同一订单的“存在性”是一致的。
- 但字段展示存在问题，见下方缺陷记录。

## 六、测试中发现的问题

### 6.1 零金额订单无法完成支付流转
- 现象：`payable_amount = 0.00` 的订单调用支付接口直接报参数校验错误。
- 影响：零金额订单无法自然进入可使用态，用户主链路中断。

### 6.2 商户端手动开台接口返回 500
- 现象：对 `PENDING_PAYMENT` 订单调用 `manual-start`，接口抛出 `OrderStateTransitionException`。
- 影响：商户端订单动作接口未做业务兜底，线上直接暴露 500。

### 6.3 订单字段存在乱码
- 现象：订单接口中的 `store_name`、`room_name` 显示为 `????`、`?? 001 ?`。
- 影响：商户端和用户端订单展示不可信，后台部分订单明细也受影响。

### 6.4 CORS 配置与预期不完全一致
- 现象：预检返回 `Access-Control-Allow-Origin: *`，不是显式域名白名单。
- 影响：当前不阻断访问，但后续如引入更严格前端策略，存在环境漂移风险。

## 七、测试数据回收

### 7.1 回收动作
| 接口 | 结果 | 备注 |
| --- | --- | --- |
| `POST /api/user/orders/ORD-20260714202242WVW4HA/cancel` | 通过 | Trace: `01KXG9ERQBW4GGN4N26RCRESPP` |

### 7.2 回收结果
- 订单状态：`CANCELLED`
- 锁单已释放
- 三端重新查询后，用户端和后台均已看到取消状态

## 八、总体结论

### 8.1 已通过
1. 线上测试域名、后台静态资源、健康检查全部可用
2. 后台登录与核心页面接口可用
3. 商户端登录、上下文、门店、订单读取可用
4. 用户端登录、门店、房间、时段、锁单、下单可用
5. 三端都能看到同一笔测试订单

### 8.2 未通过
1. 零金额订单支付/自动流转未打通
2. 商户端手动开始使用接口未做异常兜底
3. 订单链路中文字段存在乱码

### 8.3 判定
- 当前线上测试环境可判定为：**基础可用，主链路部分通过，完整交易闭环未通过**
- 在修复以下问题前，不建议把“线上测试环境已通过完整联调”作为结论：
  1. 零金额订单流转
  2. 商户端 `manual-start` 的 500 异常
  3. 订单字段乱码
