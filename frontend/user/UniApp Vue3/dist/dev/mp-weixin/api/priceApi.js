"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const priceApi = {
  listPackagePlans(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...query,
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/package-price-plans`, {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizePackagePricePlanList);
  },
  preview(roomId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyPricePreviewQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/rooms/${encodeURIComponent(String(roomId))}/price-preview`, {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizePriceRule);
  }
};
exports.priceApi = priceApi;
