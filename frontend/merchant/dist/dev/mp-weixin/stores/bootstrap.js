"use strict";
const api_http = require("../api/http.js");
const utils_merchantEnv = require("../utils/merchantEnv.js");
const utils_merchantMocks = require("../utils/merchantMocks.js");
const utils_merchantRoutes = require("../utils/merchantRoutes.js");
const utils_navigation = require("../utils/navigation.js");
const stores_merchantSession = require("./merchantSession.js");
const stores_storeContext = require("./storeContext.js");
function syncStoreContext(pinia) {
  const sessionStore = stores_merchantSession.useMerchantSessionStore(pinia);
  const storeContextStore = stores_storeContext.useMerchantStoreContextStore(pinia);
  storeContextStore.setVisibleStores(sessionStore.visibleStores);
  storeContextStore.setCurrentStore(sessionStore.currentStore);
}
async function bootstrapMerchantApp(pinia) {
  var _a;
  const sessionStore = stores_merchantSession.useMerchantSessionStore(pinia);
  const storeContextStore = stores_storeContext.useMerchantStoreContextStore(pinia);
  sessionStore.hydrate();
  storeContextStore.hydrate();
  if (sessionStore.visibleStores.length > 0) {
    storeContextStore.setVisibleStores(sessionStore.visibleStores);
  }
  if (sessionStore.currentStore) {
    storeContextStore.setCurrentStore(sessionStore.currentStore);
  }
  api_http.configureMerchantApiRuntime({
    baseURL: "http://127.0.0.1:8080/api/merchant",
    debug: String("true").toLowerCase() === "true"
  });
  api_http.configureMerchantApiHooks({
    onTokenExpired: () => {
      sessionStore.logout();
      storeContextStore.clear();
      utils_navigation.showToast("登录已失效，请重新登录");
      utils_navigation.relaunch(utils_merchantRoutes.MERCHANT_APP_ROUTES.login);
    },
    onStoreClosed: () => {
      utils_navigation.showToast("当前门店暂不可用");
    },
    onRoomUnavailable: () => {
      utils_navigation.showToast("当前房间暂不可操作");
    },
    onPriceRuleMissing: () => {
      utils_navigation.showToast("当前门店尚未配置价格规则");
    }
  });
  if (!sessionStore.isLoggedIn) {
    return;
  }
  try {
    await sessionStore.refreshContext();
    syncStoreContext(pinia);
  } catch (error) {
    if (utils_merchantEnv.canUseMerchantAuthMock() && ((_a = sessionStore.session) == null ? void 0 : _a.token) === "mock-merchant-token") {
      sessionStore.applyContext(utils_merchantMocks.createMockMerchantContext(sessionStore.session.accountName || "demo"));
      syncStoreContext(pinia);
      return;
    }
    const apiError = error;
    utils_navigation.showToast(api_http.getApiErrorMessage(apiError, "商户上下文刷新失败"));
  }
}
exports.bootstrapMerchantApp = bootstrapMerchantApp;
