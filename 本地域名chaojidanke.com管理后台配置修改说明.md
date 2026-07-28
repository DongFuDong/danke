# 本地域名 `chaojidanke.com` 管理后台配置修改说明

## 说明

本次修改目标是让 `supereggshell-new` 项目在本地使用 `chaojidanke.com` 作为后端访问域名时，管理后台页面可以正常联通后端接口并完成登录。

当前本机 `hosts` 已存在映射：

```txt
127.0.0.1 chaojidanke.com
```

因此本次主要调整前端开发代理和后端自身域名配置，不改业务代码。

## 修改文件列表

### 1. `E:\fudong\online-code\supereggshell-new\frontend\admin\.env.development`

#### 修改前

```env
VITE_ADMIN_API_PROXY_TARGET=http://127.0.0.1:8001
```

#### 修改后

```env
VITE_ADMIN_API_PROXY_TARGET=http://chaojidanke.com
```

#### 修改原因

- 管理后台本地开发时通过 Vite 代理转发 `/api`
- 原来代理目标指向 `127.0.0.1:8001`
- 当前本地后端实际使用的是 `chaojidanke.com`
- 改为 `http://chaojidanke.com` 后，前端请求会统一走本地域名

---

### 2. `E:\fudong\online-code\supereggshell-new\backend\.env`

#### 修改前

```env
APP_URL=http://127.0.0.1:8080
SESSION_DOMAIN=null
```

#### 修改后

```env
APP_URL=http://chaojidanke.com
SESSION_DOMAIN=chaojidanke.com
```

#### 修改原因

- `APP_URL` 改为本地后端域名，避免系统生成 URL、回调地址、资源地址时继续使用 `127.0.0.1:8080`
- `SESSION_DOMAIN` 改为 `chaojidanke.com`，让后端会话、Cookie、登录态与当前本地域名保持一致

## 本次未修改的文件

- 未修改管理后台业务代码
- 未修改接口实现代码
- 未修改数据库配置
- 未修改商户端、用户端前端代码

## 修改后的验证结果

### 后端接口验证

访问：

```txt
http://chaojidanke.com/up
```

结果：可正常返回 `200`

### 管理后台登录接口验证

请求：

```txt
POST http://chaojidanke.com/api/admin/auth/login
```

测试账号：

```txt
admin / admin123456
```

结果：接口返回成功

## 修改后需要执行的操作

### 1. 清理 Laravel 配置缓存

在目录：

`E:\fudong\online-code\supereggshell-new\backend`

执行：

```powershell
php artisan config:clear
php artisan cache:clear
```

### 2. 启动后端

```powershell
php artisan serve --host=127.0.0.1 --port=8080
```

### 3. 启动管理后台前端

在目录：

`E:\fudong\online-code\supereggshell-new\frontend\admin`

执行：

```powershell
npm run dev
```

### 4. 浏览器访问

```txt
http://127.0.0.1:5174/login
```

前端会通过 Vite 代理把 `/api/admin` 请求转发到：

```txt
http://chaojidanke.com
```

## 额外说明

如果后续你想把前端页面本身也切成 `http://chaojidanke.com` 域名访问，而不再使用 `127.0.0.1:5174`，那就还需要额外配置：

- 本地 Nginx / Apache 反向代理
- 前端打包产物托管目录
- 同域转发 `/api`

这次修改还没有做到那一步，这次是先让“管理后台开发页面 + 本地域名后端”顺利跑通。
