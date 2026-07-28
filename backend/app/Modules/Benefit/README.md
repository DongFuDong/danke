# Benefit Module

## 1. Module Responsibilities

Benefit is responsible for member card templates, owned member benefits, benefit usage logs, and benefit order orchestration.

## 2. Business Boundary Owned by This Module

- Benefit template definition and lookup
- Owned member card and coupon inventory
- Append-only benefit usage logs
- Benefit order creation and downstream grant coordination
- Legacy card validation rule carrier replacement

## 3. Internal Structure

- `Controller/`: module entry controllers
- `Application/`: use-case orchestration and service coordination
- `Application/Services/`: template, inventory, usage, and order services
- `Domain/`: DTOs, enums, and repository/provider contracts
- `Infrastructure/`: repository placeholders, fake provider, and service provider
- `Tests/`: module test placeholder

## 4. Explicitly Forbidden Responsibilities

- No user authentication or session truth handling
- No member profile, level, or growth truth mutation
- No direct wallet balance mutation
- No direct payment callback truth handling
- No order settlement truth handling

## 5. Core Data Boundary

- `benefit_templates` stores reusable member card and coupon definitions
- `member_benefits` stores benefits already granted to a user
- `benefit_usage_logs` stores append-only benefit consume, reserve, release, and reverse traces
- `benefit_orders` stores benefit purchase or grant order coordination records

## 5.1 Planned C-Stage Placeholders From B-Stage Design

- `benefit_templates` keeps draft placeholders for stock and per-user claim limit so later `BenefitTemplateService` can own inventory and claim policy.
- `member_benefits` keeps separate placeholders for remaining quantity, remaining minutes, and remaining amount so card, time-card, and coupon assets do not collapse into one field.
- `benefit_orders` keeps draft placeholders for the four confirmed source scenes:
  - `purchase`
  - `free_claim`
  - `merchant_grant`
  - `third_party_verify`
- `CardRuleValidator` stays empty in this task and is reserved for the later migration of legacy `Card::cardValidate`.

## 6. Cross-Module Direct Operation Restrictions

| Module | Can directly modify `benefit_templates`? | Can directly modify `member_benefits`? | Rule |
|---|---|---|---|
| `Order` | No | No | Order must call `BenefitUsageService` and must not directly deduct owned benefits. |
| `Payment` | No | No | Payment can only publish payment outcomes for downstream benefit order handling. |
| `Member` | No | No | Member can read member benefit snapshots only through public services. |
| `User` | No | No | User can only provide identity context and cannot mutate card or coupon inventory. |
| `Wallet` | No | No | Wallet can coordinate payment or recharge scenes but must not rewrite benefit state directly. |

## 7. Current Skeleton Files

- `Controller/BenefitController.php`: placeholder controller example
- `Application/Services/BenefitApplicationService.php`: module overview placeholder
- `Application/Services/BenefitTemplateService.php`: benefit template placeholder service
- `Application/Services/MemberBenefitService.php`: owned benefit placeholder service
- `Application/Services/BenefitUsageService.php`: benefit usage and logging entry
- `Application/Services/BenefitOrderService.php`: benefit order placeholder orchestration
- `Application/Services/BenefitGrantService.php`: unified grant entry for purchase, free claim, merchant grant, and third-party coupon consume
- `Application/Services/CardRuleValidator.php`: empty legacy `Card::cardValidate` carrier
- `Domain/*`: DTOs, enums, and repository/provider contracts
- `Infrastructure/Providers/FakeBenefitProvider.php`: fake grant/use provider for tests
- `Infrastructure/*`: repository placeholders and service provider

## 8. Near-Term Follow-Ups Kept Outside C15

- `BenefitLockService`: planned later for lock/use/release/reverse orchestration during order scenes
- `BenefitRuleService` or `BenefitValidationService`: planned later to replace deeper legacy card time-rule validation

## 9. B-Stage Design Source

- B17 benefit center template, owned benefit, usage log, and benefit order layering
- B17 legacy `Card::cardValidate` migration plan
- B17 four-source benefit order unification and append-only usage log rule
- B17 template stock / claim-limit placeholder requirement
- C15 benefit skeleton execution requirement
