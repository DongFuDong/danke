# Stage D Admin Functional Gap List

## Severity Rules
- `blocker`: directly prevents Stage D domain acceptance
- `high`: page exists but local backend contract crashes, mismatches, or is only placeholder
- `medium`: feature is present in shell form but not yet a real management workflow

| Issue ID | Severity | Domain | Problem | Repro | Frontend truth | Backend truth | Workaround | Blocks Stage D |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A-D-001 | blocker | store 360 | Store overview aggregate crashes locally | open store detail overview for store `91` | `StoreListView` calls `/stores/{storeId}/overview-360` | local backend returns `500 ErrorException`, trace `01KV33BDWBAZFBXXKVM5YA003B` | none | yes |
| A-D-002 | blocker | devices | Device asset list is not executable | open device list or query `/api/admin/devices?store_id=91` | `DeviceAssetListView` is real page | local backend returns `500 QueryException`, trace `01KV33BMXGRHVJTHZRV6442HDR` | none | yes |
| A-D-003 | blocker | franchisee write | Franchisee enable/disable button cannot complete local write | trigger status toggle on franchisee `84` | list/detail pages expose `changeStatus()` | `PUT /api/admin/franchisees/84/status` returns `404 Franchisee #84 not found.`, trace `01KV33DE25D3P56Y5035J0G8S2` | none | yes |
| A-D-004 | blocker | withdrawal review | No real withdrawal review page in admin frontend | click dashboard withdrawal shortcut | route goes to `finance` -> `PriceConfigView` | no withdrawal review UI wired to backend | none | yes |
| A-D-005 | blocker | payout handling | No payout processing page or SDK in admin frontend | inspect `src/views`, router, finance pages | no payout page exists | backend payout services exist, but no admin route/page linkage proven in frontend | none | yes |
| A-D-006 | blocker | permission management | Role/permission route is placeholder only | open `/permissions` | route resolves to `PlaceholderView` | no proven consumed admin permission-management API | none | yes |
| A-D-007 | blocker | announcement/content | Stage D requires content management but admin frontend has no content center page | inspect `src/views` and router | no announcement/article page exists | only store `notice` field exists; no independent content management route is consumed | none | yes |
| A-D-008 | high | reservations | Reservation admin routes and pages are skeleton-only | open `ReservationListView` or call `/api/admin/reservations` | frontend pages use `ReservationSkeletonPage` | backend list response marks `status=placeholder` | none | yes |
| A-D-009 | high | refund center | Refund center route is not a real workflow yet | query `/api/admin/refunds` | no dedicated admin refund review page under `src/views/finance` | route returns placeholder payload from `RefundQueryService` | none | yes |
| A-D-010 | high | device submodules | Device logs / alerts / health / evidence / ops audit are shell pages, not real data pages | open any `Device*View` except asset list | all five views wrap `DeviceOpsSkeletonPage` | backend has routes, but frontend does not consume them yet | none | no |
| A-D-011 | high | system config | Finance/config scope is narrower than Stage D wording | open `/finance` | only `PriceConfigView` exists | `/config-center/discounts*`, `/settlements*`, `/preview` are not wired in frontend | none | yes |
| A-D-012 | high | finance data | Dashboard and data center expose metrics, but finance workflow pages are incomplete | compare Stage D target vs current `src/views/finance` | metrics exist in dashboard/data-center and franchisee detail | withdrawal/refund workflow pages are not complete | use metrics pages for read-only verification only | yes |
| A-D-013 | medium | order write coverage | Order detail has refund and exception UI, but Stage D local pass did not execute irreversible writes | open `OrderDetailView` for sample order | dialogs and SDK methods exist | backend routes exist | provide disposable sample order for write verification | no |
| A-D-014 | medium | backend data shape | Order detail payload is nested under `data.detail`, not flat `data` | query `/api/admin/orders/{orderNo}` | frontend handles this via `normalizeDetailPayload()` | backend returns wrapped detail object | keep adapter; document contract | no |
| A-D-015 | medium | copy quality | Many admin pages and route meta still contain garbled Chinese text | open login, dashboard, orders, finance, placeholder pages | user-visible strings remain mojibake in several files | backend unaffected | fix frontend copy separately | no |
| A-D-016 | medium | permission sample | Login sample returns only six permissions | login as local admin | current admin user can access dashboard/store/room/device/order/finance only | no wider sample permission set provided locally | provide broader admin account for permission-bound pages | no |

## Grouped Impact
- Direct Stage D blockers:
  - store 360 crash
  - device list crash
  - franchisee status write failure
  - missing withdrawal review
  - missing payout handling
  - missing role permission page
  - missing announcement/content page
- Placeholder-only surfaces:
  - reservation admin pages
  - refund center
  - device submodule pages
- Quality / acceptance debt:
  - garbled Chinese copy
  - narrow sample permission set
  - incomplete finance/config page coverage

## Recommended Fix Order
1. Fix backend crashes for `/stores/{id}/overview-360` and `/api/admin/devices`.
2. Fix franchisee status write id resolution so list/detail rows can round-trip into write routes.
3. Replace `finance` single-page scope with real withdrawal review and payout pages.
4. Implement real admin pages for permissions and announcement/content management.
5. Replace reservation/refund/device skeleton pages with actual data consumers.
6. Clean user-visible mojibake copy after the core workflows are real.
