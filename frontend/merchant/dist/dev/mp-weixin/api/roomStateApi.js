"use strict";
const api_compat_storeRoomCompat = require("./compat/storeRoomCompat.js");
const api_http = require("./http.js");
function transition(roomId, payload, options = {}) {
  return api_http.http.post(`/rooms/${encodeURIComponent(String(roomId))}/state-transitions`, payload, options).then(api_compat_storeRoomCompat.normalizeRoom);
}
const roomStateApi = {
  transition,
  lock(roomId, remark, options = {}) {
    return transition(roomId, { action: "lock_room", remark }, options);
  },
  unlock(roomId, remark, options = {}) {
    return transition(roomId, { action: "unlock_room", remark }, options);
  },
  markMaintenance(roomId, remark, options = {}) {
    return transition(roomId, { action: "mark_maintenance", remark }, options);
  },
  resume(roomId, remark, options = {}) {
    return transition(roomId, { action: "resume_room", remark }, options);
  },
  queueCleaning(roomId, remark, options = {}) {
    return transition(roomId, { action: "queue_cleaning", remark }, options);
  },
  startCleaning(roomId, remark, options = {}) {
    return transition(roomId, { action: "start_cleaning", remark }, options);
  },
  finishCleaning(roomId, remark, options = {}) {
    return transition(roomId, { action: "finish_cleaning", remark }, options);
  }
};
exports.roomStateApi = roomStateApi;
