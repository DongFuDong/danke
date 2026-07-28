"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const storeApi = {
  current(options = {}) {
    return api_http.http.get("/current-store", options).then(api_compat_storeRoomCompat.normalizeStore);
  },
  list(query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyStoreQuery(query),
      ...options.query || {}
    };
    return api_http.http.get("/stores", {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeStoreList);
  },
  dashboard(storeId, options = {}) {
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/dashboard`, {
      ...options,
      storeId
    }).then(api_compat_storeRoomCompat.normalizeDashboard);
  },
  detail(storeId, options = {}) {
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}`, {
      ...options,
      storeId
    }).then(api_compat_storeRoomCompat.normalizeStore);
  },
  update(storeId, payload, options = {}) {
    return api_http.http.patch(`/stores/${encodeURIComponent(String(storeId))}`, api_compat_storeRoomCompat.adaptLegacyStorePayload(payload), {
      ...options,
      storeId
    }).then(api_compat_storeRoomCompat.normalizeStore);
  },
  media(storeId, options = {}) {
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/media`, {
      ...options,
      storeId
    });
  },
  updateMedia(storeId, payload, options = {}) {
    return api_http.http.put(`/stores/${encodeURIComponent(String(storeId))}/media`, payload, {
      ...options,
      storeId
    });
  },
  businessHours(storeId, options = {}) {
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/business-hours`, {
      ...options,
      storeId
    });
  },
  updateBusinessHours(storeId, payload, options = {}) {
    return api_http.http.put(`/stores/${encodeURIComponent(String(storeId))}/business-hours`, payload, {
      ...options,
      storeId
    });
  },
  validateBusinessHours(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyBusinessHourValidationQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/business-hours/validate`, {
      ...options,
      storeId,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeBusinessHoursValidation);
  }
};
exports.storeApi = storeApi;
