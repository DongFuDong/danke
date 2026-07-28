"use strict";
const common_vendor = require("../../common/vendor.js");
const api_benefitApi = require("../../api/benefitApi.js");
const types_userViews = require("../../types/userViews.js");
const utils_couponNavigation = require("../../utils/couponNavigation.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_storage = require("../../utils/storage.js");
const utils_telemetry = require("../../utils/telemetry.js");
if (!Math) {
  AppPageShell();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "coupons",
  setup(__props) {
    const tab = common_vendor.ref("coupon");
    const items = common_vendor.ref([]);
    const listTitle = common_vendor.computed(() => {
      if (tab.value === "wallet") {
        return "储值卡 / 余额权益";
      }
      if (tab.value === "exchange") {
        return "团购兑换";
      }
      return "优惠券";
    });
    async function loadCoupons() {
      try {
        const params = {
          page: 1,
          page_size: 20,
          status: "ACTIVE"
        };
        const response = tab.value === "wallet" ? await api_benefitApi.benefitApi.listMemberCards(params) : await api_benefitApi.benefitApi.listCoupons(params);
        items.value = response.items.map(types_userViews.toCouponCard);
      } catch {
        items.value = [];
      }
    }
    function normalizeTab(value) {
      if (value === "wallet" || value === "coupon" || value === "exchange") {
        return value;
      }
      return "coupon";
    }
    async function setTab(nextTab) {
      tab.value = nextTab;
      utils_storage.writeStorage(utils_couponNavigation.COUPON_TAB_STORAGE_KEY, nextTab);
      await loadCoupons();
    }
    function restoreTabFromStorage() {
      const storedTab = normalizeTab(utils_storage.readStorage(utils_couponNavigation.COUPON_TAB_STORAGE_KEY, "coupon"));
      tab.value = storedTab;
      utils_storage.removeStorage(utils_couponNavigation.COUPON_TAB_STORAGE_KEY);
    }
    function openExchangeGuide() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.contentFaq);
    }
    function exchangePlaceholder() {
      utils_navigation.showToast("当前版本可先查看兑换说明，核销结果请以门店实际校验结果为准");
    }
    function openRechargeCenter() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meRecharge);
    }
    common_vendor.onLoad((query) => {
      tab.value = normalizeTab(query == null ? void 0 : query.tab);
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: "/pages/me/coupons",
        tab: tab.value
      });
      void loadCoupons();
    });
    common_vendor.onShow(() => {
      restoreTabFromStorage();
      void loadCoupons();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: tab.value === "wallet" ? 1 : "",
        b: common_vendor.o(($event) => setTab("wallet"), "61"),
        c: tab.value === "coupon" ? 1 : "",
        d: common_vendor.o(($event) => setTab("coupon"), "61"),
        e: tab.value === "exchange" ? 1 : "",
        f: common_vendor.o(($event) => setTab("exchange"), "d1"),
        g: tab.value === "wallet"
      }, tab.value === "wallet" ? {
        h: common_vendor.o(openRechargeCenter, "ca")
      } : {}, {
        i: tab.value !== "exchange"
      }, tab.value !== "exchange" ? common_vendor.e({
        j: items.value.length
      }, items.value.length ? {
        k: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.statusText),
            b: common_vendor.t(item.title),
            c: common_vendor.t(item.storeName || "平台通用"),
            d: common_vendor.t(item.freeTimeText),
            e: common_vendor.t(item.expireText),
            f: item.id
          };
        })
      } : {
        l: common_vendor.t(listTitle.value),
        m: common_vendor.t(tab.value === "wallet" ? "当前账号暂无储值权益记录，充值成功后会计入余额并显示相关记录。" : "当前账号下还没有可展示的记录，购买、发券或兑换成功后会显示在这里。")
      }) : {
        n: common_vendor.o(exchangePlaceholder, "bb"),
        o: common_vendor.o(exchangePlaceholder, "5a"),
        p: common_vendor.o(openExchangeGuide, "9a")
      }, {
        q: common_vendor.p({
          title: "卡券中心",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-45cd34b3"]]);
wx.createPage(MiniProgramPage);
