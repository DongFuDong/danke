"use strict";
const api_http = require("./http.js");
function normalizeRecord(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {};
  }
  return payload;
}
const statisticApi = {
  getIndexTotals(payload = {}, options = {}) {
    return api_http.http.post("/api/company/index", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  },
  reportDaily(payload, options = {}) {
    return api_http.http.post("/api/financial/reportDaily", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  },
  reportDailyDetailSummary(payload, options = {}) {
    return api_http.http.post("/api/financial/reportDailyDetailSummary", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  },
  reportDailyDetailRoomSummary(payload, options = {}) {
    return api_http.http.post("/api/financial/reportDailyDetailRoomSummary", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  }
};
exports.statisticApi = statisticApi;
