"use strict";
const api_http = require("./http.js");
function normalizeListPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const items = Array.isArray(record.items) ? record.items : Array.isArray(record.list) ? record.list : Array.isArray(record.data) ? record.data : [];
  const meta = typeof record.meta === "object" && record.meta !== null ? record.meta : {};
  return {
    items,
    meta
  };
}
const walletApi = {
  getWalletSummary(query = {}, options = {}) {
    return api_http.http.get("/finance/wallet-summary", {
      ...options,
      query: {
        ...query,
        ...options.query
      }
    });
  },
  listLedger(query = {}, options = {}) {
    return api_http.http.get("/finance/ledger", {
      ...options,
      query: {
        ...query,
        ...options.query
      }
    }).then((payload) => normalizeListPayload(payload));
  },
  listWithdrawRequests(query = {}, options = {}) {
    return api_http.http.get("/finance/withdraw-requests", {
      ...options,
      query: {
        ...query,
        ...options.query
      }
    }).then((payload) => normalizeListPayload(payload));
  },
  createWithdrawRequest(payload, options = {}) {
    return api_http.http.post("/withdraw-requests", payload, options);
  }
};
exports.walletApi = walletApi;
