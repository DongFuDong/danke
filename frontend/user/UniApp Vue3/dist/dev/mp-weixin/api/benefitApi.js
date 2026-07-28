"use strict";
const api_compat_memberCompat = require("./compat/memberCompat.js");
const api_http = require("./http.js");
const benefitApi = {
  listBenefits(params = {}, options = {}) {
    return api_http.http.get("/benefits", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizeBenefitList);
  },
  listMemberCards(params = {}, options = {}) {
    return this.listBenefits(
      {
        ...params,
        benefit_type: "member_card"
      },
      options
    );
  },
  listCoupons(params = {}, options = {}) {
    return this.listBenefits(
      {
        ...params,
        benefit_type: "coupon"
      },
      options
    );
  },
  claimBenefit(payload, options = {}) {
    return api_http.http.post("/benefits/claim", api_compat_memberCompat.adaptLegacyBenefitClaimPayload(payload), options).then(api_compat_memberCompat.normalizeBenefitRecord);
  },
  listBenefitOrders(params = {}, options = {}) {
    return api_http.http.get("/benefit-orders", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizeBenefitOrderList);
  },
  verifyThirdPartyCoupon(payload, options = {}) {
    const normalizedPayload = api_compat_memberCompat.adaptLegacyThirdPartyCouponVerifyPayload(payload);
    return api_http.http.post(
      "/third-party-coupons/verify",
      normalizedPayload,
      {
        ...options,
        idempotencyKey: options.idempotencyKey || normalizedPayload.request_no || normalizedPayload.voucher_code
      }
    ).then(api_compat_memberCompat.normalizeThirdPartyCouponVerifyResult);
  }
};
exports.benefitApi = benefitApi;
