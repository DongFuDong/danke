# Stage A Integration Results

## Goal
- Confirm base URL switching for user / merchant / admin.
- Confirm token injection and unauthenticated redirect handling.
- Confirm unified `401 / 403 / 404 / 500` handling.
- Confirm list, pagination, and detail APIs are reachable.
- Confirm frontend diagnostics can be matched to backend `trace_id`.

## Current Status
| App | Base URL switching | Token injection | Unauthenticated handling | Unified error handling | List / detail readiness | Request diagnostics | Status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| User | pass | pass | pass | pass | pass | pass | pass |
| Merchant | pass | pass | pass | pass | pass | pass | pass |
| Admin | pass | pass | pass | pass | pass | pass | pass |

## Local Gate Results
| App | Command | Result | Notes |
| --- | --- | --- | --- |
| User | `npm run test:api` | pass | `http.spec`, `sdk.spec`, `bookingApi.spec` pass |
| Merchant | `npm run test:api` | pass | `http.spec`, `sdk.spec` pass |
| Admin | `npm run test` | pass | `http.spec` pass |

## Live Local Connectivity Evidence
### Backend startup
- Backend local startup script: `supereggshell-new/backend/serve.ps1`
- Backend local app URL from `.env`: `http://127.0.0.1:8000`
- Result: local backend process accepts requests on port `8000`

### Health checks on 2026-06-14
| Endpoint | Result | Evidence |
| --- | --- | --- |
| `GET /api/admin/health` | pass | `200`, payload contains `trace_id` |
| `GET /api/merchant/health` | pass | `200`, payload contains `trace_id` |
| `GET /api/user/health` | pass | `200`, payload contains `trace_id` |
| `GET /api/open/health` | partial | `200`, but payload status is `DEGRADED` |

### Auth / error probes on 2026-06-14
| Scope | Endpoint | Result | Notes |
| --- | --- | --- | --- |
| admin | `POST /api/admin/auth/login` | pass | returns token + user |
| admin | `GET /api/admin/me` | fail | `401 unauthorized` without token |
| admin | `GET /api/admin/me/forbidden` | fail | `403 forbidden` with token |
| merchant | `POST /api/merchant/auth/login` | pass | returns full merchant context payload |
| merchant | `GET /api/merchant/me/context` | fail | `401 unauthorized` without token |
| merchant | `GET /api/merchant/me/context` with token + store scope | pass | returns current store context |
| merchant | `GET /api/merchant/me/forbidden` | fail | `403 forbidden` with token |
| merchant | `GET /api/merchant/debug/boom` | fail | `500` with traceable payload |
| user | `POST /api/user/auth/wechat-login` | pass | returns token / session / profile |
| user | `POST /api/user/auth/wechat-login` with bind-mobile code | pass | returns bind-mobile branch |
| user | `GET /api/user/me` | fail | `401 unauthorized` without token |
| user | `GET /api/user/me/forbidden` | fail | `403 forbidden` with token |

### Live list and detail checks on 2026-06-14
| Scope | Endpoint | Result | Notes |
| --- | --- | --- | --- |
| admin | `GET /api/admin/stores` | pass | real list payload returned |
| admin | `GET /api/admin/stores/91` | pass | real detail payload returned |
| admin | `GET /api/admin/orders` | pass | real order list payload returned |
| admin | `GET /api/admin/orders/ORDER-1` | fail | real `404` business error returned |
| admin | `GET /api/admin/dashboard/overview` | pass | dashboard overview returned |
| admin | `GET /api/admin/franchisees` | pass | real list payload returned |
| merchant | `GET /api/merchant/current-store` | pass | current store payload returned in SDK shape |
| merchant | `GET /api/merchant/me/context` | pass | session/context payload returned |
| merchant | `GET /api/merchant/stores` | pass | store list route verified |
| merchant | `GET /api/merchant/stores/91` | pass | store detail route verified |
| merchant | `GET /api/merchant/orders` | pass | order list payload returned |
| merchant | `GET /api/merchant/orders/ORDER-1` | pass | order detail payload returned |
| merchant | `GET /api/merchant/permissions` | pass | permission payload returned |
| merchant | `GET /api/merchant/menus/tree` | pass | menu payload returned |
| user | `GET /api/user/stores` | pass | store list route verified |
| user | `GET /api/user/stores/91` | pass | store detail route verified |
| user | `GET /api/user/orders` | pass | order list payload returned |
| user | `GET /api/user/orders/ORDER-1` | fail | real `404` business error returned |
| open | `GET /api/open/billing/overview` | pass | open-scope billing overview returned |

## What Is Verified
- User app request layer supports runtime base URL, token injection, login redirect routing, and diagnostics.
- Merchant app request layer supports token injection, `X-Store-Id` injection, login expiry handling, and diagnostics.
- Admin app request layer supports token injection, login redirect routing, and unified `401 / 403 / 404 / 500`.
- Local development converges on `http://127.0.0.1:8000`.
- Three apps can now hit backend health, login, identity, and basic list/detail routes.

## What Is Still Blocked
- Real `test / staging / production` gateway addresses are still placeholders.
- Real integration accounts, store samples, and order samples are not available in the repo.
- Backend trace lookup access for server log correlation has not been handed over.
- Open-scope health remains `DEGRADED`.

## Stage A Conclusion
- Three-end基础联调已可用。
- Base URL switching, token injection, unauthenticated handling, and unified error handling are all locally verified.
- Stage A is **pass for local connectivity**, with remaining production environment and sample-data items still blocked.
