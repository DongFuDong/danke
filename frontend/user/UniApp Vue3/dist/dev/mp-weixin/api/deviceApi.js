"use strict";
const api_http = require("./http.js");
function normalizeDeviceList(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const items = Array.isArray(record.items) ? record.items : [];
  return {
    items,
    meta: typeof record.meta === "object" && record.meta !== null ? record.meta : {}
  };
}
const deviceApi = {
  listRoomDevices(roomId, query = {}, options = {}) {
    return api_http.http.get(`/devices/rooms/${encodeURIComponent(String(roomId))}`, {
      ...options,
      query: {
        room_id: roomId,
        carport_id: roomId,
        store_id: query.store_id,
        ...query,
        ...options.query
      }
    }).then(normalizeDeviceList);
  },
  switchDevice(payload, options = {}) {
    return api_http.http.post("/devices/switch", payload, options);
  }
};
exports.deviceApi = deviceApi;
