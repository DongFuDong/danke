"use strict";
const api_compat_orderCompat = require("./compat/orderCompat.js");
const api_roomApi = require("./roomApi.js");
const api_storeApi = require("./storeApi.js");
function normalizeBoardItem(item) {
  return api_compat_orderCompat.attachLegacyMerchantBoardRoomCompat(item);
}
function normalizeBoardPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      stat: {}
    };
  }
  const record = payload;
  const items = Array.isArray(record.items) ? record.items : [];
  const stat = typeof record.stat === "object" && record.stat !== null ? record.stat : {};
  return {
    items: items.map((item) => normalizeBoardItem(item)),
    stat
  };
}
const boardApi = {
  dashboard(storeId, options = {}) {
    return api_storeApi.storeApi.dashboard(storeId, options);
  },
  rooms(storeId, query = {}, options = {}) {
    return api_roomApi.roomApi.list(storeId, query, options).then((payload) => normalizeBoardPayload({
      items: payload.items,
      stat: {}
    }));
  },
  refresh(storeId, query = {}, options = {}) {
    return boardApi.rooms(storeId, query, options);
  }
};
exports.boardApi = boardApi;
