# Settlement Module

## 1. Module Responsibilities

Settlement is responsible for agent relations, settlement rule versioning, append-only settlement entries, franchisee settlement wallets, and withdrawal orchestration.

## 2. Business Boundary Owned by This Module

- Agent or franchisee relation truth
- Settlement rule definitions and frozen rule versions
- Order, payment, and refund driven settlement entry drafting
- Franchisee settlement wallet snapshots and append-only wallet transactions
- Withdrawal request review and payout execution chain

## 3. Allowed Upstream/Downstream Collaborators

- OrderCenter
- PaymentCenter
- RefundCenter
- FranchiseeCenter
- MerchantPermissionCenter

## 4. Explicitly Forbidden Responsibilities

- Order modules must not directly modify `hy_com.balance` or `hy_com.agent_balance`
- User wallets and franchisee settlement wallets must never share `wallet_transactions`
- Withdrawal must go through `withdraw_requests`; direct wallet balance deduction is forbidden
- `hy_staff_store.rate` must not remain the long-term source of agent commission truth

## 5. Current Skeleton Files

- `AgentRelation/README.md`: agent relation submodule boundary
- `Application/Services/*`: settlement domain skeleton services
- `Application/Mappers/LegacySettlementMapper.php`: legacy table migration draft mapper
- `Domain/Events/*`: settlement-triggering placeholder events
- `Application/Jobs/*`: placeholder posting, reversal, and payout jobs

## 6. C-Stage Design Source

- C23 agent relation, settlement, and withdrawal skeleton
- B-stage franchisee/merchant migration design and settlement wallet separation plan
