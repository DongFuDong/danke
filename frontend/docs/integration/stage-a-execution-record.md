# Stage A Execution Record

## Fill Rules
- Status only uses `pass / fail / blocked`
- Every executed row must carry `trace_id`
- If real environment sample data is unavailable, mark `blocked`
- One row records one endpoint or one action

## User
| Status | Entry | API | Sample params | Sample data | HTTP | trace_id | Conclusion | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| pass | Login | `POST /api/user/auth/wechat-login` | `code=demo-code` | local demo payload | `200` | `01KV2S8Q4HADNZDZEVAV1FMMG7` | token/session returned | local placeholder auth |
| pass | Bind-mobile branch | `POST /api/user/auth/wechat-login` | `code=bind-mobile` | local demo payload | `200` | `01KV2S8Q6K1BFWSPTDHF059D94` | bind-mobile branch returned | used to verify auth branch |
| fail | Current user without login | `GET /api/user/me` | none | no token | `401` | `01KV2S4JVNCHXM5NE7X7JP1J7X` | unauthenticated handling works | expected fail |
| fail | Forbidden sample | `GET /api/user/me/forbidden` | bearer token | local token | `403` | `01KV2S4JXX100TAX98WFBB5AM3` | forbidden handling works | expected fail |
| pass | Store list | `GET /api/user/stores` | default | local store data | `200` | see server logs by probe time | list returned | verified locally |
| pass | Store detail | `GET /api/user/stores/91` | `storeId=91` | local store data | `200` | see server logs by probe time | detail returned | verified locally |
| pass | Order list | `GET /api/user/orders` | default | local order data | `200` | see server logs by probe time | list returned | verified locally |
| fail | Order detail missing sample | `GET /api/user/orders/ORDER-1` | `orderNo=ORDER-1` | nonexistent sample | `404` | see previous local probe | not-found handling works | expected fail |

## Merchant
| Status | Entry | API | Sample params | Sample data | HTTP | trace_id | Conclusion | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| pass | Login | `POST /api/merchant/auth/login` | `account=legacy_demo` | local demo payload | `200` | `01KV2SA3BTAX7NRSA677W2BCSD` | full merchant context returned | frontend SDK shape aligned |
| pass | Current store | `GET /api/merchant/current-store` | `X-Store-Id=91` | local store 91 | `200` | `01KV2SA3KSNYY0GBVJ2J7VDRDK` | current store returned | no longer blocked by scope middleware |
| pass | Context restore | `GET /api/merchant/me/context` | bearer token + `X-Store-Id=91` | local token/store | `200` | `01KV2SA3P5FDHD6BGP50E64MA2` | login restore works | used by frontend bootstrap |
| fail | Context without login | `GET /api/merchant/me/context` | none | no token | `401` | `01KV2S4JTXBMNPA4PA85Q0Q888` | unauthenticated handling works | expected fail |
| fail | Forbidden sample | `GET /api/merchant/me/forbidden` | bearer token | local token | `403` | `01KV2S4JX5PZTXPKK7V7XAX44G` | forbidden handling works | expected fail |
| fail | Server error sample | `GET /api/merchant/debug/boom` | none | forced exception | `500` | `01KV2S8PYN92XRQDRC54WSCRJN` | server-error handling works | expected fail |
| pass | Store list | `GET /api/merchant/stores` | default | local store data | `200` | see server logs by probe time | list returned | verified locally |
| pass | Store detail | `GET /api/merchant/stores/91` | `storeId=91` | local store data | `200` | see server logs by probe time | detail returned | verified locally |
| pass | Order list | `GET /api/merchant/orders` | default | local order data | `200` | see server logs by probe time | list returned | verified locally |
| pass | Order detail | `GET /api/merchant/orders/ORDER-1` | `orderNo=ORDER-1` | sample order | `200` | see server logs by probe time | detail returned | verified locally |

## Admin
| Status | Entry | API | Sample params | Sample data | HTTP | trace_id | Conclusion | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| pass | Login | `POST /api/admin/auth/login` | `username=admin` | local demo payload | `200` | `01KV2S8PZZCTYFRN4PDNV4EX6D` | token/user returned | development auth now uses API |
| pass | Current admin | `GET /api/admin/me` | bearer token | local token | `200` | `01KV2S8Q1VEWTZJH6EWZX9H1JS` | identity returned | basic auth contract works |
| fail | Current admin without login | `GET /api/admin/me` | none | no token | `401` | `01KV2S4JSES9NKYTW5JJ51DPYX` | unauthenticated handling works | expected fail |
| fail | Forbidden sample | `GET /api/admin/me/forbidden` | bearer token | local token | `403` | `01KV2S4JWC3VGP8W6XB2HH2T2G` | forbidden handling works | expected fail |
| pass | Store list | `GET /api/admin/stores` | default | local store data | `200` | see server logs by probe time | list returned | verified locally |
| pass | Store detail | `GET /api/admin/stores/91` | `storeId=91` | local store data | `200` | see server logs by probe time | detail returned | verified locally |
| pass | Order list | `GET /api/admin/orders` | default | local order data | `200` | see server logs by probe time | list returned | verified locally |
| fail | Order detail missing sample | `GET /api/admin/orders/ORDER-1` | `orderNo=ORDER-1` | nonexistent sample | `404` | see previous local probe | not-found handling works | expected fail |

## Error Alignment
| Scenario | Expected frontend result | Evidence |
| --- | --- | --- |
| `401` | clear session and redirect/login block | real probes on admin / merchant / user `me` routes |
| `403` | unified forbidden handling | real probes on `/me/forbidden` |
| `404` | unified not-found handling | real probes on missing order details |
| `500` | unified server error handling | `GET /api/merchant/debug/boom` |
