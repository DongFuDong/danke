# Stage A Live Checklist

## Required Inputs
- User app sample: one unauthenticated state, one authenticated state, one sample with order/reservation data
- Merchant app sample: one account that can log in and bind at least one visible store
- Admin app sample: one account that can log in with `api` mode
- Sample data: stores, rooms, orders, paged lists, one nonexistent order for `404`
- Environment addresses: development / test / staging / production
- Backend log lookup by `trace_id`

## Execution Order
1. Verify three-end env files and base URL switching.
2. Verify login restore and unauthenticated blocking.
3. Verify unified `401 / 403 / 404 / 500`.
4. Verify list / pagination / detail endpoints.
5. Verify frontend diagnostics can expose `trace_id`.
6. Verify backend logs can be searched by the same `trace_id`.

## Mandatory Record Fields
| Field | Requirement |
| --- | --- |
| App | `user / merchant / admin` |
| Entry | real page or route entry |
| API | real request path |
| Type | login / list / pagination / detail / action |
| Params | sample store/order/page filters |
| Expected | success or expected error branch |
| Actual | `pass / fail / blocked` |
| HTTP | status code or business code |
| trace_id | required for executed requests |
| Notes | gateway / env / sample-data issues |

## Stage A Minimum Pass Line
- Three apps can switch local base URL to the backend on `127.0.0.1:8000`
- Three apps have working auth or identity bootstrap route contracts
- Three apps have real `401` evidence
- Three apps have real `403` evidence
- At least one real `404` and one real `500` are captured
- List and detail interfaces are proven for user / merchant / admin
- Frontend diagnostics expose request `traceId`

## Remaining External Dependencies
- Real gateway addresses for `test / staging / production`
- Real integration accounts and sample orders
- Access to backend logs by `trace_id`
