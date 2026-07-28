# 本地 `chaojidanke.com` 前后端同域承载配置说明

## 目标

让本地访问：

- `http://chaojidanke.com/dashboard` 打开管理后台前端页面
- `http://chaojidanke.com/api/**` 访问 Laravel 后端接口

实现“同一个域名同时承载后台前端页面和后端 API”。

## 当前本机前提

### 1. hosts 映射

本机已存在：

```txt
127.0.0.1 chaojidanke.com
```

### 2. 本地服务端口

- 管理后台前端：`127.0.0.1:5174`
- Laravel 后端：`127.0.0.1:8080`
- Nginx：监听 `80`

## 本次修改文件

### 1. Nginx 站点配置

文件：

`D:\phpstudy_pro\Extensions\Nginx1.15.11\conf\vhosts\chaojidanke.com_80.conf`

### 2. 管理后台 Vite 开发配置

文件：

`E:\fudong\online-code\supereggshell-new\frontend\admin\vite.config.ts`

### 3. 原配置备份

文件：

`D:\phpstudy_pro\Extensions\Nginx1.15.11\conf\vhosts\chaojidanke.com_80.conf.bak-codex-20260621`

## 修改前

原来 `chaojidanke.com` 直接指向 Laravel `public`：

- 所有请求都落到后端
- 所以访问 `/dashboard` 时，后端把它当作接口/资源路由
- 最终返回：

```json
{"code":140404,"message":"接口或资源不存在"}
```

## 修改后

新的 Nginx 转发逻辑：

### `/api/**`

转发到：

```txt
http://127.0.0.1:8080
```

### `/up`

转发到：

```txt
http://127.0.0.1:8080
```

### `/storage/**`

转发到：

```txt
http://127.0.0.1:8080
```

### 其他页面路径

例如：

- `/`
- `/login`
- `/dashboard`
- `/stores`

统一转发到：

```txt
http://127.0.0.1:5174
```

也就是管理后台前端开发服务。

## 当前配置内容

```nginx
server {
        listen       80;
        server_name  chaojidanke.com;

        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        location /api/ {
            proxy_pass http://127.0.0.1:8080;
        }

        location /up {
            proxy_pass http://127.0.0.1:8080;
        }

        location /storage/ {
            proxy_pass http://127.0.0.1:8080;
        }

        location / {
            proxy_pass http://127.0.0.1:5174;
        }
}
```

## Vite 额外修复

因为现在浏览器是通过 `http://chaojidanke.com/login` 和 `http://chaojidanke.com/dashboard` 访问前端页面，
而前端开发服务实际运行在 `127.0.0.1:5174`，所以 Vite 会进行 Host 校验。

如果没有额外放行，会出现报错：

```txt
Blocked request. This host ("chaojidanke.com") is not allowed.
```

因此本次还额外修改了：

`E:\fudong\online-code\supereggshell-new\frontend\admin\vite.config.ts`

新增：

```ts
allowedHosts: ['chaojidanke.com']
```

这样 Vite 才会接受来自 `chaojidanke.com` 的代理访问。

## 使用方式

### 启动后端

目录：

`E:\fudong\online-code\supereggshell-new\backend`

命令：

```powershell
php artisan serve --host=127.0.0.1 --port=8080
```

### 启动管理后台前端

目录：

`E:\fudong\online-code\supereggshell-new\frontend\admin`

命令：

```powershell
npm run dev
```

### 重载 Nginx

命令：

```powershell
D:\phpstudy_pro\Extensions\Nginx1.15.11\nginx.exe -s reload
```

## 访问地址

以后优先使用：

- 登录页：`http://chaojidanke.com/login`
- 后台首页：`http://chaojidanke.com/dashboard`

接口示例：

- `http://chaojidanke.com/api/admin/auth/login`
- `http://chaojidanke.com/up`

## 说明

这次做的是“本地开发态同域承载”：

- 页面仍然来自 Vite 开发服务
- 接口仍然来自 Laravel 开发服务
- 只是通过 Nginx 把它们统一挂到 `chaojidanke.com`

这比直接访问 `127.0.0.1:5174` 更接近真实线上域名结构，也更适合后续调试 Cookie、登录态、跨域和回调链路。
