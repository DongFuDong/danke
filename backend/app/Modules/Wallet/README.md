# Wallet Module

## 1. Module Responsibilities

Wallet is responsible for member wallet accounts, append-only wallet transactions, and recharge order orchestration.

## 2. Business Boundary Owned by This Module

- Wallet account creation and lookup
- Principal balance, gift balance, and total balance snapshots
- Append-only wallet transaction posting
- Recharge order creation and payment-to-wallet credit orchestration

## 3. Allowed Upstream/Downstream Collaborators

- UserCenter
- PaymentCenter
- RefundCenter
- OrderCenter

## 4. Explicitly Forbidden Responsibilities

- No direct balance overwrite APIs without transaction logs
- No payment callback truth handling inside WalletCenter
- No order status transitions
- No coupon or benefit state transitions

## 5. Current Skeleton Files

- `Controller/WalletController.php`: placeholder controller example
- `Application/Services/WalletApplicationService.php`: module overview placeholder
- `Application/Services/WalletAccountService.php`: wallet account lookup/create
- `Application/Services/WalletTransactionService.php`: the only balance mutation entry
- `Application/Services/RechargeOrderService.php`: recharge order orchestration example
- `Domain/*`: DTOs, enums, and repository contracts
- `Infrastructure/*`: repository placeholders and service provider

## 6. B-Stage Design Source

- B15 wallet balance, recharge, and wallet transaction design
- B38 amount snapshot and reconciliation responsibility boundary
- B43 member wallet and merchant ledger separation
