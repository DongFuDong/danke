"use strict";
const api_http = require("../api/http.js");
const utils_grayRelease = require("../utils/grayRelease.js");
const utils_runtimeConfig = require("../utils/runtimeConfig.js");
const utils_navigation = require("../utils/navigation.js");
const stores_auth = require("./auth.js");
const stores_bookingDraft = require("./bookingDraft.js");
const stores_location = require("./location.js");
const stores_memberAsset = require("./memberAsset.js");
const stores_orderQuery = require("./orderQuery.js");
const stores_paymentDraft = require("./paymentDraft.js");
const stores_storeContext = require("./storeContext.js");
function readDebugFlag() {
  return true;
}
async function bootstrapUserApp(pinia) {
  const authStore = stores_auth.useAuthStore(pinia);
  const locationStore = stores_location.useLocationStore(pinia);
  const storeContextStore = stores_storeContext.useStoreContextStore(pinia);
  const bookingDraftStore = stores_bookingDraft.useBookingDraftStore(pinia);
  const paymentDraftStore = stores_paymentDraft.usePaymentDraftStore(pinia);
  const orderQueryStore = stores_orderQuery.useOrderQueryStore(pinia);
  const memberAssetStore = stores_memberAsset.useMemberAssetStore(pinia);
  authStore.hydrate();
  locationStore.hydrate();
  storeContextStore.hydrate();
  bookingDraftStore.hydrate();
  paymentDraftStore.hydrate();
  orderQueryStore.hydrate();
  memberAssetStore.applyProfile(authStore.profile);
  if (!storeContextStore.currentCityName && locationStore.cityName) {
    storeContextStore.setCurrentCity({
      cityCode: locationStore.cityCode,
      cityName: locationStore.cityName
    });
  }
  await utils_runtimeConfig.loadRuntimeConfig();
  const runtimeConfig = utils_runtimeConfig.readRuntimeConfig();
  api_http.configureUserApiRuntime({
    baseURL: "http://127.0.0.1:8080/api/user",
    debug: readDebugFlag()
  });
  api_http.configureUserApiHooks({
    onTokenExpired: () => {
      authStore.logout();
      utils_navigation.showToast("登录已失效，请重新登录。");
      utils_navigation.relaunch("/pages/auth/login");
    },
    onRequiresBindMobile: () => {
      authStore.requiresBindMobile = true;
      utils_navigation.showToast("请先绑定手机号。");
      utils_navigation.relaunch("/pages/auth/login?mode=bind-mobile");
    },
    onLoginFailure: (error) => {
      utils_navigation.showToast(api_http.getApiErrorMessage(error, "登录失败"));
    },
    onStoreClosed: () => {
      utils_navigation.showToast("当前门店暂不可用。");
    },
    onRoomUnavailable: () => {
      utils_navigation.showToast("当前房间暂不可预约。");
    },
    onPriceRuleMissing: () => {
      utils_navigation.showToast("价格规则尚未配置。");
    },
    onNetworkError: (error) => {
      utils_navigation.showToast(api_http.getApiErrorMessage(error, "网络异常，请稍后重试。"));
    }
  });
  if (runtimeConfig.grayRelease.enabled) {
    void utils_grayRelease.applyGrayGuard();
  }
}
exports.bootstrapUserApp = bootstrapUserApp;
