"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
const roomApi = {
  list(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyRoomListQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/rooms`, {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeRoomList);
  },
  categories(storeId, query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_storeRoomCompat.adaptLegacyRoomListQuery(query),
      ...options.query || {}
    };
    return api_http.http.get(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, {
      ...options,
      query: normalizedQuery
    }).then(api_compat_storeRoomCompat.normalizeRoomCategoryList);
  },
  detail(roomId, options = {}) {
    return api_http.http.get(`/rooms/${encodeURIComponent(String(roomId))}`, options).then(api_compat_storeRoomCompat.normalizeRoom);
  },
  reservationSlots(roomId, query = {}, options = {}) {
    const normalizedQuery = {
      ...query,
      ...options.query || {}
    };
    return api_http.http.get(`/rooms/${encodeURIComponent(String(roomId))}/reservation-slots`, {
      ...options,
      query: normalizedQuery
    });
  }
};
exports.roomApi = roomApi;
