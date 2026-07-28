# Stage C Room / Order Sync Issues

## Severity Rules
- `blocker`: directly prevents verifying room/order sync
- `high`: action exists in frontend but backend contract or scope is inconsistent
- `medium`: read path works but evidence is too weak to prove the end-to-end behavior

| Issue ID | Severity | Domain | Problem | Repro | Frontend truth | Backend truth | Workaround | Blocks sync verification |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| M-C-001 | blocker | scope | Current store ids from context do not match real store detail ids | login, read `/me/context`, then query `/stores/{currentStoreId}` | store context and page switching read `3001/3002` from session | `/stores/3001` and `/stores/3002` return `404`, while `/stores` returns store ids like `91` | none | yes |
| M-C-002 | blocker | workbench | Dashboard route missing | open `home/index` | `storeApi.dashboard()` calls `/stores/{storeId}/dashboard` | local backend returns `404` | none | yes |
| M-C-003 | blocker | board | Board room list route missing | open `board/index` | `roomApi.list()` calls `/stores/{storeId}/rooms` | no merchant room routes exist | none | yes |
| M-C-004 | blocker | board | Room detail and room state transition routes missing | open `board/detail`, trigger lock/unlock/maintenance | `roomApi.detail()` and `roomStateApi.*()` expect `/rooms/*` and `/state-transitions` | no merchant room routes exist | none | yes |
| M-C-005 | blocker | order action | Renew write contract missing | click renew on order detail or board detail | frontend posts `/orders/{orderNo}/renewals` | merchant backend exposes only `GET /orders/{orderNo}/renewals` | none | yes |
| M-C-006 | blocker | order action | Change-room write contract missing | click change room | frontend posts `/orders/{orderNo}/room-changes` | no merchant route | none | yes |
| M-C-007 | blocker | order action | Finish-order write contract missing | click finish order | frontend posts `/orders/{orderNo}/finish` | no merchant route | none | yes |
| M-C-008 | blocker | cancellation | Cancel reservation still depends on compat route unavailable locally | click cancel reservation | frontend uses `merchantReservationApi.cancelReservation()` -> `/api/alliance/cancelPrebook` | local backend returns `404` | none | yes |
| M-C-009 | high | sample data | No valid sample order for detail-driven sync checks | query `ORDER-1` | order detail page and sync hook exist | backend returns `detail=null`, `status=not_found` | provide real order sample | yes |
| M-C-010 | high | device | Device compat routes unavailable locally | open device pages or board device shortcuts | frontend device state uses `/api/device/*`, `/api/alliance/*`, `/api/store/*` | local backend returns `404` | none | no |
| M-C-011 | high | cleaning | Cleaning compat routes unavailable locally | open cleaning page | frontend cleaning state uses `/api/v1/Cleaning/*` and `/api/alliance/getCleanIngDetails` | local backend returns `404` | none | no |
| M-C-012 | high | wallet | Wallet summary routes unavailable locally | open `me/index` or `wallet/index` | frontend wallet state uses `/api/merchant/finance/*` | local backend returns `404` | none | no |
| M-C-013 | medium | permissions | Menu and permission data are placeholder payloads | login and open home | frontend guards can render | backend returns placeholder menus/permissions | acceptable for shell validation only | no |

## Sync-Specific Verdict
- The required Stage C checks cannot be proven yet:
  - room refresh consistent with order: blocked by missing board routes
  - renew sync to user slots: blocked by missing merchant write route
  - change-room old/new room state correctness: blocked by missing merchant room routes and missing change-room route
  - multi-role data scope correctness: blocked by store scope id mismatch

## Fix Order
1. Align merchant store scope ids between `/me/context` and `/stores`.
2. Expose merchant dashboard and room routes needed by workbench and board.
3. Expose merchant write routes for renew, change-room, finish.
4. Restore local availability of compat cancellation/device/cleaning routes or migrate them to merchant routes.
5. Provide at least one valid in-use order sample and one valid room sample for sync verification.
