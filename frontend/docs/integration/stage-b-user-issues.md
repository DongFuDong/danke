# Stage B User Issues

## Severity Rules
- `blocker`: blocks home-to-order mainline execution
- `high`: page exists but cannot complete the intended action or data display
- `medium`: non-critical but still inconsistent with the current page contract

| Issue ID | Severity | Domain | Problem | Repro | Frontend truth | Backend truth | Owner guess | Workaround | Blocks mainline |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| U-B-001 | blocker | booking | Room list route missing | open store detail or booking page | `bookingApi.getBookableRooms()` calls `/stores/{storeId}/rooms` | user route list has no `/stores/{storeId}/rooms`; probe returns `404` trace `01KV2ZY5ZM9YVDM3ZVH5GQMZ30` | backend contract | none | yes |
| U-B-002 | blocker | booking | Reservation slots endpoint throws DB exception | load booking slots for room `99` on `2026-06-14` | `booking/index.vue` depends on `getRoomAvailableSlots()` | `GET /rooms/{roomId}/reservation-slots` exists but returns `500` DB error, trace `01KV2ZY5TB8XRJQFCGM2ZKX0J9` | backend data/query | none | yes |
| U-B-003 | blocker | pricing | Price preview route missing | open confirm page price trial | `bookingApi.previewBookingPrice()` calls `/rooms/{roomId}/price-preview` | no user route; probe returns `404` trace `01KV2ZY5Y898ASK6SENYY7J6MN` | backend contract | none | yes |
| U-B-004 | blocker | booking | Reservation create hits DB exception | submit reservation payload | `booking/confirm.vue` calls `POST /reservations` | route exists but returns `500` DB error, trace `01KV2ZZ13VG1KHF1D1VZ5KRMS9` | backend data/query | none | yes |
| U-B-005 | blocker | payment | Reservation payment contract mismatch | submit booking payment | `bookingApi.createBookingPayment()` posts `/payments` | user backend has `POST /orders/{orderNo}/pay`, not `/payments` | frontend + backend contract | none | yes |
| U-B-006 | high | order | Cancel button uses refund path | click cancel on order detail | `order/detail.vue` calls `orderApi.refund()` | backend user cancel route is `POST /orders/{orderNo}/cancel` | frontend | none | yes |
| U-B-007 | high | order | Renew action contract mismatch | trigger renew from order detail | `orderApi.renew()` posts `/orders/{orderNo}/renewals` | backend only exposes `GET /orders/{orderNo}/renewals` | frontend + backend contract | none | yes |
| U-B-008 | high | member | Member asset APIs missing on user scope | open my/profile/coupon/wallet/points pages | stores call `/profile`, `/wallets`, `/benefits`, `/points` | all probes return `404` | backend contract | none | no |
| U-B-009 | high | message | Message unread and list APIs missing | open my page unread summary | `messageApi` calls `/noRead`, `/message`, `/read`, `/clearMessage` | all probes return `404` | backend contract | none | no |
| U-B-010 | medium | content | Store detail price summary is only shell-level | open store detail | page falls back when package plans fail | `/stores/{storeId}/package-price-plans` missing | backend contract | keep shell only | no |
| U-B-011 | medium | data | No valid sample order for order detail/mainline payment verification | query `ORDER-1`, cancel/pay sample | order detail page exists | `ORDER-1` returns `404`, cancel/pay sample both fail on not-found | environment/sample data | provide valid order sample | yes |
| U-B-012 | medium | ui | Mainline pages still contain garbled Chinese copy | open home/store/booking/order/me pages | visible strings in page files are garbled | backend unaffected | frontend | none | no |

## Recommended Fix Order
1. Align booking domain routes: room list, price preview, reservation create, reservation slots.
2. Align payment route and callback path for user booking/order payment.
3. Fix order detail action semantics: cancel vs refund, renew API shape.
4. Expose or proxy member/message route surface for user scope.
5. Refresh real sample data for order detail and payment verification.
6. Clean garbled copy after contract blockers are removed, so QA records are readable.

## Current Verdict
- User Stage B mainline cannot pass end to end on the current backend/frontend combination.
- The first hard blocker is booking route/data readiness, not page rendering.
