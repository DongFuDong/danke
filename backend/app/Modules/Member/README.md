# Member Module

## 1. Module Responsibilities

Member is responsible for membership-facing profile data, member levels, growth value, and store-side member remarks.

## 2. Business Boundary Owned by This Module

- Member profile and display data
- Member level definition and level projection
- Growth value accumulation and lookup
- Store member remark and member-side business tags

## 2.1 Growth And Points Split

- `MemberCenter` owns `member_profiles.growth_value` and `member_growth_logs`
- `PointsCenter` owns `points_accounts`, `points_transactions`, and `sign_in_records`
- Growth value is for level measurement only
- Points are consumable assets and must always change through points transactions

## 3. Internal Structure

- `Controller/`: module entry controllers
- `Application/`: use-case orchestration and service coordination
- `Application/Services/Profile/`: member profile use cases
- `Application/Services/Level/`: member level use cases
- `Application/Services/Growth/`: member growth use cases
- `Domain/`: member domain contracts and models placeholder
- `Infrastructure/`: persistence and integration placeholder
- `Tests/`: module test placeholder

## 4. Explicitly Forbidden Responsibilities

- No login or token issuance
- No direct wallet balance mutation
- No direct payment callback truth handling
- No direct benefit inventory or coupon state mutation

## 5. Cross-Module Direct Operation Restrictions

| Module | Directly modify member profile/level/growth? | Rule |
|---|---|---|
| `Order` | No | Order can only read member snapshots or invoke public application services. |
| `Payment` | No | Payment can only publish payment outcomes for downstream membership reactions. |
| `Benefit` | No | Benefit can only consume member level or profile through public interfaces. |
| `User` | No | User owns authentication truth and should not directly rewrite member level/growth truth. |
| `Wallet` | No | Wallet can emit events but must not directly change member profile or level state. |

## 6. Current Skeleton Files

- `Controller/MemberController.php`: placeholder controller example
- `Application/Services/MemberApplicationService.php`: module overview placeholder
- `Application/Services/Profile/MemberProfileService.php`: empty member profile service placeholder
- `Application/Services/Level/MemberLevelService.php`: empty member level service placeholder
- `Application/Services/Growth/MemberGrowthService.php`: empty growth service placeholder
- `Domain/.gitkeep`: domain layer placeholder
- `Infrastructure/.gitkeep`: infrastructure layer placeholder
- `Tests/.gitkeep`: tests placeholder

## 7. B-Stage Design Source

- B14 member center profile boundary design
- B16 member level and growth split design
- B17 store-side member remark responsibility design
