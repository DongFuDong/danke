"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_auth = require("../../stores/auth.js");
if (!Math) {
  AppPageShell();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "login",
  setup(__props) {
    const authStore = stores_auth.useAuthStore();
    const loading = common_vendor.ref(false);
    const mode = common_vendor.ref("login");
    const pageTitle = common_vendor.computed(() => mode.value === "bind-mobile" ? "绑定手机号" : "登录授权");
    const pageSubtitle = common_vendor.computed(() => mode.value === "bind-mobile" ? "完成手机号绑定后即可查看订单、卡券和会员资产。" : "登录后可以预约房间、查看订单和使用会员权益。");
    function getRuntimeLoginCode() {
      var _a;
      const runtime = globalThis;
      if (!((_a = runtime.uni) == null ? void 0 : _a.login)) {
        return Promise.resolve(`local-test-code-${Date.now()}`);
      }
      return new Promise((resolve) => {
        var _a2, _b;
        (_b = (_a2 = runtime.uni) == null ? void 0 : _a2.login) == null ? void 0 : _b.call(_a2, {
          provider: "weixin",
          success: (result) => resolve(result.code || `local-test-code-${Date.now()}`),
          fail: () => resolve(`local-test-code-${Date.now()}`)
        });
      });
    }
    async function handleLogin() {
      if (loading.value) {
        return;
      }
      loading.value = true;
      try {
        const code = await getRuntimeLoginCode();
        await authStore.login({
          code,
          nickname: "本地测试用户",
          avatar_url: ""
        });
        utils_navigation.showToast("登录成功", "success");
        if (authStore.requiresBindMobile) {
          mode.value = "bind-mobile";
          utils_navigation.showToast("请继续绑定手机号");
          return;
        }
        utils_navigation.relaunch(utils_appRoutes.USER_APP_ROUTES.home);
      } catch (error) {
        const message = error instanceof Error ? error.message : "登录失败，请稍后重试";
        utils_navigation.showToast(message, "none");
      } finally {
        loading.value = false;
      }
    }
    function backHome() {
      utils_navigation.relaunch(utils_appRoutes.USER_APP_ROUTES.home);
    }
    function backPrevious() {
      utils_navigation.navigateBack();
    }
    return (_ctx, _cache) => {
      return {
        a: common_vendor.t(loading.value ? "登录中..." : "微信授权登录"),
        b: loading.value,
        c: common_vendor.o(handleLogin, "2f"),
        d: loading.value,
        e: common_vendor.o(backHome, "e6"),
        f: common_vendor.o(backPrevious, "21"),
        g: common_vendor.p({
          title: pageTitle.value,
          subtitle: pageSubtitle.value,
          ["show-back"]: true
        })
      };
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-6c56cc25"]]);
wx.createPage(MiniProgramPage);
