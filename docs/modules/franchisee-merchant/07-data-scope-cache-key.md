# Merchant Data Scope Cache Key Draft

## Goal

This draft fixes one rule for the merchant domain:

- all merchant store-scoped APIs must resolve store visibility through `MerchantDataScopeService`
- request `store_id` or `X-Store-Id` may narrow the current context but must never expand authorization
- authorization changes must invalidate cache through `data_scope_version` or an equivalent purge strategy

## Recommended Keys

### 1. Visible stores for one merchant membership

`merchant:data-scope:user:{merchant_user_id}:membership:{membership_identifier}:v:{data_scope_version}`

Use for:

- visible store id list
- normalized scope modes
- derived current franchisee context

### 2. Visible stores for one franchisee-scoped merchant view

`merchant:visible-stores:user:{merchant_user_id}:franchisee:{franchisee_id}:membership:{membership_identifier}:v:{data_scope_version}`

Use for:

- store switcher list
- store-scoped dashboard filtering

### 3. Current store context per session

`merchant:current-store:session:{session_id}:v:{data_scope_version}`

Use for:

- current selected store
- request narrowing state
- current middleware snapshot

### 4. Agent-authorized scope snapshot

`merchant:agent-scope:user:{merchant_user_id}:membership:{membership_identifier}:v:{data_scope_version}`

Use for:

- agent-authorized visible stores
- source audit data for delegated grants

## Invalidations

Increment `data_scope_version` or delete the related keys when any of the following changes:

1. `merchant_user_store_scopes` rows change
2. `merchant_user_roles` rows change and they affect store visibility
3. merchant membership switches franchisee context
4. an agent grant changes visible stores
5. migration sync rewrites legacy `hy_staff_auth` / `hy_staff_store` derived scope data

## Fallback Strategy

If version bumps are not possible during a transition window:

1. delete the exact membership keys above
2. delete the matching `merchant:current-store:session:*` entry for active sessions
3. refresh the session snapshot so `merchant_sessions.data_scope_version` matches the latest scope state

## Notes

- `merchant_sessions.data_scope_version` is the session-side copy of the authorization snapshot
- `merchant_user_store_scopes.data_scope_version` is the storage-side invalidation anchor
- `hy_staff_store.rate` must never be cached as permission truth; it belongs to settlement migration only
