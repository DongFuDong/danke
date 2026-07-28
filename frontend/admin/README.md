# 超级蛋壳平台主管台

Vue 3 + Vite + TypeScript 平台后台初始化工程。

## 本地开发

```bash
npm.cmd install
npm.cmd run dev
```

## 可用脚本

- `npm.cmd run dev`：启动开发服务器
- `npm.cmd run build`：类型检查并构建
- `npm.cmd run lint`：执行 ESLint
- `npm.cmd run format`：执行 Prettier 格式化
- `npm.cmd run format:check`：检查 Prettier 格式

## 环境约定

- 后台接口前缀：`/api/admin`
- Vite 开发代理默认转发到：`http://127.0.0.1:8000`
- 默认启用 mock 登录，可通过 `VITE_ADMIN_AUTH_MODE=api` 切换到真实登录接口
