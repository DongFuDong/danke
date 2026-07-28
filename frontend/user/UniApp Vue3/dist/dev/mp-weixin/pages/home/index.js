"use strict";
const common_vendor = require("../../common/vendor.js");
const api_benefitApi = require("../../api/benefitApi.js");
const api_storeApi = require("../../api/storeApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_couponNavigation = require("../../utils/couponNavigation.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_location = require("../../stores/location.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  (PageErrorState + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageErrorState = () => "../../components/PageErrorState.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const locationStore = stores_location.useLocationStore();
    const storeContextStore = stores_storeContext.useStoreContextStore();
    const storeCards = common_vendor.ref([]);
    const coupons = common_vendor.ref([]);
    const error = common_vendor.ref("");
    const currentStore = common_vendor.computed(() => storeContextStore.currentStore || storeCards.value[0] || null);
    const currentOrderState = common_vendor.computed(() => {
      if (coupons.value.length > 0) {
        return "waiting";
      }
      return currentStore.value ? "running" : "empty";
    });
    const heroTitle = common_vendor.computed(() => {
      if (currentOrderState.value === "running") return "正在热场";
      if (currentOrderState.value === "waiting") return "随时开局";
      return "先选门店";
    });
    const heroSubtitle = common_vendor.computed(() => {
      if (currentOrderState.value === "running") {
        return "门店信息、预约入口和我的卡券都集中在这里。";
      }
      if (currentOrderState.value === "waiting") {
        return "先看门店和房间，再直接进入预约确认。";
      }
      return "选择门店后即可查看包间、时段和下单入口。";
    });
    function setDefaultLocation() {
      if (!locationStore.cityName) {
        locationStore.setLocation({
          cityCode: "441900",
          cityName: "东莞",
          latitude: 23.0207,
          longitude: 113.7518
        });
      }
    }
    async function loadStores() {
      error.value = "";
      try {
        const response = await api_storeApi.storeApi.list({
          latitude: locationStore.latitude ?? void 0,
          longitude: locationStore.longitude ?? void 0,
          page: 1,
          page_size: 4
        });
        storeCards.value = response.items.map(types_userViews.toStoreCard).slice(0, 4);
        if (storeCards.value[0] && !storeContextStore.currentStoreId) {
          storeContextStore.setCurrentStore(storeCards.value[0]);
        }
      } catch (err) {
        error.value = err instanceof Error ? err.message : "首页门店数据加载失败";
      }
    }
    async function loadCoupons() {
      try {
        const response = await api_benefitApi.benefitApi.listCoupons({
          page: 1,
          page_size: 4,
          status: "ACTIVE"
        });
        coupons.value = response.items.map(types_userViews.toCouponCard).slice(0, 4);
      } catch {
        coupons.value = [];
      }
    }
    function openStoreList() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.store);
    }
    function openCurrentStore() {
      if (!currentStore.value) {
        utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.store);
        return;
      }
      storeContextStore.setCurrentStore(currentStore.value);
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.storeDetail}?store_id=${encodeURIComponent(currentStore.value.id)}`);
    }
    function openCouponList(tab = "coupon") {
      utils_couponNavigation.openCouponTab(tab);
    }
    function openBookingGuide() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.contentFaq);
    }
    function openPointsMall() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.mePointsFlows);
    }
    function openWifiGuide() {
      utils_navigation.showToast("请先进入门店详情查看 WiFi 信息");
    }
    function openMemberBag() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meMemberCards);
    }
    function openHeaderTools() {
      utils_navigation.showToast("更多工具会在当前门店能力开放后展示");
    }
    const entryCards = common_vendor.computed(() => [
      {
        key: "booking",
        title: "自助预约",
        subtitle: "查看门店与包间",
        icon: "约",
        action: openCurrentStore
      },
      {
        key: "coupon-exchange",
        title: "团购兑换",
        subtitle: "进入卡券兑换入口",
        icon: "兑",
        action: () => openCouponList("exchange")
      }
    ]);
    const serviceEntries = common_vendor.computed(() => [
      {
        key: "guide",
        title: "预约指南",
        subtitle: "必看",
        icon: "指",
        action: openBookingGuide
      },
      {
        key: "points",
        title: "积分中心",
        subtitle: "",
        icon: "分",
        action: openPointsMall
      },
      {
        key: "wifi",
        title: "WiFi 连接",
        subtitle: "",
        icon: "网",
        action: openWifiGuide
      },
      {
        key: "bag",
        title: "我的卡包",
        subtitle: "",
        icon: "包",
        action: openMemberBag
      }
    ]);
    common_vendor.onMounted(() => {
      setDefaultLocation();
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.home,
        storeId: storeContextStore.currentStoreId
      });
      void loadStores();
      void loadCoupons();
    });
    return (_ctx, _cache) => {
      var _a, _b, _c, _d, _e, _f;
      return common_vendor.e({
        a: common_vendor.t(((_a = currentStore.value) == null ? void 0 : _a.title) || "选择门店"),
        b: common_vendor.t(((_b = currentStore.value) == null ? void 0 : _b.address) || "点击切换到门店列表"),
        c: common_vendor.o(openStoreList, "15"),
        d: common_vendor.o(openHeaderTools, "3b"),
        e: common_vendor.t(heroTitle.value),
        f: common_vendor.t(heroSubtitle.value),
        g: common_vendor.t(((_d = (_c = currentStore.value) == null ? void 0 : _c.title) == null ? void 0 : _d.slice(0, 2)) || "蛋壳"),
        h: common_vendor.f(entryCards.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.icon),
            b: common_vendor.t(item.title),
            c: common_vendor.t(item.subtitle),
            d: item.key,
            e: common_vendor.o(item.action, item.key)
          };
        }),
        i: common_vendor.f(serviceEntries.value, (item, k0, i0) => {
          return common_vendor.e({
            a: item.subtitle
          }, item.subtitle ? {
            b: common_vendor.t(item.subtitle)
          } : {}, {
            c: common_vendor.t(item.icon),
            d: common_vendor.t(item.title),
            e: item.key,
            f: common_vendor.o(item.action, item.key)
          });
        }),
        j: error.value
      }, error.value ? {
        k: common_vendor.p({
          title: "门店加载失败",
          description: error.value
        })
      } : coupons.value.length ? {
        m: common_vendor.f(coupons.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.storeName || "平台通用"),
            c: common_vendor.t(item.statusText),
            d: common_vendor.t(item.freeTimeText),
            e: common_vendor.t(item.expireText),
            f: item.id,
            g: common_vendor.o(($event) => openCouponList("coupon"), item.id)
          };
        })
      } : {}, {
        l: coupons.value.length,
        n: common_vendor.p({
          title: ((_e = currentStore.value) == null ? void 0 : _e.title) || "超级蛋壳",
          subtitle: ((_f = currentStore.value) == null ? void 0 : _f.address) || "请选择门店后继续查看房间和预约时段",
          ["hide-header"]: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-2c5296db"]]);
wx.createPage(MiniProgramPage);
