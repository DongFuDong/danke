# 灰度配置说明

## 配置来源
- 构建期：`.env.development`、`.env.test`、`.env.staging`、`.env.production`
- 运行时：`public/runtime-config.json`
- 生效优先级：运行时配置优先，环境变量兜底

## 固定环境键
- `VITE_USER_API_BASE_URL`
- `VITE_USER_API_DEBUG`
- `VITE_USER_APP_ENV`
- `VITE_USER_APP_VERSION`
- `VITE_USER_API_VERSION`
- `VITE_USER_ANALYTICS_ENABLED`
- `VITE_USER_GRAY_ENABLED`
- `VITE_USER_GRAY_ALLOW_GUEST`
- `VITE_USER_GRAY_FALLBACK_URL`
- `VITE_USER_RELEASE_CHANNEL`
- `VITE_LOGIN_ROUTE`
- `VITE_BIND_MOBILE_ROUTE`

## runtime-config.json 字段
- `appEnv`
- `appVersion`
- `apiVersion`
- `analyticsEnabled`
- `releaseChannel`
- `grayRelease.enabled`
- `grayRelease.allowGuests`
- `grayRelease.whitelistUserIds`
- `grayRelease.whitelistMobiles`
- `grayRelease.fallbackUrl`
- `grayRelease.compatNotice`

## 灰度判定规则
1. 灰度关闭：全部放行
2. 灰度开启且命中白名单：放行
3. 灰度开启但未命中且存在 `fallbackUrl`：弹兼容提示并跳旧入口
4. 灰度开启但未命中且缺少 `fallbackUrl`：停留当前页并提示使用旧入口
5. 游客是否放行由 `allowGuests` 控制

## 回滚方案
- 快速回滚：将 `runtime-config.json` 中 `grayRelease.enabled` 改为 `false`
- 定向回滚：保留灰度开启，仅清空 `whitelistUserIds`、`whitelistMobiles`
- 兼容回滚：配置 `grayRelease.fallbackUrl` 指向旧 H5 或旧入口

## 发布前核对项
- `compatNotice` 为自然中文，且与当前灰度阶段一致
- `fallbackUrl` 可实际访问
- 白名单账号、游客、非白名单账号三条路径都已演练
- 关闭灰度后无需重新发包即可恢复放量
