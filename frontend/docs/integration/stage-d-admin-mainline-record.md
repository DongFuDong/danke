# Stage D Admin Mainline Integration Record

## Goal
- Verify the platform admin mainline on the current local stack: `frontend/admin` + `http://127.0.0.1:8000`.
- Cover the Stage D domains with evidence-backed `pass / fail / blocked` only.
- Distinguish three realities clearly:
  - frontend has a real page and real API wiring
  - backend route exists but frontend page is still skeleton / placeholder
  - route or write action is not actually usable on the local backend

## Inputs
- Frontend: `supereggshell-new/frontend/admin`
- Backend: `supereggshell-new/backend`
- Local backend URL: `http://127.0.0.1:8000`
- Admin login sample: `username=admin`, `password=admin123456`
- Execution date: `2026-06-14`

## Static Gate Results
| Scope | Command | Result | Notes |
| --- | --- | --- | --- |
| admin | `npm run test` | pass | `src/api/http.spec.ts` passed |
| admin | `npm run build:test` | pass | test build succeeded; chunk-size warning remains non-blocking |

## Summary Matrix
| Domain | Page entry | Frontend truth | Backend truth | Status | Evidence |
| --- | --- | --- | --- | --- | --- |
| Platform login | `LoginView` -> `/login` | real page, real `auth.ts`, route guard exists | `POST /api/admin/auth/login`, `GET /api/admin/me`, `GET /api/admin/me/forbidden` registered | pass | login `200`, trace `01KV337MSGWJXKWC13RFD4CM51`; forbidden probe `403`, trace `01KV33BN2EWWJFEYZBTJCPS2AX` |
| Franchisee list | `FranchiseeListView` | real list page + detail/edit/status actions wired | `/franchisees*` routes registered | partial | list/detail read `200`; status write from page contract fails locally with `Franchisee #84 not found`, trace `01KV33DE25D3P56Y5035J0G8S2` |
| Store list | `StoreListView` | real list/detail/edit page wired | `/stores*` routes registered | partial | list/detail/business-hours read `200`; `overview-360` returns `500`, trace `01KV33BDWBAZFBXXKVM5YA003B` |
| Room / seat list | `RoomListView` | real list page wired | `/rooms`, `/rooms/{roomId}` registered | pass | list `200`, trace `01KV33BE0M8SQJ1KE234TY0HRX`; detail route reachable |
| Order monitoring | `OrderListView`, `OrderDetailView` | real list/detail/refund/exception UI wired | `/orders*` routes registered | pass | list `200`, trace `01KV33BAY695BJEMXGZJ7902PH`; detail `200` with `detail` envelope, trace `01KV33CW22EMM6C7S0AVJ3G170` |
| Withdrawal review | dashboard jump to `finance` | no dedicated withdrawal page; finance page is price config only | `/refunds*` and settlement-related backend abilities exist, but no admin withdrawal UI in frontend | blocked | frontend `finance` only loads `/config-center/prices/current`; refund center API returns placeholder |
| Payout handling | none | no dedicated payout page or SDK | backend payout services exist, no admin route/page linkage proven | blocked | no frontend entry under `src/views` |
| System config | `PriceConfigView` via `/finance` | real page exists, but only for current price config snapshot | `/config-center/prices/current` works; broader config-center routes not wired in frontend | partial | current price config read succeeds; discounts / settlements / preview have no page |
| Role permissions | `/permissions` | placeholder page via `PlaceholderView` | no proven admin role/permission management route consumed by frontend | blocked | route resolves to placeholder component |
| Announcement content | none, only store notice field inside store detail | no independent content/announcement module page | store notice field exists in store DTO/backend, but no admin content center | blocked | only `notice` field on store detail; no `src/views` content module |
| Finance data | `OperationsDashboardView`, `DataCenterView`, franchisee finance tab | real metrics views exist | dashboard + analysis routes work; refund center route is placeholder | partial | overview/analysis `200`; finance workflow pages missing |
| Device management | `DeviceAssetListView` plus device subroutes | asset list page exists; five subroutes are skeleton pages | `/devices` exists but local list request returns `500`; subroutes are not real data pages yet | fail | device list `500`, trace `01KV33BMXGRHVJTHZRV6442HDR` |

## Execution Record
| Status | Scenario | Entry | API | HTTP | trace_id | Actual result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pass | Login | `/login` | `POST /api/admin/auth/login` | `200` | `01KV337MSGWJXKWC13RFD4CM51` | token `admin-token-admin`, user and permission list returned | local API auth path is live |
| pass | Identity restore | guarded routes | `GET /api/admin/me` | `200` | `01KV330DQ7AAA6HP26EDA98ZRQ` | admin user payload returned | route guard has a real identity endpoint |
| pass | Forbidden handling | guard probe | `GET /api/admin/me/forbidden` | `403` | `01KV33BN2EWWJFEYZBTJCPS2AX` | standardized forbidden payload returned | enough to verify unified 403 branch |
| pass | Dashboard overview | `OperationsDashboardView` | `GET /api/admin/dashboard/overview` | `200` | `01KV33BCF9X1SX7WE6C73E10KE` | summary cards returned with room/device aggregates | real dashboard read path |
| pass | Dashboard alerts | `OperationsDashboardView` | `GET /api/admin/dashboard/alerts` | `200` | from local probe bundle | 37 alert items returned | frontend has a real alert workbench jump layer |
| pass | Franchisee list | `FranchiseeListView` | `GET /api/admin/franchisees?page=1&page_size=3` | `200` | `01KV337MWAN4NX6EDAA5JP0Y8B` | 3 real rows returned, total `17` | list page has usable sample data |
| pass | Franchisee detail | `FranchiseeDetailView` | `GET /api/admin/franchisees/84` | `200` | `01KV33BDGDMERPZZK179NMQ164` | stores, finance summary, revenue sharing and logs returned | detail page has real data source |
| fail | Franchisee status write | list/detail action | `PUT /api/admin/franchisees/84/status` | `404` | `01KV33DE25D3P56Y5035J0G8S2` | backend responds `Franchisee #84 not found.` | page action exists, local write contract is not executable with list/detail id |
| pass | Store list | `StoreListView` | `GET /api/admin/stores?page=1&page_size=3` | `200` | from local probe bundle | real rows returned | list page can render real store data |
| pass | Store detail | `StoreListView?mode=detail` | `GET /api/admin/stores/91` | `200` | `01KV33BDQM717MCPZQZ3323W3S` | base info, notice, hours, status logs returned | detail surface is real |
| pass | Store business hours | store detail tab | `GET /api/admin/stores/91/business-hours` | `200` | from local probe bundle | hour rows returned | hours tab has real API |
| fail | Store 360 | store detail overview | `GET /api/admin/stores/91/overview-360` | `500` | `01KV33BDWBAZFBXXKVM5YA003B` | backend `ErrorException` | page exists but local backend crashes on the overview aggregate |
| pass | Room list | `RoomListView` | `GET /api/admin/rooms?page=1&page_size=2` | `200` | `01KV33BE0M8SQJ1KE234TY0HRX` | room rows returned with current state | room list is live |
| pass | Room detail | room detail route consumer | `GET /api/admin/rooms/{roomId}` | `200` | from local probe bundle | room detail route reachable | enough for detail read verification |
| pass | Order list | `OrderListView` | `GET /api/admin/orders?page=1&page_size=1` | `200` | `01KV33BAY695BJEMXGZJ7902PH` | real order row returned | order monitoring list is live |
| pass | Order detail | `OrderDetailView` | `GET /api/admin/orders/C202606010853056313` | `200` | `01KV33CW22EMM6C7S0AVJ3G170` | payload returned under `data.detail`; contains timeline, payment and billing snapshot | frontend normalizer matches backend envelope |
| pass | Order side panels | `OrderDetailView` | `GET /api/admin/orders/{orderNo}/renewals`, `/refund-records`, `/event-records`, `/device-actions` | `200` | from local probe bundle | read-only subresources reachable | detail tabs have usable read contracts |
| blocked | Refund write | `OrderDetailView` refund dialog | `POST /api/admin/orders/{orderNo}/refunds` | not executed | n/a | skipped | action is irreversible on shared sample data; not run in Stage D local pass |
| blocked | Exception mark write | `OrderDetailView` exception dialog | `POST /api/admin/orders/{orderNo}/exception-marks` | not executed | n/a | skipped | write exists, but not run to avoid mutating shared sample state |
| pass | Data center overview | `DataCenterView` | `GET /api/admin/analysis/overview` | `200` | `01KV33BF15ZH8S3XVZMTVWQEZ9` | overview payload returned | analytics page has real backend data |
| pass | Data center alerts | `DataCenterView` | `GET /api/admin/analysis/alerts?page=1&page_size=3` | `200` | from local probe bundle | alert list returned | alert tab is live |
| pass | Store health | `DataCenterView` | `GET /api/admin/analysis/health/stores?page=1&page_size=3` | `200` | from local probe bundle | score list returned | health tab is live |
| pass | Price config snapshot | `PriceConfigView` | `GET /api/admin/config-center/prices/current?store_id=91` | `200` | local probe bundle | config snapshot returned, `match_count=0` | this is the only proven finance/config page in frontend |
| blocked | Discount / settlement config | none | `/api/admin/config-center/discounts*`, `/settlements*`, `/preview` | not executed from frontend | n/a | frontend has no page wiring | backend routes exist but are not Stage D frontend-passable |
| fail | Device asset list | `DeviceAssetListView` | `GET /api/admin/devices?store_id=91` | `500` | `01KV33BMXGRHVJTHZRV6442HDR` | backend `QueryException` | core device list is not usable locally |
| blocked | Device logs / alerts / health / link / evidence / ops audit | `Device*View` subroutes | `/api/admin/devices/logs`, `/alerts/workbench`, `/health-dashboard`, `/link-detail`, `/evidence`, `/operation-logs` | not exercised as real pages | n/a | frontend subroutes are skeleton wrappers only | these are route shells, not actual Stage D pages |
| blocked | Withdrawal review | dashboard jump -> `finance` | expected withdrawal review APIs | not wired | n/a | no admin withdrawal review page exists | dashboard copy suggests withdrawals, but route lands on price config |
| blocked | Payout handling | none | expected payout APIs | not wired | n/a | no admin payout page exists | backend services alone are insufficient proof |
| blocked | Role permission management | `/permissions` | page should manage roles/permissions | placeholder | n/a | route lands on `PlaceholderView` | not a real management surface |
| blocked | Announcement content | none | page should manage announcements/content | not wired | n/a | only store notice field exists | no independent content center |
| blocked | Reservation admin workflow | `Reservation*View` | `/api/admin/reservations*` | placeholder payloads | n/a | frontend pages are skeleton; backend list payload says `status=placeholder` | keep out of Stage D pass set |
| blocked | Refund center workflow | dashboard / finance expectation | `GET /api/admin/refunds` | `200` placeholder | `01KV33BN0AYMMTQ5P2TE5VKS6V` | placeholder payload only | route exists but not a usable review workflow |

## Main Findings
- The admin frontend has a real, usable base for:
  - login and route guarding
  - dashboard overview
  - franchisee read flows
  - store read flows except `overview-360`
  - room list read flow
  - order list/detail read flows
  - data-center overview / alerts / health reads
  - current price config snapshot read
- The local backend still blocks several Stage D outcomes:
  - `stores/{id}/overview-360` crashes with `500`
  - `devices` crashes with `500`
  - franchisee status write does not accept the id coming from list/detail payloads
- Several Stage D domains are not actually present as admin product features yet:
  - withdrawal review
  - payout handling
  - role permission management
  - announcement/content center
- Reservation and refund-center surfaces are not passable yet because the current backend responses are explicitly placeholder skeletons.

## Stage D Conclusion
- Stage D admin mainline is **not passable end to end** on the current local stack.
- Proven `pass` items: login, forbidden handling, dashboard overview/alerts, franchisee read flows, store read flows except `360`, room list/detail read, order list/detail read, data center overview/alerts/health, price config snapshot.
- Proven `fail` items: franchisee status write, store `overview-360`, device list.
- Proven `blocked` items: withdrawal review, payout handling, permission management, announcement/content center, reservation workflow, refund-center workflow, device submodules that are still skeleton pages.
