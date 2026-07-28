"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const roomApi = {
  list(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyRoomQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/rooms`, {
      ...options,
      storeId,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeRoomList);
  },
  board(storeId, query = {}, options = {}) {
    return roomApi.list(storeId, query, options);
  },
  detail(roomId, options = {}) {
    return api_http.http.get(`/rooms/${encodeURIComponent(String(roomId))}`, options).then(api_compat_storeRoomCompat.normalizeRoom);
  },
  update(roomId, payload, options = {}) {
    return api_http.http.patch(`/rooms/${encodeURIComponent(String(roomId))}`, api_compat_storeRoomCompat.adaptLegacyRoomPayload(payload), options).then(api_compat_storeRoomCompat.normalizeRoom);
  },
  categories(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyRoomQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, {
      ...options,
      storeId,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeRoomCategoryList);
  },
  createCategory(storeId, payload, options = {}) {
    return api_http.http.post(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, api_compat_storeRoomCompat.adaptLegacyRoomCategoryPayload(payload), {
      ...options,
      storeId
    }).then(api_compat_storeRoomCompat.normalizeRoomCategory);
  },
  updateCategory(categoryId, payload, options = {}) {
    return api_http.http.patch(`/room-categories/${encodeURIComponent(String(categoryId))}`, api_compat_storeRoomCompat.adaptLegacyRoomCategoryPayload(payload), options).then(api_compat_storeRoomCompat.normalizeRoomCategory);
  }
};
exports.roomApi = roomApi;
