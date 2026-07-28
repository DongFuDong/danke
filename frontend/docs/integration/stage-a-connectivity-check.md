# Stage A Connectivity Check

## Check Time
- Date: 2026-06-14

## Local Backend Check
| Target | Result | Notes |
| --- | --- | --- |
| `http://127.0.0.1:8000/api/admin/health` | pass | `200`, returns `trace_id` |
| `http://127.0.0.1:8000/api/merchant/health` | pass | `200`, returns `trace_id` |
| `http://127.0.0.1:8000/api/user/health` | pass | `200`, returns `trace_id` |
| `http://127.0.0.1:8000/api/open/health` | partial | `200`, but payload status is `DEGRADED` |
| `http://127.0.0.1:8000/api/admin/stores` | pass | list API returned real payload |
| `http://127.0.0.1:8000/api/admin/stores/91` | pass | detail API returned real payload |
| `http://127.0.0.1:8000/api/admin/orders` | pass | list API returned real payload |
| `http://127.0.0.1:8000/api/merchant/current-store` | pass | current store payload returned |
| `http://127.0.0.1:8000/api/merchant/me/context` | pass | context payload returned |
| `http://127.0.0.1:8000/api/merchant/stores` | pass | list API returned after route repair |
| `http://127.0.0.1:8000/api/merchant/stores/91` | pass | detail API returned after route repair |
| `http://127.0.0.1:8000/api/user/stores` | pass | list API returned after route repair |
| `http://127.0.0.1:8000/api/user/stores/91` | pass | detail API returned after route repair |

## Placeholder Environment Check
| Target | Result | Notes |
| --- | --- | --- |
| `https://test.example.com/api/user/health` | fail | placeholder domain, not resolvable for real integration |
| `https://test.example.com/api/merchant/health` | fail | placeholder domain, not resolvable for real integration |
| `https://test.example.com/api/admin/health` | fail | placeholder domain, not resolvable for real integration |

## Conclusion
- Local Stage A transport can now be validated against `127.0.0.1:8000`.
- Previous `8001` assumptions were incorrect for the current repo baseline and have been removed from dev defaults.
- User and merchant store base routes now exist and match current frontend SDK request paths.
- Remote `test / staging / production` environment values are still placeholders and must be replaced before real联调.

## Probe Script
- Script path: `frontend/docs/integration/stage-a-connectivity-probe.mjs`
- Expected env vars:

```powershell
$env:USER_BASE_URL='http://127.0.0.1:8000/api/user'
$env:MERCHANT_BASE_URL='http://127.0.0.1:8000/api/merchant'
$env:ADMIN_BASE_URL='http://127.0.0.1:8000/api/admin'
node frontend/docs/integration/stage-a-connectivity-probe.mjs
```

- The script now probes health, auth, `401 / 403 / 500`, and basic list/detail routes in one pass.
