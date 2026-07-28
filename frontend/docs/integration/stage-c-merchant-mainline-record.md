# Stage C Merchant Mainline Integration Record

## Goal
- Verify the merchant mainline from login to workbench, board, order handling, and key operational side entries.
- Separate real merchant routes from compat/legacy endpoints.
- Record only evidence-backed `pass / fail / blocked` results.

## Inputs
- Frontend: `frontend/merchant`
- Backend: `http://127.0.0.1:8000`
- Merchant login sample: `account=legacy_demo`, `password=123456`
- Execution date: `2026-06-14`

## Summary Matrix
| Scenario | Page entry | Frontend API | Backend route truth | Status | Evidence |
| --- | --- | --- | --- | --- | --- |
| Merchant login | `auth/login` | `POST /api/merchant/auth/login` | registered | pass | `200`, trace `01KV31QT23Z68R8S7QZCQEZ58K` |
| Context restore | bootstrap / login | `GET /api/merchant/me/context` | registered | pass | `200`, current role/store context returned |
| Role menu | `home/index` | `GET /api/merchant/menus/tree` | registered | pass | `200`, placeholder menus returned |
| Permission list | bootstrap / permission guards | `GET /api/merchant/permissions` | registered | pass | `200`, permission code list returned |
| Store switch list | `home/index`, `board/index`, `order/index` | `GET /api/merchant/stores` | registered | partial | `200` with real list, but `/me/context` visible store ids do not match store list ids |
| Current store | bootstrap | `GET /api/merchant/current-store` | registered | pass | `200`, returns current store shell |
| Workbench stats | `home/index` | `GET /api/merchant/stores/{storeId}/dashboard` | not registered | blocked | `404`, trace `01KV31QX6D61AFH2F57MQHKVB9` |
| Board room list | `board/index` | `GET /api/merchant/stores/{storeId}/rooms` | not registered | blocked | `404`, inferred from room API + route list |
| Board room detail | `board/detail` | `GET /api/merchant/rooms/{roomId}` | not registered | blocked | no merchant room route |
| Room state actions | `board/detail` | `POST /api/merchant/rooms/{roomId}/state-transitions` | not registered | blocked | no merchant room state route |
| Order list | `order/index` | `GET /api/merchant/orders` | registered | pass | `200`, empty list but valid payload |
| Order detail | `order/detail` | `GET /api/merchant/orders/{orderNo}` | registered | fail | returns `status=not_found` for sample `ORDER-1` |
| Renew view data | `order/detail` | `GET /api/merchant/orders/{orderNo}/renewals` | registered | pass | `200`, sample renewal list returned |
| Refund status view | `order/detail` | `GET /api/merchant/orders/{orderNo}/refund-records` | registered | pass | `200`, empty but valid refund list |
| Event timeline view | `order/detail` | `GET /api/merchant/orders/{orderNo}/event-records` | registered | pass | `200`, empty but valid event list |
| Renew action | `order/detail`, `board/detail` | `POST /api/merchant/orders/{orderNo}/renewals` | not registered | blocked | frontend action exists, backend merchant route list has only `GET /renewals` |
| Change room action | `order/detail`, `board/detail` | `POST /api/merchant/orders/{orderNo}/room-changes` | not registered | blocked | no merchant route |
| Finish order action | `order/detail`, `board/detail` | `POST /api/merchant/orders/{orderNo}/finish` | not registered | blocked | no merchant route |
| Cancel reservation action | `order/detail` | compat `/api/alliance/cancelPrebook` | compat route not present locally | blocked | `404`, trace `01KV31QXKCCZF80D0JWYS26KX9` |
| Refund apply action | `order/detail` | `POST /api/merchant/orders/{orderNo}/refunds` | registered | pass | `202`, trace `01KV31QTNW830C7ZHBQ9WDXZPQ` |
| Device control | `device/**`, `board/index` shortcuts | legacy compat under `/api/device/*`, `/api/alliance/*`, `/api/store/*` | not present locally | blocked | probes return `404` |
| Wallet / revenue summary | `me/index`, `wallet/index`, workbench summary | `/api/merchant/finance/*` | not registered | blocked | probes return `404` |
| Cleaning tasks | `cleaning/index` | `/api/v1/Cleaning/*`, `/api/alliance/getCleanIngDetails` | not present locally | blocked | probes return `404` |

## Execution Record
| Status | Scenario | Entry | API | Sample params | HTTP | trace_id | Actual result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| pass | Login | `auth/login` | `POST /api/merchant/auth/login` | `account=legacy_demo`, `password=123456` | `200` | `01KV31QT23Z68R8S7QZCQEZ58K` | token and merchant context returned | main login branch works |
| pass | Context restore | bootstrap | `GET /api/merchant/me/context` | bearer token, `X-Store-Id=91` | `200` | trace embedded in response | current account, memberships, permission summary returned | usable for session bootstrap |
| pass | Role menu | `home/index` | `GET /api/merchant/menus/tree` | bearer token | `200` | response body has no trace field | placeholder menu tree returned | enough to test menu rendering branch |
| pass | Permission list | session bootstrap | `GET /api/merchant/permissions` | bearer token | `200` | response body has no trace field | permission code list returned | enough to test semantic permission guards |
| partial | Store switch list | `home/index`, `board/index`, `order/index` | `GET /api/merchant/stores` | `X-Store-Id=3001` | `200` | response body has no trace field | real list returned with store ids like `91` | conflicts with visible store ids `3001/3002` from `/me/context` |
| fail | Scoped store lookup | store switching | `GET /api/merchant/stores/3001` | `storeId=3001` | `404` | `01KV31RG2K2M1WN7WVTD2X31F3` | store not found | current context id is not a real store detail id |
| fail | Alternate scoped store lookup | store switching | `GET /api/merchant/stores/3002` | `storeId=3002` | `404` | `01KV31RG5EGKX6P4N4JQB3C56C` | store not found | same mismatch as above |
| pass | Current store shell | bootstrap | `GET /api/merchant/current-store` | `X-Store-Id=3001` or `91` | `200` | `01KV31RG8E2TCCSPJWCZA8T759` or `01KV31QTEK58RVE68CG8HYZKGM` | route returns current store shell | not enough to prove store detail scope |
| blocked | Workbench summary | `home/index` | `GET /api/merchant/stores/{storeId}/dashboard` | `storeId=91` | `404` | `01KV31QX6D61AFH2F57MQHKVB9` | route missing | workbench cards cannot be validated |
| blocked | Board room list | `board/index` | `GET /api/merchant/stores/{storeId}/rooms` | `storeId=91` | `404` | inferred from route absence | room list route missing | board cannot load real room cards |
| blocked | Board room detail | `board/detail` | `GET /api/merchant/rooms/{roomId}` | sample room id | `404` | inferred from route absence | room detail route missing | room state side not verifiable |
| blocked | Board room state actions | `board/detail` | `POST /api/merchant/rooms/{roomId}/state-transitions` | lock/unlock/maintenance/queue-cleaning | `404` | inferred from route absence | room action route missing | cannot verify room/order sync |
| pass | Order list | `order/index` | `GET /api/merchant/orders` | default filters | `200` | response body has no trace field | empty but valid list payload | page can render empty state |
| fail | Order detail sample | `order/detail` | `GET /api/merchant/orders/ORDER-1` | sample `ORDER-1` | `200` | response body has no trace field | payload says `status=not_found`, `detail=null` | no valid sample order yet |
| pass | Renewal records view | `order/detail` | `GET /api/merchant/orders/ORDER-1/renewals` | sample `ORDER-1` | `200` | response body has no trace field | sample renewal list returned | read-only renewal history works |
| pass | Refund status view | `order/detail` | `GET /api/merchant/orders/ORDER-1/refund-records` | sample `ORDER-1` | `200` | response body has no trace field | empty but valid list returned | refund panel can render empty state |
| pass | Event timeline view | `order/detail` | `GET /api/merchant/orders/ORDER-1/event-records` | sample `ORDER-1` | `200` | response body has no trace field | empty but valid list returned | event panel can render empty state |
| blocked | Renew action | `order/detail`, `board/detail` | frontend posts `/orders/{orderNo}/renewals` | sample order renewal | n/a | n/a | backend merchant route only has `GET /renewals` | write contract missing |
| blocked | Change room action | `order/detail`, `board/detail` | frontend posts `/orders/{orderNo}/room-changes` | target room id | n/a | n/a | backend merchant route missing | cannot validate old/new room state sync |
| blocked | Finish order action | `order/detail`, `board/detail` | frontend posts `/orders/{orderNo}/finish` | sample order | n/a | n/a | backend merchant route missing | cannot validate finish flow |
| blocked | Cancel reservation action | `order/detail` | compat `POST /api/alliance/cancelPrebook` | empty probe sample | `404` | `01KV31QXKCCZF80D0JWYS26KX9` | compat route unavailable locally | cancellation cannot be linked to order refresh |
| pass | Refund apply action | `order/detail` | `POST /api/merchant/orders/ORDER-1/refunds` | empty payload | `202` | `01KV31QTNW830C7ZHBQ9WDXZPQ` | pending refund accepted | refund write route is live |
| blocked | Wallet summary | `me/index`, `wallet/index` | `GET /api/merchant/finance/wallet-summary` | none | `404` | `01KV31QXBZ8TKBMDGZ7PDTF0AA` | route missing | wallet summary cannot be verified |
| blocked | Wallet ledger | `wallet/ledger` | `GET /api/merchant/finance/ledger` | none | `404` | `01KV31QXDEBR9XBW42415BFQQF` | route missing | ledger cannot be verified |
| blocked | Withdraw records | `wallet/withdraw-records` | `GET /api/merchant/finance/withdraw-requests` | none | `404` | `01KV31QXER5BS3GSQZCGVDE2B6` | route missing | wallet page remains shell only |
| blocked | Device list | `device/index` | compat `POST /api/device/getDeivceList` | empty payload | `404` | `01KV31QXH319SPYRG2XF8QTFNE` | local compat route unavailable | device control chain not executable |
| blocked | Device status by room | `device/room-debug`, board shortcut | compat `GET /api/alliance/deviceStatusByCarport` | `carport_id=99` | `404` | `01KV31QXJ7733NSXNFQB0P177S` | local compat route unavailable | cannot prove room-device sync |
| blocked | Cleaning tasks | `cleaning/index` | compat `POST /api/v1/Cleaning/index` | empty payload | `404` | `01KV31QXG20D4H6XKRP43EREK6` | local compat route unavailable | cleaning chain not executable |

## Main Findings
- Merchant login, context restore, permission tree, order list, refund route, and order read-only details are testable on the current backend.
- The core workbench and board path is not executable because merchant dashboard and room routes are missing.
- Merchant store scope is internally inconsistent:
  - `/me/context` returns visible store ids `3001/3002`
  - `/stores` returns real entities like `91`
  - `/stores/3001` and `/stores/3002` return `404`
- Order write actions are only partially available:
  - refund write exists
  - renew/change-room/finish do not exist as merchant write routes
  - cancel reservation still depends on compat `/api/alliance/cancelPrebook`, which is absent locally
- Wallet, device, and cleaning pages are present in the frontend, but their current backing routes are unavailable in the local backend.

## Stage C Conclusion
- Stage C merchant mainline is **not passable end to end** on the current local backend/frontend combination.
- Proven `pass` items: login, context restore, role menu, permissions, current-store shell, order list, read-only order renewal/refund/event views, refund apply.
- Proven `fail` items: store scope id alignment, sample order detail lookup.
- Proven `blocked` items: workbench stats, board list/detail/actions, renew/change-room/finish, cancel reservation, wallet, device, cleaning.
