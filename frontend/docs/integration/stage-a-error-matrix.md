# Stage A Common Error Matrix

## Scope
- Date: 2026-06-14
- Purpose: align frontend diagnostics with backend traces during Stage A transport and auth debugging.

| Scenario | HTTP / business code | Live evidence | Frontend behavior | What to check first | Key fields to compare |
| --- | --- | --- | --- | --- | --- |
| Not logged in / token expired | `401`, `100001`, `10001`, `10002` | `GET /api/admin/me`, `GET /api/merchant/me/context`, `GET /api/user/me` | Clear session and redirect to login | `Authorization` header, token freshness, gateway auth forwarding | `trace_id`, route, token presence |
| Forbidden | `403`, `140301`, `140302` | `GET /api/*/me/forbidden`, merchant scoped `403` before context route fix | Show no-permission state or stay on current page with unified error | account role, permission model, store scope, backend RBAC result | `trace_id`, account, permission code, `storeId` |
| Not found | `404`, `140404` | `GET /api/admin/orders/ORDER-1`, `GET /api/user/orders/ORDER-1` | Unified resource-not-found error | base URL, gateway route, endpoint path, wrong app scope | `url`, `status`, `trace_id` |
| Server error | `500`, `199999` | `GET /api/merchant/debug/boom` | Unified server error | backend logs, DB/Redis/MQ dependency state, PHP runtime | `trace_id`, request time, endpoint |
| Store scope denied | `403`, `140302` | previously seen on merchant `current-store` / `me/context` when guarded too early | Merchant app stays on current page and shows scoped error | `X-Store-Id`, current store restore order, backend scope middleware | `trace_id`, `storeId`, token |
| Store closed | `42301`, `42302`, `46001` | unit/spec only in this round | User and merchant apps show store unavailable | store status, current store scope, gray config | `storeId`, `trace_id` |
| Room unavailable | `40901`, `40902`, `46002` | unit/spec only in this round | User and merchant apps show room unavailable | room status, lock state, cleaning/maintenance state | `roomId`, `storeId`, `trace_id` |
| Price rule missing | `40421`, `46003` | unit/spec only in this round | Unified price-rule-missing prompt | store pricing config, room-type pricing config | `storeId`, `roomTypeId`, `trace_id` |
| Network / proxy / CORS | frontend network error | not reproduced after local proxy fix | Request fails before business payload | Vite proxy target, backend port, gateway upstream, TLS config | browser network, proxy target, backend health |

## Minimum Log Alignment
- Frontend request diagnostics must include `url / method / status / traceId / errorKind / timestamp`.
- User app should additionally include `userId / sessionId / env / appVersion / apiVersion`.
- Merchant app should additionally include `storeId / currentRole / env`.
- Admin app should additionally include `username / env / apiBaseUrl`.
- Backend logs must be searchable by `trace_id` before Stage B business联调 starts.
