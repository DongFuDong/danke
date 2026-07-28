"use strict";
const common_vendor = require("../../common/vendor.js");
const api_messageApi = require("../../api/messageApi.js");
require("../../stores/index.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_auth = require("../../stores/auth.js");
const stores_memberAsset = require("../../stores/memberAsset.js");
if (!Math) {
  (AmountInfoBar + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const AmountInfoBar = () => "../../components/AmountInfoBar.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const authStore = stores_auth.useAuthStore();
    const memberAssetStore = stores_memberAsset.useMemberAssetStore();
    const unreadCount = common_vendor.ref(0);
    const loading = common_vendor.ref(false);
    const apiFailed = common_vendor.ref(false);
    const summary = common_vendor.computed(() => memberAssetStore.summary);
    const assetRoutes = common_vendor.computed(() => [
      {
        key: "coupons",
        title: "优惠券",
        description: `当前可用 ${summary.value.couponCount} 张`,
        route: utils_appRoutes.USER_APP_ROUTES.meCoupons
      },
      {
        key: "member-cards",
        title: "我的卡包",
        description: `当前持有 ${summary.value.memberCardCount} 张`,
        route: utils_appRoutes.USER_APP_ROUTES.meMemberCards
      },
      {
        key: "wallet",
        title: "余额明细",
        description: `账户余额 ${summary.value.balanceText}`,
        route: utils_appRoutes.USER_APP_ROUTES.meWalletFlows
      },
      {
        key: "points",
        title: "积分中心",
        description: `当前积分 ${summary.value.points}`,
        route: utils_appRoutes.USER_APP_ROUTES.mePointsFlows
      }
    ]);
    const serviceRoutes = [
      {
        key: "orders",
        title: "我的订单",
        description: "查看预约、支付与消费记录",
        route: utils_appRoutes.USER_APP_ROUTES.order,
        tab: true
      },
      {
        key: "profile",
        title: "会员资料",
        description: "查看昵称、手机号与会员等级",
        route: utils_appRoutes.USER_APP_ROUTES.meProfile
      },
      {
        key: "recharge",
        title: "充值中心",
        description: "查看充值方案与充值记录",
        route: utils_appRoutes.USER_APP_ROUTES.meRecharge
      },
      {
        key: "messages",
        title: "消息中心",
        description: "系统通知、订单提醒与权益更新",
        route: utils_appRoutes.USER_APP_ROUTES.contentMessages
      },
      {
        key: "faq",
        title: "常见问题",
        description: "预约、支付、卡券使用说明",
        route: utils_appRoutes.USER_APP_ROUTES.contentFaq
      },
      {
        key: "share",
        title: "分享访客",
        description: "查看订单侧的访客分享入口",
        route: utils_appRoutes.USER_APP_ROUTES.mediaShareVisitors
      }
    ];
    async function refreshAssets() {
      loading.value = true;
      apiFailed.value = false;
      try {
        if (!authStore.isLoggedIn) {
          memberAssetStore.applyProfile(authStore.profile);
        } else {
          await memberAssetStore.refresh().catch(() => {
            apiFailed.value = true;
            memberAssetStore.applyProfile(authStore.profile);
          });
        }
        const summaryResponse = await api_messageApi.messageApi.unreadSummary().catch(() => null);
        unreadCount.value = (summaryResponse == null ? void 0 : summaryResponse.unreadCount) || 0;
      } finally {
        loading.value = false;
      }
    }
    function openRoute(item) {
      if (item.tab) {
        utils_navigation.switchTab(item.route);
        return;
      }
      utils_navigation.navigateTo(item.route);
    }
    function openLogin() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.login);
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.me
      });
    });
    common_vendor.onShow(() => {
      void refreshAssets();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: summary.value.avatar
      }, summary.value.avatar ? {
        b: summary.value.avatar
      } : {}, {
        c: common_vendor.t(summary.value.nickname),
        d: common_vendor.t(common_vendor.unref(authStore).isLoggedIn ? summary.value.levelName : "登录后查看会员等级与资产"),
        e: common_vendor.t(common_vendor.unref(authStore).isLoggedIn ? loading.value ? "刷新中" : "刷新资产" : "立即登录"),
        f: common_vendor.o(($event) => common_vendor.unref(authStore).isLoggedIn ? refreshAssets() : openLogin(), "50"),
        g: apiFailed.value
      }, apiFailed.value ? {} : {}, {
        h: common_vendor.p({
          title: "账户余额",
          value: summary.value.balanceText,
          detail: `卡包 ${summary.value.memberCardCount} 张`
        }),
        i: common_vendor.p({
          title: "积分",
          value: String(summary.value.points),
          detail: `未读消息 ${unreadCount.value} 条`
        }),
        j: common_vendor.t(summary.value.couponCount),
        k: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_appRoutes.USER_APP_ROUTES).meCoupons), "64"),
        l: common_vendor.t(summary.value.memberCardCount),
        m: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_appRoutes.USER_APP_ROUTES).meMemberCards), "68"),
        n: common_vendor.t(summary.value.points),
        o: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_appRoutes.USER_APP_ROUTES).mePointsFlows), "66"),
        p: common_vendor.f(assetRoutes.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.description),
            c: item.key,
            d: common_vendor.o(($event) => openRoute(item), item.key)
          };
        }),
        q: common_vendor.p({
          title: "卡券与资产",
          description: "本区统一展示优惠券、卡包、余额和积分入口。"
        }),
        r: common_vendor.f(serviceRoutes, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.description),
            c: item.key,
            d: common_vendor.o(($event) => openRoute(item), item.key)
          };
        }),
        s: common_vendor.p({
          title: "常用服务",
          description: "订单、资料、充值、消息、帮助与分享访客统一收口。"
        }),
        t: common_vendor.p({
          title: "我的",
          subtitle: "会员资产、优惠券、余额、积分和常用服务入口都在这里。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-b21a492e"]]);
wx.createPage(MiniProgramPage);
