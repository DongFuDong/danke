# Stage A Environment Audit

## Check Time
- Date: 2026-06-14

## Audit Method
- Script: `frontend/docs/integration/stage-a-env-audit.mjs`
- Scope: `.env.development`, `.env.test`, `.env.staging`, `.env.production` for user, merchant, and admin apps
- Rule:
  - missing required key => `missing`
  - `example.com`, `127.0.0.1`, `localhost`, and local `/api/*` paths are treated as non-production placeholders

## Audit Result
| App | File | Status | Notes |
| --- | --- | --- | --- |
| User | `.env.development` | local-ready | Uses `/api/user` plus dev proxy target `http://127.0.0.1:8000` |
| User | `.env.test` | placeholder | `VITE_USER_API_BASE_URL` and gray fallback URL are still placeholders |
| User | `.env.staging` | placeholder | `VITE_USER_API_BASE_URL` and gray fallback URL are still placeholders |
| User | `.env.production` | placeholder | `VITE_USER_API_BASE_URL` and gray fallback URL are still placeholders |
| Merchant | `.env.development` | local-ready | Uses `/api/merchant` plus dev proxy target `http://127.0.0.1:8000` |
| Merchant | `.env.test` | placeholder | API base URL and proxy target still point to placeholders |
| Merchant | `.env.staging` | placeholder | API base URL and proxy target still point to placeholders |
| Merchant | `.env.production` | placeholder | API base URL and proxy target still point to placeholders |
| Admin | `.env.development` | local-ready | Uses `/api/admin` plus dev proxy target `http://127.0.0.1:8000` |
| Admin | `.env.test` | placeholder | API base URL and proxy target still point to placeholders |
| Admin | `.env.staging` | placeholder | API base URL and proxy target still point to placeholders |
| Admin | `.env.production` | placeholder | API base URL and proxy target still point to placeholders |

## Conclusion
- All three apps now have complete env file structure.
- All three apps are locally runnable against the backend on `127.0.0.1:8000`.
- `test / staging / production` are still configuration shells, not verified real integration addresses.
