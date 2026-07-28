import {
  adaptLegacyBenefitClaimPayload,
  adaptLegacyThirdPartyCouponVerifyPayload,
  normalizeBenefitList,
  normalizeBenefitOrderList,
  normalizeBenefitRecord,
  normalizeThirdPartyCouponVerifyResult,
} from './compat/memberCompat';
import { http, type RequestOptions } from './http';

export interface BenefitListParams {
  benefit_type?: string;
  status?: string;
  page?: number;
  page_size?: number;
  store_id?: string | number;
}

export interface BenefitClaimPayload {
  template_id?: string | number;
  template_no?: string;
  store_id?: string | number;
  claim_code?: string;
  benefit_type?: string;
}

export interface LegacyBenefitClaimPayload {
  card_id?: string | number;
  qr_code?: string;
  store_id?: string | number;
  type?: string;
}

export interface BenefitOrderListParams {
  page?: number;
  page_size?: number;
  status?: string;
  benefit_type?: string;
}

export interface ThirdPartyCouponVerifyPayload {
  voucher_code: string;
  store_id?: string | number;
  platform_id?: string | number;
  request_no?: string;
  channel_type?: string;
}

export interface ThirdPartyCouponConsumePayload extends ThirdPartyCouponVerifyPayload {
  verify_id?: string;
  room_id?: string | number;
  start_at?: string;
  end_at?: string;
  reservation_context?: Record<string, unknown>;
  idempotency_key?: string;
}

export interface LegacyThirdPartyCouponVerifyPayload {
  code: string;
  id?: string | number;
  carport_id?: string | number;
  requestNo?: string;
  channelType?: string;
}

export const benefitApi = {
  listBenefits(params: BenefitListParams = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/benefits', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeBenefitList);
  },

  listMemberCards(params: Omit<BenefitListParams, 'benefit_type'> = {}, options: RequestOptions = {}) {
    return this.listBenefits(
      {
        ...params,
        benefit_type: 'member_card',
      },
      options,
    );
  },

  listCoupons(params: Omit<BenefitListParams, 'benefit_type'> = {}, options: RequestOptions = {}) {
    return this.listBenefits(
      {
        ...params,
        benefit_type: 'coupon',
      },
      options,
    );
  },

  claimBenefit(
    payload: BenefitClaimPayload | LegacyBenefitClaimPayload,
    options: RequestOptions = {},
  ) {
    return http
      .post<unknown>('/benefits/claim', adaptLegacyBenefitClaimPayload(payload as unknown as Record<string, unknown>), options)
      .then(normalizeBenefitRecord);
  },

  listBenefitOrders(params: BenefitOrderListParams = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/benefit-orders', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeBenefitOrderList);
  },

  verifyThirdPartyCoupon(
    payload: ThirdPartyCouponVerifyPayload | LegacyThirdPartyCouponVerifyPayload,
    options: RequestOptions = {},
  ) {
    const normalizedPayload = adaptLegacyThirdPartyCouponVerifyPayload(payload as unknown as Record<string, unknown>);

    return http
      .post<unknown>(
        '/third-party-coupons/verify',
        normalizedPayload,
        {
          ...options,
          idempotencyKey: options.idempotencyKey || normalizedPayload.request_no || normalizedPayload.voucher_code,
        },
      )
      .then(normalizeThirdPartyCouponVerifyResult);
  },

  precheckThirdPartyCoupon(
    payload: ThirdPartyCouponVerifyPayload | LegacyThirdPartyCouponVerifyPayload,
    options: RequestOptions = {},
  ) {
    const normalizedPayload = adaptLegacyThirdPartyCouponVerifyPayload(payload as unknown as Record<string, unknown>);

    return http
      .post<unknown>(
        '/third-party-coupons/precheck',
        normalizedPayload,
        {
          ...options,
          idempotencyKey: options.idempotencyKey || normalizedPayload.request_no || normalizedPayload.voucher_code,
        },
      )
      .then(normalizeThirdPartyCouponVerifyResult);
  },

  consumeThirdPartyCouponForReservation(
    payload: ThirdPartyCouponConsumePayload,
    options: RequestOptions = {},
  ) {
    return http.post<unknown>(
      '/third-party-coupons/consume-for-reservation',
      payload,
      {
        ...options,
        idempotencyKey: options.idempotencyKey || payload.idempotency_key || payload.request_no || payload.voucher_code,
      },
    );
  },
};

export default benefitApi;
