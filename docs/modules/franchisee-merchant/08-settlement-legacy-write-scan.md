# Settlement Legacy Write Scan

## Goal

This checklist marks the old write points that must stop writing settlement truth directly once SettlementCenter takes over.

## Confirmed Legacy Write Points

1. `superEggshell-server/application/api/controller/Base.php`
   - writes `member_balance`
   - writes `hx_commission`
   - writes `com_commission`
   - updates `balance.hx_money`
   - mixes payment consumption, commission split, and settlement side effects in one flow

2. `superEggshell-server/application/api/controller/Alliance.php`
   - `withdraw()` writes `com_withdraw`, writes `com_balance`, updates `com.balance`
   - `agentWithdraw()` writes `com_withdraw`, writes `com_balance`, updates `com.agent_balance`
   - `orderRefund()` triggers `Price::orderRefund()` and indirectly changes refund and wallet related truths
   - `manageInfo` and wallet V2 endpoints still read `com.balance` and `agent_balance` as wallet truth

3. `superEggshell-server/application/api/controller/Financial.php`
   - `manageInfo()` reads `com.balance` as withdrawable balance truth
   - `balanceDetail()` reads old `balance_detail`
   - member `withdraw()` writes `member_withdraw`, writes `member_commission`, updates `member.commission`

4. `superEggshell-server/application/api/service/MemberOnlineRecordService.php`
   - reads `staff_store.rate`
   - computes agent split directly from legacy store relation
   - writes `member_online_record` with agent and platform commission data

5. `superEggshell-server/application/api/service/Price.php`
   - `orderRefundToBalance()` updates `balance`, writes `member_balance`, updates `order_game` and `order_game_sub`
   - `orderRefundToOnline()` writes `refund`, updates order refund snapshots, and triggers `MemberOnlineRecordService::add()`
   - `refreshBalance()` directly updates `balance` and writes `member_balance`
   - `prebookRefundToBalance()` and `prebookRefundToOnline()` repeat the same refund plus wallet mutation coupling

## Migration Rules Implied By This Scan

1. Order modules must emit settlement events instead of mutating `hy_com.balance` or `hy_com.agent_balance`.
2. `hy_com_commission` becomes append-only `settlement_entries`.
3. `hy_com_balance` becomes append-only `franchisee_wallet_transactions`.
4. `hy_com_withdraw` becomes `withdraw_requests` plus `withdraw_payout_records`.
5. `hy_staff_store.rate` becomes frozen `settlement_rule_versions.agent_rate`.
6. Wallet mutation for franchisee settlement must only happen through `SettlementWalletService`.

## Follow-up Targets

- Replace `Alliance::withdraw()` / `agentWithdraw()` with `SettlementWithdrawalService`.
- Replace direct commission split in `Base.php` and `MemberOnlineRecordService.php` with `SettlementCalculator` plus settlement posting jobs.
- Replace settlement wallet reads in `Financial.php` and `Alliance.php` with `franchisee_wallets` read models.
