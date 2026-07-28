# Billing Module

## 1. Module Responsibilities

Billing owns the unified billing entry for quote, order start, booking preview/create, renewal, finish settlement, refund preview, and amount snapshot assembly.

## 2. Business Boundary Owned by This Module

- Unified billing entry and scenario strategy dispatch
- Billing timeline expansion and cross-day time slice calculation
- Minimum billing unit and amount rounding policy
- Legacy price content compatibility adapters
- Billing result to `order_amount_snapshots` assembly
- Refund preview amount calculation bridge for RefundCenter

## 3. Allowed Collaborators

- PricingCenter
- OrderCenter
- Booking
- RefundCenter
- Reconciliation

## 4. Forbidden Responsibilities

- No direct payment order creation
- No direct order status mutation
- No device control side effects
- No duplicate pricing rule truth outside PricingCenter

## 5. Current Skeleton Files

- `Application/Services/BillingCenter.php`: scenario dispatch entry
- `Application/Services/BillingEngine.php`: core billing engine skeleton
- `Application/Services/BillingRuleResolver.php`: rule/package/deposit resolution
- `Application/Services/BillingRuleReadService.php`: structured billing rule read entry for booking/order callers
- `Application/Services/BillingTimelineBuilder.php`: timeline assembly
- `Application/Services/BillingPrecisionPolicy.php`: display/min-unit/rounding policy
- `Application/Strategies/*`: start, preview, create, renew, settlement, refund skeleton strategies
- `Application/Adapters/*`: legacy price compatibility adapters
- `Application/Assemblers/OrderAmountSnapshotAssembler.php`: billing result to order snapshot
- `Infrastructure/Providers/BillingServiceProvider.php`: module bindings
- `Infrastructure/Repositories/EloquentPriceRuleRepository.php`: `billing_rules` / `price_time_ranges` reader

## 6. C-Stage Design Source

- B38 order amount snapshots and reconcile/billing boundary
- B46 unified billing engine and pricing model design
- B49 billing snapshot and quote preview planning
