"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_auth = require("../../stores/auth.js");
const stores_memberAsset = require("../../stores/memberAsset.js");
if (!Math) {
  (OrderStatusBlock + AmountInfoBar + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const AmountInfoBar = () => "../../components/AmountInfoBar.js";
const OrderStatusBlock = () => "../../components/OrderStatusBlock.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "profile",
  setup(__props) {
    const authStore = stores_auth.useAuthStore();
    const memberAssetStore = stores_memberAsset.useMemberAssetStore();
    const profile = common_vendor.computed(() => authStore.profile);
    const summary = common_vendor.computed(() => memberAssetStore.summary);
    const mobileText = common_vendor.computed(() => {
      var _a;
      return ((_a = profile.value) == null ? void 0 : _a.mobile) || "未绑定手机号";
    });
    const levelText = common_vendor.computed(() => summary.value.levelName || "普通会员");
    const totalMoneyText = common_vendor.computed(() => {
      var _a, _b;
      return `¥${Number(((_a = profile.value) == null ? void 0 : _a.totalMoney) || ((_b = profile.value) == null ? void 0 : _b.total_money) || 0).toFixed(2)}`;
    });
    async function refreshProfile() {
      try {
        await authStore.refreshProfile();
        await memberAssetStore.refresh().catch(() => null);
        utils_navigation.showToast("资料已刷新", "success");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "资料刷新失败");
      }
    }
    async function copyMobile() {
      const success = await utils_navigation.copyText(mobileText.value);
      utils_navigation.showToast(success ? "手机号已复制" : "复制失败");
    }
    function goLoginOrBind() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.login);
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.meProfile
      });
    });
    return (_ctx, _cache) => {
      return {
        a: common_vendor.p({
          title: "会员昵称",
          ["status-text"]: summary.value.nickname,
          detail: levelText.value
        }),
        b: common_vendor.p({
          title: "手机号",
          ["status-text"]: mobileText.value,
          detail: common_vendor.unref(authStore).requiresBindMobile ? "当前账号仍需绑定手机号。" : "当前账号已完成登录，可继续使用。"
        }),
        c: common_vendor.p({
          title: "账户余额",
          value: summary.value.balanceText,
          detail: "当前可用于下单和消费抵扣的余额。"
        }),
        d: common_vendor.p({
          title: "累计消费",
          value: totalMoneyText.value,
          detail: "来自会员档案中的历史累计消费金额。"
        }),
        e: common_vendor.p({
          title: "当前积分",
          value: String(summary.value.points),
          detail: `当前可用优惠券 ${summary.value.couponCount} 张`
        }),
        f: common_vendor.t(summary.value.memberCardCount),
        g: common_vendor.t(summary.value.couponCount),
        h: common_vendor.o(refreshProfile, "b2"),
        i: common_vendor.o(copyMobile, "79"),
        j: common_vendor.t(common_vendor.unref(authStore).isLoggedIn ? "重新登录" : "去登录"),
        k: common_vendor.o(goLoginOrBind, "da"),
        l: common_vendor.p({
          title: "资料操作",
          description: "支持刷新资料、复制手机号和重新进入登录授权。"
        }),
        m: common_vendor.p({
          title: "会员资料",
          subtitle: "查看当前账号的会员等级、手机号和资产摘要。"
        })
      };
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-6106a54c"]]);
wx.createPage(MiniProgramPage);
