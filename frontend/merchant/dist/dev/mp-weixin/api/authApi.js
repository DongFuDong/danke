"use strict";
const api_http = require("./http.js");
const authApi = {
  getAccountOptions(query = {}, options = {}) {
    return api_http.http.get("/auth/account-options", {
      ...options,
      query: {
        ...query,
        ...options.query
      }
    });
  },
  login(payload, options = {}) {
    return api_http.http.post("/auth/login", payload, options).then((context) => {
      var _a, _b;
      const session = context.session || {};
      const loginResult = context.login_result || {};
      const token = String(
        session.accessToken || session.access_token || session.token || context.token || context.access_token || loginResult.access_token || loginResult.token || ""
      );
      const sessionId = String(
        session.sessionId || session.session_id || context.session_id || loginResult.session_id || loginResult.sessionId || ""
      );
      const currentStoreId = context.currentStoreId ?? context.current_store_id ?? ((_a = context.currentStore) == null ? void 0 : _a.storeId) ?? ((_b = context.current_store) == null ? void 0 : _b.store_id) ?? loginResult.current_store_id ?? loginResult.currentStoreId ?? null;
      api_http.saveMerchantSession({
        token,
        sessionId,
        current_store_id: currentStoreId
      });
      return context;
    });
  },
  loginLegacy(payload, options = {}) {
    return api_http.http.post("/api/index/storeLogin", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((response) => {
      const data = response.data || response;
      api_http.saveMerchantSession({
        token: String(data.token || response.token || "")
      });
      return response;
    });
  },
  authLoginByStoreAuthcode(storeAuthcode, options = {}) {
    api_http.saveMerchantSession({
      token: storeAuthcode,
      storeAuthcode
    });
    return api_http.http.post("/me/context", {}, options).then((context) => {
      var _a, _b;
      const session = context.session || {};
      api_http.saveMerchantSession({
        token: String(session.accessToken || session.access_token || session.token || storeAuthcode || ""),
        sessionId: String(session.sessionId || session.session_id || ""),
        current_store_id: context.currentStoreId ?? context.current_store_id ?? ((_a = context.currentStore) == null ? void 0 : _a.storeId) ?? ((_b = context.current_store) == null ? void 0 : _b.store_id) ?? null,
        storeAuthcode
      });
      return context;
    });
  },
  logout(options = {}) {
    return api_http.http.post("/auth/logout", {}, options).finally(() => {
      api_http.clearMerchantSession();
    });
  }
};
exports.authApi = authApi;
