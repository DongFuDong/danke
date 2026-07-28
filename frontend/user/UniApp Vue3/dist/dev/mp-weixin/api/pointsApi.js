"use strict";
const api_compat_memberCompat = require("./compat/memberCompat.js");
const api_http = require("./http.js");
const pointsApi = {
  getPointsAccount(options = {}) {
    return api_http.http.get("/points", options).then(api_compat_memberCompat.normalizePointsAccount);
  },
  listPointsTransactions(params = {}, options = {}) {
    return api_http.http.get("/points/transactions", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizePointsTransactionList);
  },
  signIn(payload = {}, options = {}) {
    return api_http.http.post("/sign-in", payload, {
      ...options,
      idempotencyKey: options.idempotencyKey || payload.occurred_at || "user-sign-in"
    }).then(api_compat_memberCompat.normalizeSignInResult);
  }
};
exports.pointsApi = pointsApi;
