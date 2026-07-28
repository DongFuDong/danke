"use strict";
const common_vendor = require("../../common/vendor.js");
const api_benefitApi = require("../../api/benefitApi.js");
const types_userViews = require("../../types/userViews.js");
const utils_couponNavigation = require("../../utils/couponNavigation.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
if (!Math) {
  AppPageShell();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "member-cards",
  setup(__props) {
    const tab = common_vendor.ref("coupon");
    const memberCards = common_vendor.ref([]);
    const discountCoupons = common_vendor.ref([]);
    const currentItems = common_vendor.computed(() => {
      if (tab.value === "discount") {
        return discountCoupons.value;
      }
      return memberCards.value;
    });
    async function loadMemberAssets() {
      try {
        const [cardsResponse, couponsResponse] = await Promise.all([
          api_benefitApi.benefitApi.listMemberCards({
            page: 1,
            page_size: 20
          }),
          api_benefitApi.benefitApi.listCoupons({
            page: 1,
            page_size: 20
          })
        ]);
        memberCards.value = cardsResponse.items.map(types_userViews.toCouponCard);
        discountCoupons.value = couponsResponse.items.map(types_userViews.toCouponCard);
      } catch {
        memberCards.value = [];
        discountCoupons.value = [];
      }
    }
    function normalizeTab(value) {
      if (value === "coupon" || value === "wallet" || value === "discount") {
        return value;
      }
      return "coupon";
    }
    function openExchangeEntry() {
      utils_couponNavigation.openCouponTab("exchange");
    }
    function openCouponMall() {
      utils_couponNavigation.openCouponTab("coupon");
    }
    function usePlaceholder(item) {
      utils_navigation.showToast(`权益《${item.title}》请在预约确认页或下单页按规则选择使用`);
    }
    common_vendor.onLoad((query) => {
      tab.value = normalizeTab(query == null ? void 0 : query.tab);
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: "/pages/me/member-cards",
        tab: tab.value
      });
      void loadMemberAssets();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: tab.value === "coupon" ? 1 : "",
        b: common_vendor.o(($event) => tab.value = "coupon", "9b"),
        c: tab.value === "wallet" ? 1 : "",
        d: common_vendor.o(($event) => tab.value = "wallet", "97"),
        e: tab.value === "discount" ? 1 : "",
        f: common_vendor.o(($event) => tab.value = "discount", "df"),
        g: !currentItems.value.length
      }, !currentItems.value.length ? {
        h: common_vendor.o(openExchangeEntry, "df"),
        i: common_vendor.o(openCouponMall, "81")
      } : {
        j: common_vendor.f(currentItems.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.statusText),
            c: common_vendor.t(item.expireText),
            d: common_vendor.t(item.storeName || "平台通用"),
            e: common_vendor.t(item.freeTimeText),
            f: common_vendor.o(($event) => usePlaceholder(item), item.id),
            g: item.id
          };
        }),
        k: common_vendor.o(openExchangeEntry, "43"),
        l: common_vendor.o(openCouponMall, "a8")
      }, {
        m: common_vendor.p({
          title: "我的卡包",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-bfc44088"]]);
wx.createPage(MiniProgramPage);
