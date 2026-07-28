"use strict";
const common_vendor = require("../../common/vendor.js");
const api_authApi = require("../../api/authApi.js");
const api_http = require("../../api/http.js");
require("../../stores/index.js");
const utils_merchantEnv = require("../../utils/merchantEnv.js");
const utils_merchantMocks = require("../../utils/merchantMocks.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  MerchantPageShell();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "login",
  setup(__props) {
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const storeContextStore = stores_storeContext.useMerchantStoreContextStore();
    const form = common_vendor.reactive({
      account: "test_owner_17",
      password: "Test@123456"
    });
    const submitting = common_vendor.ref(false);
    const passwordVisible = common_vendor.ref(false);
    const errorMessage = common_vendor.ref("");
    const networkHint = common_vendor.ref("");
    const canSubmit = common_vendor.computed(() => Boolean(form.account.trim() && form.password.trim() && !submitting.value));
    const currentStoreName = common_vendor.computed(() => {
      var _a, _b;
      return ((_a = sessionStore.currentStore) == null ? void 0 : _a.storeName) || ((_b = sessionStore.currentStore) == null ? void 0 : _b.store_name) || "未选择门店";
    });
    const currentRoleLabel = common_vendor.computed(() => {
      const role = sessionStore.currentRole;
      const labels = {
        franchisee: "店主/加盟商",
        manager: "店长",
        staff: "员工",
        cleaner: "保洁"
      };
      return labels[role] || "商户";
    });
    const statusText = common_vendor.computed(
      () => {
        var _a;
        return sessionStore.isLoggedIn ? `当前已登录：${((_a = sessionStore.session) == null ? void 0 : _a.accountName) || currentRoleLabel.value}，当前门店：${currentStoreName.value}` : "请输入商户账号和密码，登录后进入工作台处理门店运营。";
      }
    );
    const helperText = common_vendor.computed(
      () => utils_merchantEnv.canUseMerchantAuthMock() ? "联调环境可使用测试账号：test_owner_17 / test_manager_17 / test_cleaner_17，密码 Test@123456。" : "请使用已开通的商户账号登录。"
    );
    function syncContext(context) {
      sessionStore.applyContext(context);
      storeContextStore.setVisibleStores(sessionStore.visibleStores);
      storeContextStore.setCurrentStore(sessionStore.currentStore);
    }
    function resetFeedback() {
      errorMessage.value = "";
      networkHint.value = "";
    }
    function shouldFallbackToLegacy(error) {
      if (!(error instanceof api_http.ApiError)) {
        return false;
      }
      return error.kind === "HTTP" && [404, 405, 500].includes(error.status || 0);
    }
    function setLoginError(error, fallback = "登录失败，请检查账号或密码。") {
      errorMessage.value = api_http.getApiErrorMessage(error, fallback);
      if (error instanceof api_http.ApiError && error.kind === "NETWORK") {
        networkHint.value = "当前网络不稳定或服务暂不可达，请稍后重试。";
      }
    }
    async function refreshContext() {
      const context = await sessionStore.refreshContext();
      syncContext(context);
    }
    async function enterHome() {
      utils_navigation.switchTab(utils_merchantRoutes.MERCHANT_APP_ROUTES.home);
    }
    async function handleLogin() {
      resetFeedback();
      if (!form.account.trim()) {
        errorMessage.value = "请输入账号。";
        return;
      }
      if (!form.password.trim()) {
        errorMessage.value = "请输入密码。";
        return;
      }
      submitting.value = true;
      try {
        const context = await api_authApi.authApi.login({
          account: form.account.trim(),
          password: form.password
        });
        syncContext(context);
        utils_navigation.showToast("登录成功");
        await enterHome();
        return;
      } catch (error) {
        if (!shouldFallbackToLegacy(error)) {
          setLoginError(error);
          return;
        }
      } finally {
        submitting.value = false;
      }
      submitting.value = true;
      try {
        await api_authApi.authApi.loginLegacy({
          name: form.account.trim(),
          password: form.password
        });
        await refreshContext();
        utils_navigation.showToast("已通过兼容登录进入系统");
        await enterHome();
      } catch (legacyError) {
        if (!utils_merchantEnv.canUseMerchantAuthMock()) {
          setLoginError(legacyError);
          return;
        }
        const mockContext = utils_merchantMocks.createMockMerchantContext(form.account.trim());
        syncContext(mockContext);
        utils_navigation.showToast("联调 mock 登录成功");
        await enterHome();
      } finally {
        submitting.value = false;
      }
    }
    async function handleRefresh() {
      resetFeedback();
      if (!sessionStore.isLoggedIn) {
        errorMessage.value = "当前未登录，请先输入账号密码。";
        return;
      }
      try {
        await refreshContext();
        utils_navigation.showToast("登录上下文已刷新");
      } catch (error) {
        setLoginError(error, "登录上下文刷新失败，请重新登录。");
      }
    }
    function fillDemoAccount(account) {
      form.account = account;
      form.password = "Test@123456";
      resetFeedback();
    }
    common_vendor.onShow(() => {
      if (sessionStore.isLoggedIn && storeContextStore.visibleStores.length === 0 && sessionStore.visibleStores.length > 0) {
        storeContextStore.setVisibleStores(sessionStore.visibleStores);
        storeContextStore.setCurrentStore(sessionStore.currentStore);
      }
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(common_vendor.unref(sessionStore).isLoggedIn ? "已检测到登录态" : "等待登录"),
        b: common_vendor.t(statusText.value),
        c: common_vendor.unref(sessionStore).isLoggedIn ? 1 : "",
        d: errorMessage.value || networkHint.value
      }, errorMessage.value || networkHint.value ? common_vendor.e({
        e: common_vendor.t(networkHint.value ? "弱网提示" : "登录失败"),
        f: common_vendor.t(networkHint.value || errorMessage.value),
        g: networkHint.value && errorMessage.value
      }, networkHint.value && errorMessage.value ? {
        h: common_vendor.t(errorMessage.value)
      } : {}) : {}, {
        i: common_vendor.o([($event) => form.account = $event.detail.value, resetFeedback], "2f"),
        j: common_vendor.o(handleLogin, "18"),
        k: form.account,
        l: !passwordVisible.value,
        m: common_vendor.o([($event) => form.password = $event.detail.value, resetFeedback], "9c"),
        n: common_vendor.o(handleLogin, "ae"),
        o: form.password,
        p: common_vendor.t(passwordVisible.value ? "隐藏" : "显示"),
        q: common_vendor.o(($event) => passwordVisible.value = !passwordVisible.value, "6c"),
        r: common_vendor.o(($event) => passwordVisible.value = !passwordVisible.value, "69"),
        s: common_vendor.t(submitting.value ? "登录中..." : "登录并进入工作台"),
        t: !canSubmit.value,
        v: !canSubmit.value ? 1 : "",
        w: common_vendor.o(handleLogin, "46"),
        x: common_vendor.o(handleLogin, "7d"),
        y: common_vendor.unref(sessionStore).isLoggedIn
      }, common_vendor.unref(sessionStore).isLoggedIn ? {
        z: common_vendor.o(enterHome, "c9")
      } : {}, {
        A: common_vendor.unref(sessionStore).isLoggedIn
      }, common_vendor.unref(sessionStore).isLoggedIn ? {
        B: common_vendor.o(handleRefresh, "fc")
      } : {}, {
        C: common_vendor.t(helperText.value),
        D: common_vendor.o(($event) => fillDemoAccount("test_owner_17"), "27"),
        E: common_vendor.o(($event) => fillDemoAccount("test_manager_17"), "ca"),
        F: common_vendor.o(($event) => fillDemoAccount("test_cleaner_17"), "d3"),
        G: common_vendor.p({
          title: "商户登录",
          subtitle: "统一进入工作台、房态、订单和门店运营工具"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-6c56cc25"]]);
wx.createPage(MiniProgramPage);
