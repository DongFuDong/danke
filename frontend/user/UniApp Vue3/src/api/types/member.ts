import type { ListResponse, PaginationMeta } from './common';

export type BenefitType = 'member_card' | 'time_card' | 'coupon' | 'third_party_coupon' | string;

export interface MemberLevelSnapshot {
  id?: string | number | null;
  levelName: string;
  level_name: string;
  minGrowthValue?: number;
  needGrowth?: number;
  totalMoney?: number;
  total_money?: number;
}

export interface CompatibleAuthSession extends Record<string, unknown> {
  token: string;
  refreshToken: string;
  sessionId?: string | number | null;
  userId?: string | number | null;
  mobile?: string | null;
  merged: boolean;
  requiresBindMobile: boolean;
  requires_bind_mobile: boolean;
  profile?: CompatibleUserProfile | null;
}

export interface CompatibleUserProfile extends Record<string, unknown> {
  id?: string | number | null;
  userId?: string | number | null;
  nickname: string;
  mobile?: string | null;
  requiresBindMobile?: boolean;
  requires_bind_mobile?: boolean;
  avatarUrl?: string | null;
  avatar?: string | null;
  headimg?: string | null;
  couponNum: number;
  coupon_num: number;
  integral: number;
  points: number;
  balance: number;
  totalMoney: number;
  total_money: number;
  growthValue: number;
  l: MemberLevelSnapshot | null;
  next_level: MemberLevelSnapshot | null;
  legacy: {
    headimg?: string | null;
    couponNum: number;
    integral: number;
    total_money: number;
    l: MemberLevelSnapshot | null;
    next_level: MemberLevelSnapshot | null;
  };
}

export interface CompatibleWalletSummary extends Record<string, unknown> {
  walletId?: string | number | null;
  balance: number;
  availableBalance: number;
  giftBalance: number;
  totalBalance: number;
  frozenBalance: number;
  storeId?: string | number | null;
  storeName?: string | null;
  legacy: {
    balance: number;
  };
}

export interface CompatibleWalletTransaction extends Record<string, unknown> {
  id?: string | number | null;
  transactionNo?: string | null;
  storeId?: string | number | null;
  storeName?: string | null;
  store_name?: string | null;
  storeAddress?: string | null;
  store_address?: string | null;
  amount: number;
  hxMoney: number;
  direction: string;
  transactionType: string;
  createTime?: string | null;
  created_at?: string | null;
  remark?: string | null;
}

export interface CompatibleRechargePlan extends Record<string, unknown> {
  id?: string | number | null;
  title: string;
  money: number;
  saleMoney: number;
  integral: number;
  storeId?: string | number | null;
}

export interface CompatibleRechargeOrder extends Record<string, unknown> {
  id?: string | number | null;
  rechargeOrderNo?: string | null;
  paymentOrderNo?: string | null;
  payableAmount: number;
  giftAmount: number;
  status: string;
  paymentIntent?: Record<string, unknown> | null;
}

export interface CompatibleBenefit extends Record<string, unknown> {
  id?: string | number | null;
  benefitNo?: string | null;
  memberCardId?: string | number | null;
  member_card_id?: string | number | null;
  benefitType: BenefitType;
  cardName: string;
  card_name: string;
  freeTime: number;
  free_time: number;
  price: number;
  endStr?: string | null;
  end_str?: string | null;
  storeId?: string | number | null;
  storeName?: string | null;
  store_name?: string | null;
  status: string;
  isNodeposit: number;
  is_nodeposit: number;
}

export interface CompatibleBenefitOrder extends Record<string, unknown> {
  id?: string | number | null;
  benefitOrderNo?: string | null;
  title: string;
  benefitType: BenefitType;
  status: string;
  amount: number;
  createdAt?: string | null;
}

export interface CompatibleThirdPartyCouponVerifyResult extends Record<string, unknown> {
  successful: boolean;
  status: string;
  channelType: string;
  voucherCode: string;
  verifyId?: string | null;
  memberCardId?: string | number | null;
  member_card_id?: string | number | null;
  message?: string | null;
  benefit?: CompatibleBenefit | null;
  title?: string | null;
  amount?: string | null;
  support_reservation?: boolean;
  applicable_store_ids?: Array<string | number>;
  applicable_room_type_ids?: Array<string | number>;
  applicable_business_types?: string[];
  applicable_date_ranges?: Array<Record<string, unknown>>;
  applicable_time_ranges?: Array<Record<string, unknown>>;
  precheck_status?: string | null;
  precheck_message?: string | null;
  precheck_snapshot?: Record<string, unknown> | null;
}

export interface CompatiblePointsAccount extends Record<string, unknown> {
  accountId?: string | number | null;
  integral: number;
  points: number;
  availablePoints: number;
  frozenPoints: number;
  totalEarnedPoints: number;
  totalSpentPoints: number;
  signInStreakDays: number;
}

export interface CompatiblePointsTransaction extends Record<string, unknown> {
  id?: string | number | null;
  transactionNo?: string | null;
  points: number;
  direction: string;
  transactionType: string;
  remark?: string | null;
  createTime?: string | null;
}

export interface CompatibleSignInResult extends Record<string, unknown> {
  id?: string | number | null;
  signDate?: string | null;
  streakDays: number;
  integral: number;
  pointsAwarded: number;
  alreadySignedIn: boolean;
}

export type WalletTransactionListResponse = ListResponse<CompatibleWalletTransaction>;
export type RechargePlanListResponse = ListResponse<CompatibleRechargePlan>;
export type RechargeOrderListResponse = ListResponse<CompatibleRechargeOrder>;
export type BenefitListResponse = ListResponse<CompatibleBenefit>;
export type BenefitOrderListResponse = ListResponse<CompatibleBenefitOrder>;
export type PointsTransactionListResponse = ListResponse<CompatiblePointsTransaction>;

export type AuthSession = CompatibleAuthSession;
export type UserProfile = CompatibleUserProfile;
export type WalletSummary = CompatibleWalletSummary;
export type Benefit = CompatibleBenefit;
export type BenefitOrder = CompatibleBenefitOrder;
export type ThirdPartyCouponVerifyResult = CompatibleThirdPartyCouponVerifyResult;
export type SignInResult = CompatibleSignInResult;
export type MemberCard = CompatibleBenefit;
export type Coupon = CompatibleBenefit;
export type WalletBalance = CompatibleWalletSummary;
export type WalletTransaction = CompatibleWalletTransaction;
export type RechargePlan = CompatibleRechargePlan;
export type RechargeOrder = CompatibleRechargeOrder;
export type PointsAccount = CompatiblePointsAccount;
export type PointsTransaction = CompatiblePointsTransaction;
export type MemberSignIn = CompatibleSignInResult;
export type MemberCardListResponse = BenefitListResponse;
export type CouponListResponse = BenefitListResponse;

export type { ListResponse, PaginationMeta };
