# Stage B User Mainline Integration Record

## Goal
- Verify the user mainline from home entry to reservation and order handling against the current backend.
- Record real `pass / fail / blocked` status only.
- Capture route mismatches, data blockers, and backend exceptions before page-level debugging starts.

## Inputs
- Frontend: `frontend/user/UniApp Vue3`
- Backend: `http://127.0.0.1:8000/api/user`
- Login sample: `POST /api/user/auth/wechat-login` with `code=demo-code`
- Execution date: `2026-06-14`

## Summary Matrix
| Scenario | Page entry | Frontend API | Backend route truth | Status | Evidence |
| --- | --- | --- | --- | --- | --- |
| Home store list | `home/index` | `GET /stores` | registered | pass | `200`, trace `01KV2ZY5Q1...` style payload |
| Store detail | `store/detail` | `GET /stores/{storeId}` | registered | pass | `200`, trace `01KV2ZY5S...` style payload |
| Room list | `store/detail -> booking/index` | `GET /stores/{storeId}/rooms` | not registered | blocked | `404`, trace `01KV2ZY5ZM9YVDM3ZVH5GQMZ30` |
| Reservation slots | `booking/index` | `GET /rooms/{roomId}/reservation-slots` | registered | fail | `500` DB exception, trace `01KV2ZY5TB8XRJQFCGM2ZKX0J9` |
| Price preview | `booking/confirm` | `GET /rooms/{roomId}/price-preview` | not registered | blocked | `404`, trace `01KV2ZY5Y898ASK6SENYY7J6MN` |
| Package plan summary | `store/detail` | `GET /stores/{storeId}/package-price-plans` | not registered | blocked | `404`, trace `01KV2ZY60K97MX3CYCM0QGKF6C` |
| Reservation create | `booking/confirm` | `POST /reservations` | registered | fail | `500` DB exception, trace `01KV2ZZ13VG1KHF1D1VZ5KRMS9` |
| Payment launch for reservation | `booking/confirm` | `POST /payments` | frontend route mismatch | blocked | frontend still posts `/payments`; backend user route is `/orders/{orderNo}/pay` |
| Payment result page | `booking/result` | `GET /reservations/{reservationNo}` | registered | blocked | page exists, but upstream create/payment chain not completed |
| Order list | `order/index` | `GET /orders` | registered | pass | `200`, trace `01KV2ZY655FP2T2FYFZ79SY45T` |
| Order detail | `order/detail` | `GET /orders/{orderNo}` | registered | fail | sample `ORDER-1` not found, `404`, trace `01KV2ZZ0SXFRK6R4M71G4MQNG4` |
| Cancel order | `order/detail` | page calls refund instead of cancel | backend cancel registered | fail | frontend mismatch with `/orders/{orderNo}/cancel` |
| Renew entry | `order/detail` | `POST /orders/{orderNo}/renewals` | backend only exposes `GET /orders/{orderNo}/renewals` | blocked | contract mismatch |
| Coupon/member-card display | `me/index`, `me/coupons`, `me/member-cards` | `/benefits` | not registered | blocked | `404`, trace `01KV2ZY61KJT7T3FNNC0QZQPA6` |
| Balance display | `me/index`, `me/wallet-flows` | `/wallets` | not registered | blocked | `404`, trace `01KV2ZY62K9PE8ZWW025NK5W0N` |
| Profile display | `me/index`, `me/profile` | `/profile` | not registered | blocked | `404`, trace `01KV2ZY63EW3YWBF5QVNE250AE` |
| Points display | `me/index`, `me/points-flows` | `/points` | not registered | blocked | `404`, trace `01KV2ZY64AQP8670SFGFQ7WSZW` |
| Message unread summary | `me/index` | `/noRead` | not registered | blocked | `404`, trace `01KV300EZZGTSGF6RM94SR85XD` |

## Execution Record
| Status | Scenario | Entry | API | Sample params | HTTP | trace_id | Actual result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| pass | User login | auth bootstrap | `POST /api/user/auth/wechat-login` | `code=demo-code` | `200` | `01KV2ZZ0Q7AP7N8YWSXC8BX2SJ` | token and session returned | usable for authenticated probes |
| pass | Current user | me | `GET /api/user/me` | bearer token | `200` | `01KV2ZZ0RT3E3AE1FG21F57NHQ` | profile returned | auth branch works |
| pass | Home store list | `home/index` | `GET /api/user/stores` | default filters | `200` | `01KV2ZY5Q1...` | placeholder store list returned | enough for home page load |
| pass | Store detail | `store/detail` | `GET /api/user/stores/91` | `storeId=91` | `200` | `01KV2ZY5S...` | placeholder store detail returned | enough for detail shell |
| blocked | Room list | `store/detail`, `booking/index` | `GET /api/user/stores/91/rooms` | `storeId=91` | `404` | `01KV2ZY5ZM9YVDM3ZVH5GQMZ30` | route missing | page cannot load bookable rooms |
| fail | Reservation slots | `booking/index` | `GET /api/user/rooms/99/reservation-slots` | `roomId=99`, `date=2026-06-14` | `500` | `01KV2ZY5TB8XRJQFCGM2ZKX0J9` | DB exception | slot occupancy cannot be trusted |
| blocked | Price preview | `booking/confirm` | `GET /api/user/rooms/99/price-preview` | `start_at`, `duration_minutes` | `404` | `01KV2ZY5Y898ASK6SENYY7J6MN` | route missing | amount check cannot start |
| fail | Reservation create | `booking/confirm` | `POST /api/user/reservations` | `store_id=91, room_id=99, start/end_at` | `500` | `01KV2ZZ13VG1KHF1D1VZ5KRMS9` | DB exception | main booking chain blocked at create |
| blocked | Payment launch | `booking/confirm` | frontend `POST /payments` | reservation payment intent | n/a | n/a | frontend/backend contract not aligned | backend user route is `POST /orders/{orderNo}/pay` |
| blocked | Payment result | `booking/result` | `GET /api/user/reservations/{reservationNo}` | follow-up by reservationNo | n/a | n/a | no completed upstream payment sample | cannot prove order persistence |
| pass | Order list | `order/index` | `GET /api/user/orders` | default list | `200` | `01KV2ZY655FP2T2FYFZ79SY45T` | empty but valid list returned | page can render empty state |
| fail | Order detail | `order/detail` | `GET /api/user/orders/ORDER-1` | sample `ORDER-1` | `404` | `01KV2ZZ0SXFRK6R4M71G4MQNG4` | order not found | no valid sample order yet |
| fail | Order cancel | `order/detail` | page action currently not using `/cancel` | click cancel | n/a | n/a | frontend code wired to refund path | semantic mismatch, not executable as-is |
| fail | Order pay sample | `order/detail` | `POST /api/user/orders/ORDER-1/pay` | `amount=10.00`, `channel=wechat` | `404` | `01KV300F3SQV7KXH38XP02P9DS` | order not found | route exists, sample data missing |
| blocked | Renew entry | `order/detail` | frontend `POST /orders/{orderNo}/renewals` | order renewal | n/a | n/a | backend only has `GET /orders/{orderNo}/renewals` | contract mismatch |
| blocked | Coupon display | `me/index`, `me/coupons` | `GET /api/user/benefits` | default | `404` | `01KV2ZY61KJT7T3FNNC0QZQPA6` | route missing | assets summary incomplete |
| blocked | Wallet balance | `me/index`, `me/wallet-flows` | `GET /api/user/wallets` | default | `404` | `01KV2ZY62K9PE8ZWW025NK5W0N` | route missing | balance display blocked |
| blocked | Profile detail | `me/profile` | `GET /api/user/profile` | default | `404` | `01KV2ZY63EW3YWBF5QVNE250AE` | route missing | profile refresh blocked |
| blocked | Points detail | `me/points-flows` | `GET /api/user/points` | default | `404` | `01KV2ZY64AQP8670SFGFQ7WSZW` | route missing | points summary blocked |
| blocked | Message unread | `me/index` | `GET /api/user/noRead` | bearer token | `404` | `01KV300EZZGTSGF6RM94SR85XD` | route missing | unread badge blocked |

## Main Findings
- The current backend can support the shell of home, store detail, authenticated me, and order list.
- The booking chain is not executable end to end because room list, price preview, and payment contract are not aligned, and reservation create/slot query currently raise DB exceptions.
- The member asset summary is not executable against the current backend because `profile / wallets / benefits / points / noRead / message` routes are missing on user scope.
- The order page has a direct frontend semantic issue: cancel entry is wired to refund, not cancel.

## Stage B Conclusion
- Stage B user mainline is **not passable yet**.
- Current proven status:
  - `pass`: login, current user, home store list, store detail, order list
  - `fail`: reservation slots, reservation create, order detail sample, order cancel semantics
  - `blocked`: room list, price preview, payment launch/result, renew entry, coupon/member-card/balance/profile/points/message display
- Before page-level regression, the backend route surface and booking DB exception need to be fixed first.
