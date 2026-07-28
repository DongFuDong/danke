# Stage A Three-End Smoke Check

## Goal
Verify the minimum three-end connectivity path across user, merchant, and admin frontends against the local backend and remote test database.

## Environment
- Test API domain: https://backendtest.chaojidank.com
- Test admin domain: https://admintest.chaojidank.com/login
- Local backend: http://127.0.0.1:8012
- Test DB: super_eggshell_test on rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com

Important runtime note:

- Admin `.env.test` points directly to `https://backendtest.chaojidank.com/api/admin`.
- Merchant and user `.env.test` keep local `/api/*` paths and proxy to `https://backendtest.chaojidank.com` in H5 mode.
- A generic local Laravel process on `8012` must not be assumed to be in remote-test mode unless it was started through `tools/serve-test-remote.ps1` or equivalent explicit env injection.

## Current truth
### User
- Test API `/api/user/stores` returns `403` with message `您未登录，请登录后操作！`.
- Local backend `/api/user/stores` returns real store data.
- Local H5 preview now renders actual store cards instead of an empty state.

### Merchant
- Test API `/api/merchant/me/context` still returns `500` with `controller not exists: app\\api\\controller\\Merchant`.
- Local H5 preview now reaches the merchant login page and can enter the workbench through the mock fallback.
- Real login endpoint on the local backend still returns a store-related business error for the sample account, so mock login remains the practical H5 smoke path.
- Local proxy `GET /api/merchant/me/context` now returns `currentStore.id = 17`, but the route is still a placeholder closure and not a real persisted merchant context source.

### Admin
- Test domain `/api/admin/me` still returns `500` with `controller not exists: app\\api\\controller\\Admin`.
- Local admin frontend is already usable.
- Local backend `/api/admin/me` returns `401 unauthorized` without a token, which is expected.

## What passed
- Local backend can read the remote test database.
- User H5 can load real store list data.
- Merchant H5 can open the login page and enter the workbench through the local mock fallback.
- Admin frontend UI is usable on localhost.
- User local API path is usable for real sample data:
  - `GET /api/user/stores/17`
  - `GET /api/user/stores/17/rooms`
- Admin local API path is usable for real sample data:
  - `GET /api/admin/stores`
  - `GET /api/admin/stores/17`
- Merchant local API path is partially usable:
  - `GET /api/merchant/stores/17`
  - `GET /api/merchant/stores/17/dashboard`
  - `GET /api/merchant/stores/17/room-categories`
  - `GET /api/merchant/stores/17/rooms`
  - `GET /api/merchant/orders?store_id=17`
  - `GET /api/merchant/orders/G202606161643564295`
  - `GET /api/merchant/me/context` with bearer token

## Main blockers
- Test domain merchant and admin gateways are not switched to the new backend.
- Merchant real login still needs a valid sample account/store context to become a true end-to-end smoke path.
- User test-domain API currently rejects unauthenticated calls, so H5 smoke should stay on local proxy for now.
- Merchant `/api/merchant/me/context` is currently a placeholder route, not a real persisted merchant context source.
- Merchant H5 process truth is not fully clean yet:
  - the latest merchant dev server was observed on `5182`
  - a stale merchant process was still listening on `5179`
  - browser-visible merchant smoke on `5179` may reflect stale code or stale state

## Useful samples
- Stores: 17, 18
- Rooms: 158, 159, 160, 161, 164, 165, 166, 167, 168
- Orders: G202606161643564295, G202606161635186869, G202606161354419646, G202606160111205966

## Conclusion
Stage A is partially complete:
- API and data path are good on the local backend.
- API and data path are good through local proxy `8001`, which is the real frontend test entry.
- User and merchant H5 preview shells are now visible and usable.
- Both WeChat mini-program import roots were rebuilt successfully and can now be opened from `.supereggshell-runtime/wechat-devtools/*`.
- Test-domain merchant/admin cutover is still blocked by gateway deployment.
- Merchant order-side and board/workbench API smoke can continue on real test data through `8001`.
