"use strict";
const api_http = require("../api/http.js");
const stores_index = require("../stores/index.js");
const utils_runtimeConfig = require("./runtimeConfig.js");
const stores_auth = require("../stores/auth.js");
const stores_storeContext = require("../stores/storeContext.js");
function getRuntime() {
  return globalThis.uni;
}
function buildTelemetryContext(extra = {}) {
  var _a;
  const config = utils_runtimeConfig.readRuntimeConfig();
  const authStore = stores_auth.useAuthStore(stores_index.pinia);
  const storeContextStore = stores_storeContext.useStoreContextStore(stores_index.pinia);
  const session = api_http.readUserSession();
  const latestRequest = api_http.readUserApiDiagnostics()[0];
  return {
    userId: ((_a = authStore.profile) == null ? void 0 : _a.id) ?? session.userId ?? session.user_id ?? "",
    sessionId: session.sessionId ?? session.session_id ?? "",
    traceId: (latestRequest == null ? void 0 : latestRequest.traceId) || "",
    pageRoute: extra.pageRoute || "",
    appVersion: config.appVersion,
    apiVersion: config.apiVersion,
    env: config.appEnv,
    storeId: extra.storeId || storeContextStore.currentStoreId || "",
    reservationNo: extra.reservationNo || "",
    orderNo: extra.orderNo || "",
    ...extra
  };
}
function trackEvent(event, payload = {}) {
  var _a, _b;
  const config = utils_runtimeConfig.readRuntimeConfig();
  const context = buildTelemetryContext(payload);
  const record = {
    event,
    payload: context,
    timestamp: (/* @__PURE__ */ new Date()).toISOString()
  };
  if (!config.analyticsEnabled) {
    if (config.appEnv !== "production") {
      console.info("[user-telemetry]", record);
    }
    return;
  }
  (_b = (_a = getRuntime()) == null ? void 0 : _a.reportAnalytics) == null ? void 0 : _b.call(_a, event, context);
}
exports.trackEvent = trackEvent;
