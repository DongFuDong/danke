"use strict";
const api_http = require("./http.js");
function normalizeListPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: []
    };
  }
  const record = payload;
  const items = Array.isArray(record.items) ? record.items : Array.isArray(record.list) ? record.list : Array.isArray(record.data) ? record.data : [];
  return {
    items
  };
}
const cleaningApi = {
  listTasks(payload, options = {}) {
    return api_http.http.post("/api/v1/Cleaning/index", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListPayload(result.data ?? result));
  },
  getTaskDetail(payload, options = {}) {
    return api_http.http.post("/api/alliance/getCleanIngDetails", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListPayload(result.data ?? result));
  },
  startTask(payload, options = {}) {
    return api_http.http.post("/api/v1/Cleaning/startCleaning", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  finishTask(payload, options = {}) {
    return api_http.http.post("/api/v1/Cleaning/finishCleaning", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  updateStatus(payload, options = {}) {
    return api_http.http.post("/api/v1/Cleaning/editStatus", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  turnDevice(payload, options = {}) {
    return api_http.http.post("/api/v1/Cleaning/turnDevice", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  }
};
exports.cleaningApi = cleaningApi;
