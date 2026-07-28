# ThirdParty Coupon Module

## 1. Module Responsibilities

ThirdParty Coupon is responsible for third-party voucher verification, consume orchestration, raw response logging, and benefit grant event emission after successful consume.

## 2. Business Boundary Owned by This Module

- Unified third-party coupon gateway abstraction
- Meituan and Douyin coupon adapter placeholders
- Third-party coupon verify, consume, and query orchestration
- Raw platform response logging
- Success event emission for BenefitCenter grant flow after consume

## 3. Internal Structure

- `Application/Services/`: verify and query orchestration
- `Domain/Contracts/`: gateway and log repository contracts
- `Domain/DTO/`: request, result, and log DTOs
- `Domain/Events/`: cross-module grant event payload
- `Infrastructure/Gateways/`: Meituan, Douyin, and fake adapter placeholders
- `Infrastructure/Repositories/`: log repository placeholder
- `Infrastructure/Providers/`: service provider and gateway binding

## 4. Explicitly Forbidden Responsibilities

- No direct `member_benefits` table mutation
- No direct `benefit_usage_logs` mutation outside BenefitCenter public services
- No direct order settlement truth handling
- No business code direct calls to concrete Meituan or Douyin SDK methods

## 5. Core Boundary Rules

- Business code must call `ThirdPartyCouponService`
- Concrete channel SDK details stay behind `ThirdPartyCouponGatewayInterface`
- Third-party raw payload must be stored in `third_party_coupon_logs`
- Successful consume must emit `ThirdPartyCouponConsumed` so BenefitCenter can grant `member_benefit`

## 6. B-Stage Design Source

- B17 third-party coupon verify-to-benefit conversion
- B18 user-side `/api/user/third-party-coupons/verify` contract direction
- B40 `WriteOffChannelGateway` adapter boundary
- C16 third-party coupon gateway skeleton requirement
