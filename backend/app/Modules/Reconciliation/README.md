# Reconciliation Module

## 1. Module Responsibilities

Reconciliation is responsible for channel statement intake, payment/refund/withdraw/supplementary reconcile runs, difference tracking, manual replay entrypoints, financial report snapshots, funnel snapshots, and first-stage analysis alerts.

## 2. Business Boundary Owned by This Module

- Channel statement batch and row intake
- Reconciliation run orchestration and difference generation
- Manual supplementary replay entrypoints for missing channel/local facts and projection replay
- Financial dashboard and funnel snapshot building
- Analysis alert rule evaluation and alert event recording

## 3. Allowed Upstream/Downstream Collaborators

- PaymentCenter
- RefundCenter
- Settlement
- Billing
- ThirdParty Coupon

## 4. Explicitly Forbidden Responsibilities

- No direct order status mutation
- No direct wallet snapshot overwrite
- No dual truth for payment/refund/withdraw facts
- Third-party coupon writeoff amount may enter dashboards but must not be merged into `payment_amount`

## 5. Current Skeleton Files

- `Application/Services/*`: statement, reconcile, report, replay, and alert skeleton services
- `Application/Jobs/*`: daily/weekly reconcile and notify jobs
- `Controller/*`: admin endpoints for batches, differences, reports, and alerts
- `Infrastructure/Models/*`: first-stage Eloquent skeleton models
- `Infrastructure/Providers/ReconciliationServiceProvider.php`: provider and migration loader

## 6. C-Stage Design Source

- C46 payment reconciliation and financial analysis skeleton
- B-stage settlement/payment/benefit reporting alignment and replay planning
