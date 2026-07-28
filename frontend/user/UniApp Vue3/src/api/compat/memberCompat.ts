import type {
  BenefitListResponse,
  BenefitOrderListResponse,
  CompatibleAuthSession,
  CompatibleBenefit,
  CompatibleBenefitOrder,
  CompatiblePointsAccount,
  CompatiblePointsTransaction,
  CompatibleRechargeOrder,
  CompatibleRechargePlan,
  CompatibleSignInResult,
  CompatibleThirdPartyCouponVerifyResult,
  CompatibleUserProfile,
  CompatibleWalletSummary,
  CompatibleWalletTransaction,
  MemberLevelSnapshot,
  PointsTransactionListResponse,
  RechargeOrderListResponse,
  WalletTransactionListResponse,
} from '../types/member';
import type { ListResponse, PaginationMeta } from '../types/common';

type UnknownRecord = Record<string, unknown>;

export interface WechatLoginRequest {
  code: string;
  recommend_user_id?: string | number;
  avatar_url?: string;
  nickname?: string;
}

export interface BindMobileRequest {
  code: string;
  encrypted_data?: string;
  iv?: string;
  recommend_user_id?: string | number;
}

export interface ProfileUpdateRequest {
  nickname?: string;
  avatar_url?: string;
  avatar_path?: string;
  gender?: string | number;
}

export interface RechargeOrderRequest {
  plan_id?: string | number;
  store_id?: string | number;
  recharge_plan_id?: string | number;
}

export interface BenefitClaimRequest {
  template_id?: string | number;
  template_no?: string;
  store_id?: string | number;
  claim_code?: string;
  benefit_type?: string;
}

export interface ThirdPartyCouponVerifyRequest {
  voucher_code: string;
  store_id?: string | number;
  platform_id?: string | number;
  request_no?: string;
  channel_type?: string;
}

function asRecord(payload: unknown): UnknownRecord {
  return typeof payload === 'object' && payload !== null ? (payload as UnknownRecord) : {};
}

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }
  }

  return '';
}

function readNullableString(...values: unknown[]): string | null {
  const value = readString(...values);
  return value === '' ? null : value;
}

function readStringOrNumber(...values: unknown[]): string | number | undefined {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }
  }

  return undefined;
}

function readNumber(...values: unknown[]): number {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const numeric = Number(value);

      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }
  }

  return 0;
}

function readBoolean(...values: unknown[]): boolean {
  for (const value of values) {
    if (value === true || value === false) {
      return value;
    }

    if (value === 1 || value === '1') {
      return true;
    }

    if (value === 0 || value === '0') {
      return false;
    }
  }

  return false;
}

function readId(...values: unknown[]): string | number | null {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }
  }

  return null;
}

function readArray(payload: unknown): unknown[] {
  return Array.isArray(payload) ? payload : [];
}

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

function formatDateTime(...values: unknown[]): string | null {
  const value = values.find((item) => item !== null && item !== undefined && item !== '');

  if (value === null || value === undefined || value === '') {
    return null;
  }

  if (typeof value === 'string') {
    const trimmed = value.trim();

    if (trimmed === '') {
      return null;
    }

    if (/^\d+$/.test(trimmed)) {
      const numeric = Number(trimmed);
      const milliseconds = trimmed.length <= 10 ? numeric * 1000 : numeric;
      return formatDateTime(milliseconds);
    }

    return trimmed.replace('T', ' ').replace(/\.\d+Z$/, '').replace(/Z$/, '');
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    const milliseconds = value < 10_000_000_000 ? value * 1000 : value;
    const date = new Date(milliseconds);

    if (Number.isNaN(date.getTime())) {
      return null;
    }

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
  }

  return null;
}

function normalizePagination(payload: unknown): PaginationMeta {
  const record = asRecord(payload);
  const metaRecord = asRecord(record.meta);
  const paginationRecord = asRecord(record.pagination);
  const source = Object.keys(metaRecord).length > 0 ? metaRecord : paginationRecord;

  return {
    current_page: readNumber(source.current_page, source.currentPage, source.page),
    page_size: readNumber(source.page_size, source.pageSize, source.limit),
    total: readNumber(source.total, source.count),
    total_pages: readNumber(source.total_pages, source.totalPages, source.last_page),
    next_cursor: readNullableString(source.next_cursor, source.nextCursor),
  };
}

function normalizeListPayload<T>(payload: unknown, itemMapper: (item: unknown) => T): ListResponse<T> {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => itemMapper(item)),
      meta: {},
    };
  }

  const record = asRecord(payload);
  const itemsSource = readArray(record.items).length > 0
    ? readArray(record.items)
    : readArray(record.list).length > 0
      ? readArray(record.list)
      : readArray(record.data);

  return {
    items: itemsSource.map((item) => itemMapper(item)),
    meta: normalizePagination(record),
  };
}

function normalizeLevelSnapshot(payload: unknown): MemberLevelSnapshot | null {
  const record = asRecord(payload);

  if (Object.keys(record).length === 0) {
    return null;
  }

  const levelName = readString(record.level_name, record.levelName, record.name, record.title);

  if (levelName === '') {
    return null;
  }

  const totalMoney = readNumber(record.total_money, record.totalMoney, record.growth_value);
  const needGrowth = readNumber(record.need_growth, record.needGrowth);

  return {
    id: readId(record.id, record.level_id, record.levelId),
    levelName,
    level_name: levelName,
    minGrowthValue: readNumber(record.min_growth_value, record.minGrowthValue),
    needGrowth,
    totalMoney,
    total_money: totalMoney,
  };
}

export function normalizeAuthSession(payload: unknown): CompatibleAuthSession {
  const record = asRecord(payload);
  const profileSource = asRecord(record.profile);
  const userSource = asRecord(record.user);
  const memberSource = asRecord(record.member);
  const profileRecord =
    Object.keys(profileSource).length > 0
      ? profileSource
      : Object.keys(userSource).length > 0
        ? userSource
        : Object.keys(memberSource).length > 0
          ? memberSource
          : record;

  const token = readString(record.token, record.access_token, record.accessToken);
  const requiresBindMobile = readBoolean(
    record.requires_bind_mobile,
    record.requiresBindMobile,
    profileRecord.requires_bind_mobile,
    profileRecord.requiresBindMobile,
  );

  return {
    ...record,
    token,
    refreshToken: readString(record.refresh_token, record.refreshToken),
    sessionId: readId(record.session_id, record.sessionId),
    userId: readId(record.user_id, record.userId, profileRecord.id),
    mobile: readNullableString(record.mobile, profileRecord.mobile),
    merged: readBoolean(record.merged),
    requiresBindMobile,
    requires_bind_mobile: requiresBindMobile,
    profile: Object.keys(profileRecord).length > 0 ? normalizeUserProfile(profileRecord) : null,
  };
}

export function normalizeUserProfile(payload: unknown): CompatibleUserProfile {
  const record = asRecord(payload);
  const level = normalizeLevelSnapshot(record.l ?? record.level ?? record.member_level);
  const nextLevel = normalizeLevelSnapshot(record.next_level ?? record.nextLevel);
  const couponSummary = asRecord(record.benefit_summary);
  const avatarUrl = readNullableString(record.avatar_url, record.avatar, record.avatarUrl, record.headimg);
  const couponNum = readNumber(record.coupon_num, record.couponNum, couponSummary.total, couponSummary.count);
  const points = readNumber(record.integral, record.points, record.available_points, record.availablePoints);
  const totalMoney = readNumber(record.total_money, record.totalMoney, record.growth_value, record.growthValue);
  const balance = readNumber(record.balance, record.available_balance, record.availableBalance);
  const requiresBindMobile = readBoolean(record.requires_bind_mobile, record.requiresBindMobile);

  return {
    ...record,
    id: readId(record.id, record.user_id, record.userId),
    userId: readId(record.user_id, record.userId, record.id),
    nickname: readString(record.nickname, record.nick_name, record.nickName, record.name) || 'Guest',
    mobile: readNullableString(record.mobile, record.phone),
    requiresBindMobile,
    requires_bind_mobile: requiresBindMobile,
    avatarUrl,
    avatar: avatarUrl,
    headimg: avatarUrl,
    couponNum,
    coupon_num: couponNum,
    integral: points,
    points,
    balance,
    totalMoney,
    total_money: totalMoney,
    growthValue: totalMoney,
    l: level,
    next_level: nextLevel,
    legacy: {
      headimg: avatarUrl,
      couponNum,
      integral: points,
      total_money: totalMoney,
      l: level,
      next_level: nextLevel,
    },
  };
}

export function normalizeWalletSummary(payload: unknown): CompatibleWalletSummary {
  const record = asRecord(payload);
  const summaryRecord = asRecord(record.summary);
  const source = Object.keys(summaryRecord).length > 0 ? summaryRecord : record;
  const balance = readNumber(source.balance, source.available_balance, source.availableBalance, source.total_balance);

  return {
    ...record,
    walletId: readId(source.id, source.wallet_id, source.walletId),
    balance,
    availableBalance: readNumber(source.available_balance, source.availableBalance, source.balance),
    giftBalance: readNumber(source.gift_balance, source.giftBalance),
    totalBalance: readNumber(source.total_balance, source.totalBalance, source.balance),
    frozenBalance: readNumber(source.frozen_balance, source.frozenBalance),
    storeId: readId(source.store_id, source.storeId),
    storeName: readNullableString(source.store_name, source.storeName),
    legacy: {
      balance,
    },
  };
}

export function normalizeWalletTransaction(payload: unknown): CompatibleWalletTransaction {
  const record = asRecord(payload);
  const amount = readNumber(record.change_amount, record.amount, record.hxMoney, record.payMoney);
  const storeName = readNullableString(record.store_name, record.storeName);
  const storeAddress = readNullableString(record.store_address, record.storeAddress);
  const createTime = formatDateTime(record.created_at ?? record.create_time ?? record.createTime);

  return {
    ...record,
    id: readId(record.id, record.transaction_id, record.transactionId),
    transactionNo: readNullableString(record.transaction_no, record.transactionNo),
    storeId: readId(record.store_id, record.storeId),
    storeName,
    store_name: storeName,
    storeAddress,
    store_address: storeAddress,
    amount,
    hxMoney: amount,
    direction: readString(record.direction, record.type, record.change_type) || 'UNKNOWN',
    transactionType: readString(record.transaction_type, record.transactionType, record.scene) || 'UNKNOWN',
    createTime,
    created_at: createTime,
    remark: readNullableString(record.remark, record.description),
  };
}

export function normalizeWalletTransactionList(payload: unknown): WalletTransactionListResponse {
  return normalizeListPayload(payload, normalizeWalletTransaction);
}

export function normalizeRechargePlan(payload: unknown): CompatibleRechargePlan {
  const record = asRecord(payload);

  return {
    ...record,
    id: readId(record.id, record.plan_id, record.planId),
    title: readString(record.title, record.name, record.plan_name, record.planName) || 'Recharge Plan',
    money: readNumber(record.money, record.price, record.pay_amount, record.payAmount),
    saleMoney: readNumber(record.sale_money, record.saleMoney, record.gift_amount, record.giftAmount),
    integral: readNumber(record.integral, record.points, record.reward_points, record.rewardPoints),
    storeId: readId(record.store_id, record.storeId),
  };
}

export function normalizeRechargePlanList(payload: unknown): ListResponse<CompatibleRechargePlan> {
  return normalizeListPayload(payload, normalizeRechargePlan);
}

export function normalizeRechargeOrder(payload: unknown): CompatibleRechargeOrder {
  const record = asRecord(payload);
  const paymentIntent = asRecord(record.payment_intent ?? record.paymentIntent);

  return {
    ...record,
    id: readId(record.id, record.recharge_order_id, record.rechargeOrderId),
    rechargeOrderNo: readNullableString(record.recharge_order_no, record.rechargeOrderNo, record.order_no),
    paymentOrderNo: readNullableString(record.payment_order_no, record.paymentOrderNo),
    payableAmount: readNumber(record.payable_amount, record.payableAmount, record.pay_amount, record.payAmount),
    giftAmount: readNumber(record.gift_amount, record.giftAmount),
    status: readString(record.status, record.order_status) || 'UNKNOWN',
    paymentIntent: Object.keys(paymentIntent).length > 0 ? paymentIntent : null,
  };
}

export function normalizeRechargeOrderList(payload: unknown): RechargeOrderListResponse {
  return normalizeListPayload(payload, normalizeRechargeOrder);
}

export function normalizeBenefitRecord(payload: unknown): CompatibleBenefit {
  const record = asRecord(payload);
  const ruleSnapshot = asRecord(record.rule_snapshot ?? record.ruleSnapshot);
  const benefitType = readString(record.benefit_type, record.benefitType, record.type) || 'coupon';
  const cardName = readString(record.name, record.cardName, record.card_name, record.title) || 'Benefit';
  const freeTime = readNumber(
    record.freeTime,
    record.free_time,
    record.remaining_minutes,
    record.remainingMinutes,
    ruleSnapshot.free_time,
    ruleSnapshot.free_minutes,
    record.minutes,
    record.minute,
  );
  const endStr = formatDateTime(
    record.endStr ?? record.end_str ?? record.valid_until ?? record.validUntil ?? record.end ?? record.expire_at,
  );
  const memberCardId = readId(record.member_card_id, record.memberCardId, record.id);
  const storeName = readNullableString(record.store_name, record.storeName);
  const price = readNumber(record.price, record.face_value_amount, record.faceValueAmount, ruleSnapshot.price);
  const isNodeposit = readNumber(record.is_nodeposit, record.isNodeposit, ruleSnapshot.is_nodeposit);

  return {
    ...record,
    id: readId(record.id, record.member_benefit_id, record.memberBenefitId),
    benefitNo: readNullableString(record.benefit_no, record.benefitNo),
    memberCardId,
    member_card_id: memberCardId,
    benefitType,
    cardName,
    card_name: cardName,
    freeTime,
    free_time: freeTime,
    price,
    endStr,
    end_str: endStr,
    storeId: readId(record.store_id, record.storeId),
    storeName,
    store_name: storeName,
    status: readString(record.status) || 'ACTIVE',
    isNodeposit,
    is_nodeposit: isNodeposit,
  };
}

export function normalizeBenefitList(payload: unknown): BenefitListResponse {
  return normalizeListPayload(payload, normalizeBenefitRecord);
}

export function normalizeBenefitOrder(payload: unknown): CompatibleBenefitOrder {
  const record = asRecord(payload);

  return {
    ...record,
    id: readId(record.id),
    benefitOrderNo: readNullableString(record.benefit_order_no, record.benefitOrderNo, record.order_no),
    title: readString(record.title, record.name, record.subject, record.cardName) || 'Benefit Order',
    benefitType: readString(record.benefit_type, record.benefitType, record.type) || 'coupon',
    status: readString(record.status) || 'UNKNOWN',
    amount: readNumber(record.amount, record.payable_amount, record.payableAmount, record.pay_amount),
    createdAt: formatDateTime(record.created_at, record.create_time, record.createTime),
  };
}

export function normalizeBenefitOrderList(payload: unknown): BenefitOrderListResponse {
  return normalizeListPayload(payload, normalizeBenefitOrder);
}

export function normalizeThirdPartyCouponVerifyResult(payload: unknown): CompatibleThirdPartyCouponVerifyResult {
  const record = asRecord(payload);
  const benefitRecord = asRecord(record.benefit ?? record.member_benefit ?? record.memberCard ?? record.member_card);
  const benefit = Object.keys(benefitRecord).length > 0 ? normalizeBenefitRecord(benefitRecord) : null;
  const memberCardId = benefit?.memberCardId ?? readId(record.member_card_id, record.memberCardId, record.member_benefit_id);
  const applicableStoreIds = readArray(record.applicable_store_ids).map((item) => String(item));
  const applicableRoomTypeIds = readArray(record.applicable_room_type_ids).map((item) => String(item));
  const applicableBusinessTypes = readArray(record.applicable_business_types).map((item) => String(item).toUpperCase());
  const applicableDateRanges = readArray(record.applicable_date_ranges).map((item) => asRecord(item));
  const applicableTimeRanges = readArray(record.applicable_time_ranges).map((item) => asRecord(item));

  return {
    ...record,
    successful: readBoolean(record.successful, record.success, record.verified),
    status: readString(record.status) || 'UNKNOWN',
    channelType: readString(record.channel_type, record.channelType, record.platform_type, record.platformType),
    voucherCode: readString(record.voucher_code, record.voucherCode, record.code),
    verifyId: readNullableString(record.verify_id, record.verifyId),
    memberCardId,
    member_card_id: memberCardId,
    message: readNullableString(record.message, record.msg),
    benefit,
    title: readNullableString(record.title),
    amount: readNullableString(record.amount, record.consume_amount),
    support_reservation: readBoolean(record.support_reservation, true),
    applicable_store_ids: applicableStoreIds,
    applicable_room_type_ids: applicableRoomTypeIds,
    applicable_business_types: applicableBusinessTypes,
    applicable_date_ranges: applicableDateRanges,
    applicable_time_ranges: applicableTimeRanges,
    precheck_status: readNullableString(record.precheck_status, record.status),
    precheck_message: readNullableString(record.precheck_message, record.message),
    precheck_snapshot: asRecord(record.precheck_snapshot),
  };
}

export function normalizePointsAccount(payload: unknown): CompatiblePointsAccount {
  const record = asRecord(payload);
  const signInRecord = asRecord(record.sign_in ?? record.signIn);
  const points = readNumber(record.available_points, record.availablePoints, record.points, record.integral);

  return {
    ...record,
    accountId: readId(record.id, record.account_id, record.accountId),
    integral: points,
    points,
    availablePoints: points,
    frozenPoints: readNumber(record.frozen_points, record.frozenPoints),
    totalEarnedPoints: readNumber(record.total_earned_points, record.totalEarnedPoints),
    totalSpentPoints: readNumber(record.total_spent_points, record.totalSpentPoints),
    signInStreakDays: readNumber(record.sign_in_streak_days, record.signInStreakDays, signInRecord.streak_days),
  };
}

export function normalizePointsTransaction(payload: unknown): CompatiblePointsTransaction {
  const record = asRecord(payload);
  const createTime = formatDateTime(record.created_at, record.create_time, record.createTime, record.occurred_at);

  return {
    ...record,
    id: readId(record.id),
    transactionNo: readNullableString(record.transaction_no, record.transactionNo),
    points: readNumber(record.points, record.amount, record.integral),
    direction: readString(record.direction) || 'UNKNOWN',
    transactionType: readString(record.transaction_type, record.transactionType, record.type) || 'UNKNOWN',
    remark: readNullableString(record.remark, record.description),
    createTime,
  };
}

export function normalizePointsTransactionList(payload: unknown): PointsTransactionListResponse {
  return normalizeListPayload(payload, normalizePointsTransaction);
}

export function normalizeSignInResult(payload: unknown): CompatibleSignInResult {
  const record = asRecord(payload);
  const integral = readNumber(record.points_awarded, record.pointsAwarded, record.reward_points, record.integral);

  return {
    ...record,
    id: readId(record.id),
    signDate: readNullableString(record.sign_date, record.signDate),
    streakDays: readNumber(record.streak_days, record.streakDays),
    integral,
    pointsAwarded: integral,
    alreadySignedIn: readBoolean(record.already_signed_in, record.alreadySignedIn),
  };
}

export function adaptLegacyWechatLoginPayload(payload: UnknownRecord): WechatLoginRequest {
  return {
    code: readString(payload.code),
    recommend_user_id: readId(payload.recommend_user_id, payload.recommend) ?? undefined,
    avatar_url: readNullableString(payload.avatar_url, payload.avatarUrl, payload.headimg) ?? undefined,
    nickname: readNullableString(payload.nickname, payload.nickName) ?? undefined,
  };
}

export function adaptLegacyBindMobilePayload(payload: UnknownRecord): BindMobileRequest {
  return {
    code: readString(payload.code),
    encrypted_data: readNullableString(payload.encrypted_data, payload.encryptedData) ?? undefined,
    iv: readNullableString(payload.iv) ?? undefined,
    recommend_user_id: readId(payload.recommend_user_id, payload.recommend) ?? undefined,
  };
}

export function adaptLegacyProfileUpdatePayload(payload: UnknownRecord): ProfileUpdateRequest {
  return {
    nickname: readNullableString(payload.nickname, payload.nickName) ?? undefined,
    avatar_url: readNullableString(payload.avatar_url, payload.avatarUrl, payload.avatar, payload.headimg) ?? undefined,
    avatar_path: readNullableString(payload.avatar_path, payload.avatarPath, payload.headimg) ?? undefined,
    gender: readStringOrNumber(payload.gender),
  };
}

export function adaptLegacyRechargeOrderPayload(payload: UnknownRecord): RechargeOrderRequest {
  return {
    plan_id: readId(payload.plan_id, payload.planId, payload.recharge_id, payload.recharge_plan_id) ?? undefined,
    store_id: readId(payload.store_id, payload.storeId, payload.id) ?? undefined,
    recharge_plan_id: readId(payload.recharge_plan_id, payload.rechargePlanId, payload.recharge_id) ?? undefined,
  };
}

export function adaptLegacyBenefitClaimPayload(payload: UnknownRecord): BenefitClaimRequest {
  return {
    template_id: readId(payload.template_id, payload.templateId, payload.card_id) ?? undefined,
    template_no: readNullableString(payload.template_no, payload.templateNo) ?? undefined,
    store_id: readId(payload.store_id, payload.storeId, payload.id) ?? undefined,
    claim_code: readNullableString(payload.claim_code, payload.claimCode, payload.qr_code, payload.qrCode) ?? undefined,
    benefit_type: readNullableString(payload.benefit_type, payload.benefitType, payload.type) ?? undefined,
  };
}

export function adaptLegacyThirdPartyCouponVerifyPayload(payload: UnknownRecord): ThirdPartyCouponVerifyRequest {
  return {
    voucher_code: readString(payload.voucher_code, payload.voucherCode, payload.code),
    store_id: readId(payload.store_id, payload.storeId, payload.id) ?? undefined,
    platform_id: readId(payload.platform_id, payload.platformId, payload.carport_id, payload.carportId) ?? undefined,
    request_no: readNullableString(payload.request_no, payload.requestNo) ?? undefined,
    channel_type: readNullableString(payload.channel_type, payload.channelType, payload.platform_type, payload.platformType) ?? undefined,
  };
}
