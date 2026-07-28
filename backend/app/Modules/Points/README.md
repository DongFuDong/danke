# Points Module

## 1. Module Responsibilities

Points is responsible for points accounts, append-only points transactions, and sign-in reward orchestration.

## 2. Business Boundary Owned by This Module

- Points account creation and lookup
- Append-only points transaction posting
- Sign-in reward orchestration and duplicate sign-in protection
- Future points adjustment and points mall deduction entry

## 3. Explicit Boundary With Member Growth

- `PointsCenter` owns `points_accounts`, `points_transactions`, and `sign_in_records`
- `MemberCenter` owns `member_profiles.growth_value` and `member_growth_logs`
- Points and growth must not share one account snapshot table
- `total_money` is historical paid amount context only and is not points or growth truth

## 4. Explicitly Forbidden Responsibilities

- No direct overwrite APIs for points balances without transactions
- No member level mutation inside PointsCenter
- No wallet balance mutation
- No order status transitions

## 5. Current Skeleton Files

- `Controller/PointsController.php`: placeholder controller example
- `Application/Services/PointsApplicationService.php`: module overview placeholder
- `Application/Services/PointsAccountService.php`: points account lookup/create
- `Application/Services/PointsTransactionService.php`: the only points mutation entry
- `Application/Services/SignInService.php`: sign-in reward orchestration example
- `Domain/*`: DTOs, enums, and repository contracts
- `Infrastructure/*`: repository placeholders and service provider

## 6. B-Stage Design Source

- B16 points and growth split design
- B18 user sign-in and points API contract
