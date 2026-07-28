# Discount Module

## 1. Module Responsibilities

Discount owns discount rule sets, stack rules, asset eligibility, reservation/apply/rollback orchestration, recharge reward coordination, and discount-side extensions over billing.

## 2. Business Boundary Owned by This Module

- Unified discount asset abstraction over cards, coupons, balances, and third-party vouchers
- Discount eligibility, reservation, apply, release, and rollback orchestration
- Discount stack conflict resolution and best-asset selection
- Recharge reward rule orchestration
- Backoffice discount rule config/query skeleton

## 3. Allowed Collaborators

- Billing
- Benefit
- Wallet
- ThirdParty Coupon
- OrderCenter
- RefundCenter

## 4. Forbidden Responsibilities

- No direct payment callback truth handling
- No direct wallet ledger write bypass
- No direct benefit inventory overwrite bypass
- No duplicate billing total truth outside Billing

## 5. Current Skeleton Files

- `Application/Services/*`: discount center, eligibility/reservation/apply/rollback, recharge reward orchestration
- `Application/AssetAdapters/*`: asset adapter abstraction and concrete adapters
- `Controller/*`: backoffice rule config and query skeleton
- `Domain/DTO/*`: plan/reservation/apply/rollback DTOs
- `Infrastructure/Providers/DiscountServiceProvider.php`: module bindings and migration loading

## 6. C-Stage Design Source

- B-stage discount/benefit/wallet collaboration planning
- C48 discount center skeleton requirement
