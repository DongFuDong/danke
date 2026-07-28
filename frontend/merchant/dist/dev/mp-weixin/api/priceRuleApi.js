"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const priceRuleApi = {
  listSegmentRules(categoryId, options = {}) {
    return api_http.http.get(`/room-categories/${encodeURIComponent(String(categoryId))}/segment-price-rules`, options).then(api_compat_storeRoomCompat.normalizePriceRule);
  },
  updateSegmentRules(categoryId, payload, options = {}) {
    return api_http.http.put(`/room-categories/${encodeURIComponent(String(categoryId))}/segment-price-rules`, api_compat_storeRoomCompat.adaptLegacyPriceRulePayload(payload), options).then(api_compat_storeRoomCompat.normalizePriceRule);
  },
  listPackagePricePlans(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...query,
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/package-price-plans`, {
      ...options,
      storeId,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizePackagePricePlanList);
  },
  updatePackagePricePlans(storeId, payload, options = {}) {
    return api_http.http.put(`/stores/${encodeURIComponent(String(storeId))}/package-price-plans`, payload, {
      ...options,
      storeId
    });
  }
};
exports.priceRuleApi = priceRuleApi;
