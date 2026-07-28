"use strict";
const api_compat_memberCompat = require("./compat/memberCompat.js");
const api_http = require("./http.js");
const walletApi = {
  getWalletSummary(options = {}) {
    return api_http.http.get("/wallets", options).then(api_compat_memberCompat.normalizeWalletSummary);
  },
  listWalletTransactions(params = {}, options = {}) {
    return api_http.http.get("/wallet/transactions", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizeWalletTransactionList);
  },
  listRechargePlans(params = {}, options = {}) {
    return api_http.http.get("/recharge-plans", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizeRechargePlanList);
  },
  createRechargeOrder(payload, options = {}) {
    return api_http.http.post("/recharge-orders", api_compat_memberCompat.adaptLegacyRechargeOrderPayload(payload), options).then(api_compat_memberCompat.normalizeRechargeOrder);
  },
  listRechargeOrders(params = {}, options = {}) {
    return api_http.http.get("/recharge-orders", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(api_compat_memberCompat.normalizeRechargeOrderList);
  }
};
exports.walletApi = walletApi;
