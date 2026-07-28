import {
  adaptLegacyBenefitClaimPayload,
  adaptLegacyProfileUpdatePayload,
  adaptLegacyRechargeOrderPayload,
  adaptLegacyThirdPartyCouponVerifyPayload,
  adaptLegacyWechatLoginPayload,
  normalizeAuthSession,
  normalizeBenefitRecord,
  normalizePointsAccount,
  normalizeRechargeOrderList,
  normalizeSignInResult,
  normalizeUserProfile,
  normalizeWalletTransaction,
} from './memberCompat';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const profile = normalizeUserProfile({
    id: 18,
    nickName: 'Tester',
    headimg: '/avatar.png',
    coupon_num: 3,
    integral: 25,
    balance: '88.50',
    total_money: 120,
    requires_bind_mobile: true,
    l: {
      level_name: 'Gold',
    },
    next_level: {
      level_name: 'Diamond',
      need_growth: 80,
    },
  });

  assert(profile.nickname === 'Tester', 'Profile nickname compatibility failed.');
  assert(profile.headimg === '/avatar.png', 'Profile avatar compatibility failed.');
  assert(profile.couponNum === 3, 'Profile coupon count compatibility failed.');
  assert(profile.total_money === 120, 'Profile growth compatibility failed.');
  assert(profile.requiresBindMobile === true, 'Profile requires bind compatibility failed.');
  assert(profile.l?.level_name === 'Gold', 'Profile level compatibility failed.');

  const authSession = normalizeAuthSession({
    token: 'abc123',
    refresh_token: 'refresh-1',
    requires_bind_mobile: true,
    user: {
      id: 18,
      nickname: 'Tester',
      headimg: '/avatar.png',
    },
  });

  assert(authSession.token === 'abc123', 'Auth token normalization failed.');
  assert(authSession.refreshToken === 'refresh-1', 'Auth refresh token normalization failed.');
  assert(authSession.requiresBindMobile, 'Auth requires_bind_mobile normalization failed.');
  assert(authSession.profile?.nickname === 'Tester', 'Auth embedded profile normalization failed.');

  const benefit = normalizeBenefitRecord({
    id: 9,
    benefit_type: 'coupon',
    member_card_id: 88,
    cardName: 'Night Coupon',
    freeTime: 120,
    endStr: '2026-12-31 23:59:59',
  });

  assert(benefit.cardName === 'Night Coupon', 'Benefit name compatibility failed.');
  assert(benefit.memberCardId === 88, 'Benefit member card id compatibility failed.');
  assert(benefit.free_time === 120, 'Benefit free time compatibility failed.');
  assert(benefit.endStr === '2026-12-31 23:59:59', 'Benefit expire time compatibility failed.');

  const walletTransaction = normalizeWalletTransaction({
    storeName: 'Test Store',
    storeAddress: 'Test Address',
    hxMoney: '30.50',
    createTime: '2026-06-03 10:30:00',
  });

  assert(walletTransaction.store_name === 'Test Store', 'Wallet transaction store name compatibility failed.');
  assert(walletTransaction.store_address === 'Test Address', 'Wallet transaction store address compatibility failed.');
  assert(walletTransaction.hxMoney === 30.5, 'Wallet transaction amount compatibility failed.');

  const loginPayload = adaptLegacyWechatLoginPayload({
    code: 'wx-code',
    recommend: 66,
    headimg: '/avatar.png',
    nickName: 'Tester',
  });

  assert(loginPayload.recommend_user_id === 66, 'Legacy login recommend adaptation failed.');
  assert(loginPayload.avatar_url === '/avatar.png', 'Legacy login avatar adaptation failed.');
  assert(loginPayload.nickname === 'Tester', 'Legacy login nickname adaptation failed.');

  const profileUpdate = adaptLegacyProfileUpdatePayload({
    nickname: 'New Name',
    headimg: '/new-avatar.png',
    gender: 1,
  });

  assert(profileUpdate.avatar_url === '/new-avatar.png', 'Legacy profile update avatar adaptation failed.');
  assert(profileUpdate.gender === 1, 'Legacy profile update gender adaptation failed.');

  const rechargeOrder = adaptLegacyRechargeOrderPayload({
    recharge_id: 12,
    id: 99,
  });

  assert(rechargeOrder.plan_id === 12, 'Legacy recharge order adaptation failed.');
  assert(rechargeOrder.store_id === 99, 'Legacy recharge store adaptation failed.');

  const benefitClaim = adaptLegacyBenefitClaimPayload({
    card_id: 9,
    id: 88,
    qr_code: 'qr-001',
    type: 'coupon',
  });

  assert(benefitClaim.template_id === 9, 'Legacy benefit claim template adaptation failed.');
  assert(benefitClaim.store_id === 88, 'Legacy benefit claim store adaptation failed.');
  assert(benefitClaim.claim_code === 'qr-001', 'Legacy benefit claim qr code adaptation failed.');

  const thirdPartyVerify = adaptLegacyThirdPartyCouponVerifyPayload({
    code: 'MT-001',
    id: 88,
    carport_id: 66,
  });

  assert(thirdPartyVerify.voucher_code === 'MT-001', 'Legacy third-party voucher code adaptation failed.');
  assert(thirdPartyVerify.store_id === 88, 'Legacy third-party store adaptation failed.');
  assert(thirdPartyVerify.platform_id === 66, 'Legacy third-party platform adaptation failed.');

  const rechargeOrders = normalizeRechargeOrderList({
    items: [
      {
        id: 1,
        recharge_order_no: 'RO-20260604-001',
        payment_order_no: 'PO-20260604-001',
        payable_amount: '100.00',
        gift_amount: '20.00',
        status: 'PENDING',
      },
    ],
    pagination: {
      page: 2,
      limit: 10,
      total: 21,
      total_pages: 3,
    },
  });

  assert(rechargeOrders.items.length === 1, 'Recharge order list length normalization failed.');
  assert(rechargeOrders.items[0].rechargeOrderNo === 'RO-20260604-001', 'Recharge order number normalization failed.');
  assert(rechargeOrders.items[0].payableAmount === 100, 'Recharge order payable amount normalization failed.');
  assert(rechargeOrders.meta.current_page === 2, 'Recharge order list pagination normalization failed.');

  const pointsAccount = normalizePointsAccount({
    integral: 66,
    sign_in: {
      streak_days: 7,
    },
  });

  assert(pointsAccount.points === 66, 'Points account normalization failed.');
  assert(pointsAccount.signInStreakDays === 7, 'Points streak normalization failed.');

  const signInResult = normalizeSignInResult({
    sign_date: '2026-06-04',
    streak_days: 5,
    points_awarded: 8,
    already_signed_in: true,
  });

  assert(signInResult.signDate === '2026-06-04', 'Sign-in date normalization failed.');
  assert(signInResult.pointsAwarded === 8, 'Sign-in points normalization failed.');
  assert(signInResult.alreadySignedIn === true, 'Sign-in repeat flag normalization failed.');
}

run();
