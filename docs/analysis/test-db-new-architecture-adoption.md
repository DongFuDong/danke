# Remote Test Database Adoption Record

## Goal

Adopt the new `supereggshell-new` backend schema into the remote test database and use that data as the source of truth for local three-end integration work.

This document records what is already true as of `2026-06-17`.

## Target environment

- Test API domain: [https://backendtest.chaojidank.com](https://backendtest.chaojidank.com)
- Test admin domain: [https://admintest.chaojidank.com/login](https://admintest.chaojidank.com/login)
- Remote MySQL host: `rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com`
- Port: `3306`
- Legacy DB: `super_eggshell`
- New-architecture target DB: `super_eggshell_test`

## Architecture decision

The current remote setup uses one existing MySQL instance with two database roles:

1. `super_eggshell`
   - legacy source of truth
   - still used by the compatibility import layer

2. `super_eggshell_test`
   - carries new tables created by Laravel migrations
   - also carries imported legacy sample data mapped into the new schema

This means the current test strategy is not "new isolated schema on a fresh server". It is "new architecture adopted into the existing remote test environment with legacy and new data living side by side".

## Prefix rule

For the current codebase:

- new-schema tables are unprefixed
- legacy import reads use explicit `hy_*` table names

So the correct remote-test configuration is:

- `DB_PREFIX=`
- `LEGACY_DB_PREFIX=`

Do not set `DB_PREFIX=hy_` on the Laravel default connection, or new-table reads will drift away from the adopted remote schema.

## Verified new-schema data

The following counts were already verified from the remote test database:

| Table | Count |
|---|---:|
| `stores` | 18 |
| `room_types` | 33 |
| `rooms` | 168 |
| `room_images` | 227 |
| `users` | 5289 |
| `member_profiles` | 5289 |
| `wallet_accounts` | 29 |
| `wallet_transactions` | 2025 |
| `points_accounts` | 5289 |
| `points_transactions` | 0 |
| `benefit_templates` | 306 |
| `member_benefits` | 3313 |
| `merchant_users` | 30 |
| `reservations` | 9305 |
| `reservation_slots` | 10124 |
| `orders` | 9193 |
| `order_renewals` | 422 |
| `order_room_changes` | 28 |
| `order_state_logs` | 46408 |
| `payment_orders` | 4483 |
| `payment_transactions` | 4483 |
| `refund_orders` | 0 |

## Import and migration truth

The migration/import path already used for the remote test database is:

```powershell
cd E:\fudong\online-code\supereggshell-new\backend

$env:DB_CONNECTION='mysql'
$env:DB_HOST='rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
$env:DB_PORT='3306'
$env:DB_DATABASE='super_eggshell_test'
$env:DB_USERNAME='super_eggshell'
$env:DB_PASSWORD='***'
$env:LEGACY_DB_HOST='rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
$env:LEGACY_DB_PORT='3306'
$env:LEGACY_DB_DATABASE='super_eggshell'
$env:LEGACY_DB_USERNAME='super_eggshell'
$env:LEGACY_DB_PASSWORD='***'

php artisan migrate --force --no-interaction
php artisan legacy:import --no-interaction
```

Order-side reimport path already used:

```powershell
php artisan legacy:import --only=users,member-profiles,wallets,points,benefits,reservations,orders,payments --chunk=500 --no-interaction
```

Incremental import proof on `2026-06-17`:

- legacy `hy_order_game`: `9193`
- new `orders`: `9193`
- legacy renewal rows: `422`
- new `order_renewals`: `422`
- legacy room-change rows: `28`
- new `order_room_changes`: `28`
- room-change duplicate groups: `0`
- legacy `hy_order_pay_record`: `4483`
- new `payment_orders`: `4483`
- new `payment_transactions`: `4483`
- legacy `hy_refund`: `0`
- new `refund_orders`: `0`

## Compatibility changes already applied

The new architecture had to absorb several legacy realities from the old data:

### 1. Timestamp compatibility

Several time columns were relaxed to `DATETIME` because remote MySQL handling was stricter than earlier assumptions.

### 2. Image field compatibility

Legacy image payloads may contain:

- comma-separated image URLs in one field
- URLs longer than 255 chars

So image URL fields and image-row mapping logic were adjusted to avoid truncation.

### 3. Batch import compatibility

Large imports were split into smaller upsert batches to avoid placeholder-count limits on remote MySQL.

### 4. Order-history compatibility

Legacy order history did not always exist in one clean source table, so:

- renewals were read from legacy sub-order data
- room changes were read from legacy room-change logs
- state logs were reconstructed when needed

### 5. Order room-change idempotency

The remote test database had one duplicate import pass for `order_room_changes`.
It has been cleaned and protected by a unique key on `(order_no, changed_at)`.
The import command also deduplicates room-change rows before upsert.

## Local backend proof against remote test DB

On `2026-06-17`, the local backend was rechecked directly against the remote test DB and successfully read:

- `stores: 18`
- `orders: 9193`
- `merchant_users: 30`

This confirms the current backend code can still read the adopted remote schema.

## Three-end API proof on local proxy

The following local proxy checks have already passed:

### User

- `GET /api/user/stores/17`
- `GET /api/user/stores/17/rooms`

### Merchant

- `GET /api/merchant/stores/17`
- `GET /api/merchant/stores/17/dashboard`
- `GET /api/merchant/stores/17/room-categories`
- `GET /api/merchant/stores/17/rooms`
- `GET /api/merchant/orders?store_id=17`
- `GET /api/merchant/orders/G202606161643564295`
- `GET /api/merchant/current-store?store_id=17`

### Admin

- `GET /api/admin/stores`
- `GET /api/admin/stores/17`

## Current limitations

### Test-domain merchant and admin gateways

The test domain has not fully switched merchant/admin traffic to the new Laravel backend yet.

Observed behavior:

- merchant test-domain APIs return old-controller errors
- admin test-domain APIs return old-controller errors

So local smoke should keep using:

- local H5
- local proxy `8001`
- local backend `8012`
- remote test DB

### Merchant context route

`GET /api/merchant/me/context` is still usable for smoke, but it remains a placeholder contract rather than a fully persisted merchant context source.

### Refund samples

`refund_orders = 0` currently reflects missing refund samples in the imported legacy test data, not a failed migration.

## Project-level guidance

### Backend

Use [backend/tools/serve-test-remote.ps1](/E:/fudong/online-code/supereggshell-new/backend/tools/serve-test-remote.ps1) when you need local Laravel plus remote test DB.

Use [backend/.env.test-remote.example](/E:/fudong/online-code/supereggshell-new/backend/.env.test-remote.example) as the local template for a non-committed remote-test environment file.

### Frontends

Keep all three frontends on `.env.test` and route through:

- `http://127.0.0.1:8001`

That is the current stable three-end smoke path.

## Practical conclusion

The new database architecture is already adopted into the remote test database in a usable form.

What is ready:

- new-schema tables exist
- legacy-to-new mapped sample data exists
- local backend can read it
- all three frontends can use it through the local proxy path

What is still blocked:

- merchant/admin test-domain gateway cutover
- real merchant login sample account and persisted `/me/context`
- richer refund samples
