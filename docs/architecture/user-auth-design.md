# 用户认证与账号体系设计骨架

## 1. 文档目的

- 用途：承接 B12、B13、B18 中已经确认的用户中心设计，形成 C 阶段可继续细化的认证与账号体系文档骨架。
- 适用任务编号：C11 / B12 / B13 / B18
- 最近更新时间：2026-06-03
- 当前负责人：

## 2. 旧代码路径 / 旧文件路径

### 2.1 旧后端入口

- `superEggshell-server/application/api/controller/Index.php`
- `superEggshell-server/application/api/controller/User.php`
- `superEggshell-server/application/common/controller/Wechat.php`
- `superEggshell-server/application/api/controller/Base.php`

### 2.2 旧前端入口

- `superEggshell-user/pages/register/index.vue`
- `superEggshell-user/common/http.js`
- `superEggshell-user/pages/my/index.vue`

## 3. 关键方法

| 旧文件路径 | 关键方法 | 当前职责 | 关联旧表 | 当前问题 |
|---|---|---|---|---|
| `Index.php` | `login()` | 微信小程序登录、查/建会员、发 token | `hy_member`、`hy_member_login` | 登录、注册、会员建档未拆分 |
| `Index.php` | `register()` | 老注册与推荐处理 | `hy_member` | 历史兼容逻辑混杂 |
| `User.php` | `bindMobile()` | 手机号绑定、导入会员合并 | `hy_member`、`hy_balance` | 绑定接口直接改钱包 |
| `Wechat.php` | `getSessionKey()` | `code2session` | 无 | 未独立为身份适配器 |
| `Wechat.php` | `getPhoneNumber()` | 手机号解密 | 无 | 与业务耦合 |
| `Base.php` | `initialize()` | 旧 token 鉴权 | `hy_member_login` | 中间件化困难 |

## 4. 旧表

| 旧表 | 当前用途 | 关键字段 | 新系统建议 |
|---|---|---|---|
| `hy_member` | 用户身份 + 会员基础资料混合 | `openid`、`mobile`、`nickname`、`headimg`、`status` | `users` + `user_auth_identities` + 会员侧拆分 |
| `hy_member_login` | 登录态/session | `session_key`、`last_login_time` | `user_sessions`、`user_login_events` |

## 5. 已确认业务规则

- 用户中心只负责“这个人是谁、能不能登录、绑定了哪些身份、当前 session 是否有效”。
- 一个用户可以绑定多个身份：微信 openid、unionid、手机号、旧会员 ID。
- 登录后未绑定手机号允许进入浏览态，关键交易动作由“已绑定手机号”规则拦截。
- 手机号绑定若触发导入会员合并，用户中心只发 `UserMerged` 事件，不直接改钱包和权益真相。
- 新系统正式鉴权统一使用 `Authorization: Bearer <token>`。

## 6. 设计骨架

### 6.1 模块边界

```text
UserCenter 只负责：
1. 微信登录
2. 手机号绑定
3. 账号状态（active/frozen/cancelled/merged）
4. token / session
5. 账号合并事件

UserCenter 不负责：
1. 钱包余额查询与修改
2. 会员等级与成长值
3. 卡券和第三方券
4. 充值与支付
```

### 6.2 新表建议

- `users`
- `user_auth_identities`
- `user_sessions`
- `user_login_events`
- `user_merge_records`

### 6.3 目标接口建议

- `POST /api/user/auth/wechat-login`
- `POST /api/user/auth/bind-mobile`
- `GET /api/user/profile`

## 7. 风险点

- 旧 token 与 `hy_member_login` 强耦合，切换 Bearer token 需要灰度策略。
- `bindMobile()` 目前直接改钱包和资料，若不先切断副作用，迁移会很危险。
- 前端当前把“登录成功”和“手机号已绑定”混为一个判断，需要接口显式返回 `requires_bind_mobile`。

## 8. 待确认问题

| 编号 | 问题 | 当前判断 | 备注 |
|---|---|---|---|
| UA-001 | 旧 token 兼容期多长 | C 阶段先读兼容，再逐步切新 token | 影响所有用户端请求 |
| UA-002 | unionid 缺失时的账号合并策略 | 初期以 openid + mobile 为主 | 影响跨端统一账号 |
| UA-003 | 冻结/注销用户对旧 token 是否立即失效 | 应立即失效 | 需统一会话失效规则 |
| UA-004 | 旧导入会员没有 openid 时如何回放历史合并 | 需要迁移规则 | 与钱包/权益补偿相关 |

## 9. 新系统建议

### 9.1 C 阶段落地建议

1. 先建立 `UserCenter` 骨架与身份适配器接口。
2. 再落 `Bearer token + session` 新模型。
3. 最后补旧 `/index/login`、`/user/bindMobile` 兼容层。

### 9.2 后续补充方向

- 登录态状态机
- EnsureMobileBound 中间件
- 用户合并事件补偿链路
- 旧 token 兼容 DTO 与响应字段映射

