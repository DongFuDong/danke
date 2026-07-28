# Three-End Smoke Log

## Date
2026-06-16, updated 2026-06-17

## Remote Test Data Refresh
- Incremental legacy import was rerun against `super_eggshell_test` without `--fresh`.
- Current aligned counts:
  - `orders`: `9193` / legacy `hy_order_game`: `9193`
  - `order_renewals`: `422` / legacy renewal rows: `422`
  - `order_room_changes`: `28` / legacy room-change rows: `28`
  - `payment_orders`: `4483` / legacy `hy_order_pay_record`: `4483`
  - `payment_transactions`: `4483`
  - `refund_orders`: `0` / legacy `hy_refund`: `0`
- Duplicate `order_room_changes` rows from a previous import pass were cleaned, and duplicate groups are now `0`.

## User
- H5 preview: pass
- H5 home page visible content: pass
- Local user API:
  - `/api/user/stores/17` pass
  - `/api/user/stores/17/rooms` pass
- Test-domain user API:
  - unauthenticated calls return `403` as expected

## Merchant
- H5 preview: pass
- H5 login page visible content: pass
- H5 order page visible content: pass
- WeChat DevTools import root: pass
- Merchant mock context: updated to real sample store `17`
- Local merchant API:
  - `/api/merchant/stores/17` pass
  - `/api/merchant/stores/17/dashboard` pass
  - `/api/merchant/stores/17/room-categories` pass
  - `/api/merchant/stores/17/rooms` pass
  - `/api/merchant/orders?store_id=17` pass
  - `/api/merchant/orders/G202606161643564295` pass
  - `/api/merchant/me/context` pass, but still uses a placeholder context contract
- Local merchant board/workbench endpoints now return real store `17` room data through `8001`.
- Local merchant context route now returns current store `17`, but the visible-store list and legacy franchisee payload still carry placeholder `Merchant Store` text.
- Merchant H5 dev runtime needs one more cleanup round:
  - the latest merchant dev process was observed on `5182`
  - a stale process was still listening on `5179`
  - browser-side merchant smoke on `5179` should not be treated as latest-code truth until the stale process is reclaimed

## Admin
- H5 preview: pass
- H5 dashboard visible content: pass
- Local admin API:
  - `/api/admin/stores` pass
  - `/api/admin/stores/17` pass
- Test-domain admin gateway: blocked

## Notes
- Local proxy `8001` is confirmed to be aligned to the remote test database.
- Default Laravel CLI on local `.env` still points to local DB `supereggshell_new`; do not assume every local PHP process is in remote-test mode.
- Backend remote-test mode now has an explicit local template and startup script.
- Merchant order smoke can continue on real sample data.
- Merchant board/workbench API smoke is no longer blocked by missing backend routes.
- Merchant H5 visible store-label residue is still an open cleanup item.
- Local proxy `8001` was rechecked after the data refresh; user, merchant, and admin sample APIs returned `200`.
