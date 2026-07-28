# Stage A Environment Matrix

## Scope
- Goal: verify that user / merchant / admin can all reach the backend and switch base URLs by environment.
- Date: 2026-06-14
- Current local backend entry: `http://127.0.0.1:8000`

## User App
| Item | Key | development | test | staging | production |
| --- | --- | --- | --- | --- | --- |
| API base URL | `VITE_USER_API_BASE_URL` | `/api/user` | `https://test.example.com/api/user` | `https://staging.example.com/api/user` | `https://prod.example.com/api/user` |
| Dev proxy target | `VITE_USER_API_PROXY_TARGET` | `http://127.0.0.1:8000` | n/a | n/a | n/a |
| API debug | `VITE_USER_API_DEBUG` | `true` | `true` | `false` | `false` |
| App env | `VITE_USER_APP_ENV` | `development` | `test` | `staging` | `production` |
| App version | `VITE_USER_APP_VERSION` | `0.1.0-dev` | `0.1.0-test` | `0.1.0-staging` | `0.1.0` |
| API version | `VITE_USER_API_VERSION` | `v1` | `v1` | `v1` | `v1` |
| Login route | `VITE_LOGIN_ROUTE` | `/src/pages/auth/login` | `/src/pages/auth/login` | `/src/pages/auth/login` | `/src/pages/auth/login` |
| Bind-mobile route | `VITE_BIND_MOBILE_ROUTE` | `/src/pages/auth/login?mode=bind-mobile` | `/src/pages/auth/login?mode=bind-mobile` | `/src/pages/auth/login?mode=bind-mobile` | `/src/pages/auth/login?mode=bind-mobile` |

## Merchant App
| Item | Key | development | test | staging | production |
| --- | --- | --- | --- | --- | --- |
| API base URL | `VITE_MERCHANT_API_BASE_URL` | `/api/merchant` | `https://test.example.com/api/merchant` | `https://staging.example.com/api/merchant` | `https://prod.example.com/api/merchant` |
| Dev proxy target | `VITE_MERCHANT_API_PROXY_TARGET` | `http://127.0.0.1:8000` | `https://test.example.com` | `https://staging.example.com` | `https://prod.example.com` |
| API debug | `VITE_MERCHANT_API_DEBUG` | `true` | `true` | `false` | `false` |
| App env | `VITE_MERCHANT_APP_ENV` | `development` | `test` | `staging` | `production` |
| App version | `VITE_MERCHANT_APP_VERSION` | `0.1.0-dev` | `0.1.0-test` | `0.1.0-staging` | `0.1.0` |
| API version | `VITE_MERCHANT_API_VERSION` | `v1` | `v1` | `v1` | `v1` |
| Auth mock | `VITE_MERCHANT_AUTH_MOCK_ENABLED` | `true` | `true` | `false` | `false` |

## Admin App
| Item | Key | development | test | staging | production |
| --- | --- | --- | --- | --- | --- |
| API base URL | `VITE_ADMIN_API_BASE_URL` | `/api/admin` | `https://test.example.com/api/admin` | `https://staging.example.com/api/admin` | `https://prod.example.com/api/admin` |
| Dev proxy target | `VITE_ADMIN_API_PROXY_TARGET` | `http://127.0.0.1:8000` | `https://test.example.com` | `https://staging.example.com` | `https://prod.example.com` |
| API debug | `VITE_ADMIN_API_DEBUG` | `true` | `true` | `false` | `false` |
| App env | `VITE_ADMIN_APP_ENV` | `development` | `test` | `staging` | `production` |
| App version | `VITE_ADMIN_APP_VERSION` | `0.1.0-dev` | `0.1.0-test` | `0.1.0-staging` | `0.1.0` |
| API version | `VITE_ADMIN_API_VERSION` | `v1` | `v1` | `v1` | `v1` |
| Auth mode | `VITE_ADMIN_AUTH_MODE` | `api` | `api` | `api` | `api` |
| Login route | `VITE_ADMIN_LOGIN_ROUTE` | `/login` | `/login` | `/login` | `/login` |

## Current Conclusion
- All three apps support base URL switching by environment.
- Local development converges on one backend target: `http://127.0.0.1:8000`.
- Admin development auth mode now targets real API login instead of mock.
- `test / staging / production` values are still placeholders and cannot be treated as real integration endpoints until gateway addresses are provided.
