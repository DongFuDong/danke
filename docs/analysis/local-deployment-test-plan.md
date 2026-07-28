# Local Deployment And Integration Test Plan

## Goal
Run `supereggshell-new` locally with:

- admin H5
- merchant H5
- user H5
- WeChat mini-program import roots
- local Laravel API
- remote test database sample data

The plan below is for real business verification, not for a production-like ops rehearsal.

## Current verified topology

| Layer | Address | Status |
|---|---|---|
| Local Laravel backend | `http://127.0.0.1:8012` | conditional |
| Admin H5 | `http://127.0.0.1:5174` | pass |
| Merchant H5 | `http://127.0.0.1:5179` or actual Vite fallback port | pass |
| User H5 | `http://127.0.0.1:5180` | pass |
| Test admin domain | `https://admintest.chaojidank.com/login` | target |
| Test API domain | `https://backendtest.chaojidank.com` | target |

Additional runtime note:

- `backendtest.chaojidank.com` is the remote test API truth source.
- `8012` only counts as remote-test mode when started with explicit remote-test env injection.
- During the latest check, a newer merchant dev server was also observed on `5182`, while `5179` was still occupied by an older process.

## Data source

### Remote test database

- Host: `rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com`
- Port: `3306`
- Target DB: `super_eggshell_test`
- Legacy DB: `super_eggshell`

### Verified new-architecture sample counts

- `stores`: `18`
- `orders`: `9193`
- `merchant_users`: `30`

These counts were rechecked on `2026-06-17` from the local backend against the remote test database.

### Prefix rule

- new-schema tables are unprefixed
- legacy import reads explicit `hy_*` table names
- keep `DB_PREFIX` empty in remote-test mode
- keep `LEGACY_DB_PREFIX` empty unless the import layer is rewritten

## Frontend environment truth

### Admin

File: [frontend/admin/.env.test](/E:/fudong/online-code/supereggshell-new/frontend/admin/.env.test)

- `VITE_ADMIN_API_BASE_URL=https://backendtest.chaojidank.com/api/admin`
- `VITE_ADMIN_API_PROXY_TARGET=https://backendtest.chaojidank.com`

### Merchant

File: [frontend/merchant/.env.test](/E:/fudong/online-code/supereggshell-new/frontend/merchant/.env.test)

- `VITE_MERCHANT_API_BASE_URL=/api/merchant`
- `VITE_MERCHANT_API_PROXY_TARGET=https://backendtest.chaojidank.com`
- `VITE_MERCHANT_AUTH_MOCK_ENABLED=false`

### User

File: [frontend/user/UniApp Vue3/.env.test](/E:/fudong/online-code/supereggshell-new/frontend/user/UniApp%20Vue3/.env.test)

- `VITE_USER_API_BASE_URL=/api/user`
- `VITE_USER_API_PROXY_TARGET=https://backendtest.chaojidank.com`

## Backend environment strategy

There are now two clear backend modes:

1. Default local `.env`
   - points to local MySQL
   - good for isolated local development

2. Remote test DB mode
   - points to `super_eggshell_test`
   - good for three-end smoke and real sample-data verification

Template file:

- [backend/.env.test-remote.example](/E:/fudong/online-code/supereggshell-new/backend/.env.test-remote.example)

Ignored local file:

- `backend/.env.test-remote`

## Recommended startup path

### 1. Start local Laravel against remote test DB

Recommended command:

```powershell
cd E:\fudong\online-code\supereggshell-new\backend
powershell -ExecutionPolicy Bypass -File .\tools\serve-test-remote.ps1
```

Expected result:

- local backend listens on `http://127.0.0.1:8012`
- backend reads from `super_eggshell_test`
- legacy reads use `super_eggshell`
- `DB_PREFIX=` and `LEGACY_DB_PREFIX=` stay empty

Verification command:

```powershell
cd E:\fudong\online-code\supereggshell-new\backend
$env:DB_CONNECTION='mysql'
$env:DB_HOST='rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
$env:DB_PORT='3306'
$env:DB_DATABASE='super_eggshell_test'
$env:DB_USERNAME='super_eggshell'
$env:DB_PASSWORD='fill-from-local-secret'
$env:DB_PREFIX=''
$env:LEGACY_DB_HOST='rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
$env:LEGACY_DB_PORT='3306'
$env:LEGACY_DB_DATABASE='super_eggshell'
$env:LEGACY_DB_USERNAME='super_eggshell'
$env:LEGACY_DB_PASSWORD='fill-from-local-secret'
$env:LEGACY_DB_PREFIX=''
php artisan tinker --execute "dump(config('database.connections.mysql.database')); dump(DB::table('stores')->count()); dump(DB::table('orders')->count()); dump(DB::table('merchant_users')->count());"
```

Expected values on `2026-06-17`:

- database: `super_eggshell_test`
- `stores`: `18`
- `orders`: `9193`
- `merchant_users`: `30`

For day-to-day verification, prefer loading [backend/.env.test-remote](/E:/fudong/online-code/supereggshell-new/backend/.env.test-remote) locally instead of pasting secrets into the terminal.

### 2. Start local proxy gateway

Frontend test-mode routing now works as follows:

- admin H5 calls `https://backendtest.chaojidank.com/api/admin` directly
- merchant H5 keeps `/api/merchant` locally and Vite proxies to `https://backendtest.chaojidank.com`
- user H5 keeps `/api/user` locally and Vite proxies to `https://backendtest.chaojidank.com`

### 3. Start admin H5

```powershell
cd E:\fudong\online-code\supereggshell-new\frontend\admin
npm run dev -- --host 127.0.0.1 --port 5174
```

### 4. Start merchant H5

```powershell
cd E:\fudong\online-code\supereggshell-new\frontend\merchant
npm run dev:h5 -- --host 127.0.0.1 --port 5179
```

If `5179` is already occupied, Vite may shift to another port such as `5182`.
Before using browser evidence, verify the actual port from the terminal log.

### 5. Start user H5

```powershell
cd "E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3"
npm run dev:h5 -- --host 127.0.0.1 --port 5180
```

## WeChat DevTools import path

Do not import raw source directories.

Use prepared runtime roots:

- merchant: `E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\merchant`
- user: `E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\user`

Refresh them with:

```powershell
cd E:\fudong\online-code\supereggshell-new
powershell -ExecutionPolicy Bypass -File .\scripts\prepare-wechat-devtools-projects.ps1 -Mode test
```

## Minimum smoke checklist

### Stage A: base connectivity

- admin H5 opens
- merchant H5 opens
- user H5 opens
- `/api/admin/stores` or direct admin requests return data from `backendtest`
- `/api/merchant/orders?store_id=17` returns data through the local Vite proxy to `backendtest`
- `/api/merchant/stores/17/dashboard` returns data through the local Vite proxy to `backendtest`
- `/api/merchant/stores/17/rooms` returns data through the local Vite proxy to `backendtest`
- `/api/user/stores/17/rooms` returns data through the local Vite proxy to `backendtest`

### Stage B: user path

- home store list loads
- store detail loads
- room list loads
- order list loads

### Stage C: merchant path

- login page renders
- mock login can enter workbench
- order list reads real store `17` data
- order detail reads a real order

### Stage D: admin path

- login route opens
- dashboard opens locally
- store list reads real sample stores

## Known blockers

### Test domain gateway cutover is incomplete

Current truth:

- `https://backendtest.chaojidank.com/api/merchant/*` must resolve to the new backend routes
- `https://backendtest.chaojidank.com/api/admin/*` must resolve to the new backend routes
- user test-domain unauthenticated requests return `403`

So real smoke should continue on local H5 plus local proxy for now.

### Merchant board/workbench backend routes are now smoke-usable

Current pass routes through `8001`:

- `GET /api/merchant/stores/17/dashboard`
- `GET /api/merchant/stores/17/room-categories`
- `GET /api/merchant/stores/17/rooms`
- `GET /api/merchant/stores/17/room-categories`
- `GET /api/merchant/stores/17/rooms`

These routes now return real store `17` room and dashboard data. Next merchant work should move from route availability to H5 page smoke, store context refresh, and order/room action verification.

### Merchant context is still placeholder-backed

Current truth:

- `GET /api/merchant/me/context` through `8001` returns `currentStore.id = 17`
- the visible-store list still contains placeholder `Merchant Store`
- the legacy franchisee payload still contains placeholder `Merchant Store`
- this is enough for mock-assisted smoke, but not enough for a true merchant session cutover

## Useful sample data

### Stores

- `17`
- `18`

### Rooms

- `158`
- `159`
- `160`
- `161`
- `164`
- `165`
- `166`
- `167`
- `168`

### Orders

- `G202606161643564295`
- `G202606161635186869`
- `G202606161354419646`
- `G202606160111205966`

## Suggested next actions

1. Keep backend on `serve-test-remote.ps1`
2. Keep all three frontends on `.env.test`
3. Continue smoke on local H5 plus `8001`
4. Record test-domain cutover as blocked until gateway deployment switches merchant/admin to the new backend
