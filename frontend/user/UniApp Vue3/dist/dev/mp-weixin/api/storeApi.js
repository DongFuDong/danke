"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const storeApi = {
  list(query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyStoreListQuery(query),
      ...options.query || {}
    };
    return api_http.http.get("/stores", {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeStoreList);
  },
  detail(storeId, options = {}) {
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}`, options).then(api_compat_storeRoomCompat.normalizeStore);
  },
  validateBusinessHours(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyBusinessHourValidationQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/business-hours/validate`, {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeBusinessHoursValidation);
  }
};
exports.storeApi = storeApi;
