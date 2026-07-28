# User Module

## 1. Module Responsibilities

User is responsible for identity, authentication, profile identity data, and session lifecycle.

## 2. Business Boundary Owned by This Module

- WeChat login and other future identity adapters
- Mobile binding and account identity association
- User account status and merge event entry
- Bearer token and session lifecycle
- Basic user profile identity view

## 3. Internal Structure

- `Controller/`: module entry controllers
- `Application/`: use-case orchestration and service coordination
- `Application/Services/Auth/`: authentication use cases
- `Application/Services/Profile/`: user profile use cases
- `Application/Services/Session/`: session lifecycle use cases
- `Domain/`: user domain contracts and models placeholder
- `Infrastructure/`: persistence and third-party adapter placeholder
- `Tests/`: module test placeholder

## 4. Explicitly Forbidden Responsibilities

- No direct wallet balance mutation
- No member level or growth value mutation
- No benefit, coupon, or card state mutation
- No order or payment truth handling

## 5. Cross-Module Direct Operation Restrictions

| Module | Directly modify user profile? | Rule |
|---|---|---|
| `Order` | No | Order can only consume user identity snapshots or call public application services. |
| `Payment` | No | Payment can only use user identity for payment context and callback association. |
| `Benefit` | No | Benefit can only read user identity through public interfaces or events. |
| `Wallet` | No | Wallet owns balance truth and must not rewrite user identity records. |
| `Member` | No | Member extends membership data and must not directly rewrite authentication/session truth. |

## 6. Current Skeleton Files

- `Controller/UserController.php`: placeholder controller example
- `Application/Services/UserApplicationService.php`: module overview placeholder
- `Application/Services/Auth/UserAuthService.php`: empty auth service placeholder
- `Application/Services/Profile/.gitkeep`: profile use-case placeholder
- `Application/Services/Session/.gitkeep`: session use-case placeholder
- `Domain/.gitkeep`: domain layer placeholder
- `Infrastructure/.gitkeep`: infrastructure layer placeholder
- `Tests/.gitkeep`: tests placeholder

## 7. B-Stage Design Source

- B12 user center boundary design
- B13 account and identity split design
- B18 user authentication and session design
