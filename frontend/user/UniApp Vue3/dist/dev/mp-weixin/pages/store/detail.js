"use strict";
const common_vendor = require("../../common/vendor.js");
const api_bookingApi = require("../../api/bookingApi.js");
const api_storeApi = require("../../api/storeApi.js");
const api_priceApi = require("../../api/priceApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_h5Query = require("../../utils/h5Query.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  (RoomCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const RoomCard = () => "../../components/RoomCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "detail",
  setup(__props) {
    const storeContextStore = stores_storeContext.useStoreContextStore();
    const storeId = common_vendor.ref("");
    const storeDetail = common_vendor.ref(null);
    const roomCards = common_vendor.ref([]);
    const error = common_vendor.ref("");
    const selectedTab = common_vendor.ref("全部");
    const packageSummary = common_vendor.ref("加载中...");
    const onlyAvailable = common_vendor.ref(false);
    const pageTitle = common_vendor.computed(() => {
      var _a;
      return ((_a = storeDetail.value) == null ? void 0 : _a.storeName) || storeContextStore.currentStoreName || "包间选择";
    });
    const wifiName = common_vendor.computed(() => {
      var _a;
      return ((_a = storeDetail.value) == null ? void 0 : _a.wifiName) || "Super Eggshell Wi-Fi";
    });
    const wifiPassword = common_vendor.computed(() => {
      var _a;
      return ((_a = storeDetail.value) == null ? void 0 : _a.wifiPassword) || "请到店后查看";
    });
    const categoryTabs = common_vendor.computed(() => {
      const categories = Array.from(new Set(roomCards.value.map((item) => item.card.subtitle).filter(Boolean)));
      return ["全部", ...categories];
    });
    const filteredRooms = common_vendor.computed(() => {
      const categoryFiltered = selectedTab.value === "全部" ? roomCards.value : roomCards.value.filter((item) => item.card.subtitle === selectedTab.value);
      if (!onlyAvailable.value) {
        return categoryFiltered;
      }
      return categoryFiltered.filter((item) => String(item.card.status || "").toUpperCase() === "IDLE");
    });
    const availableRoomCount = common_vendor.computed(() => {
      return roomCards.value.filter((item) => String(item.card.status || "").toUpperCase() === "IDLE").length;
    });
    async function loadData() {
      if (!storeId.value) {
        error.value = "缺少门店编号";
        return;
      }
      error.value = "";
      try {
        const [detail, rooms, plans] = await Promise.all([
          api_storeApi.storeApi.detail(storeId.value),
          api_bookingApi.bookingApi.getBookableRooms(storeId.value),
          api_priceApi.priceApi.listPackagePlans(storeId.value).catch(() => ({ items: [] }))
        ]);
        storeDetail.value = detail;
        storeContextStore.setCurrentStore(types_userViews.toStoreCard(detail));
        roomCards.value = rooms.items.map((item) => ({
          raw: item,
          card: types_userViews.toRoomCard(item)
        }));
        packageSummary.value = plans.items.length ? `${plans.items.length} 个套餐可选，也支持直接按时段预约` : "当前按门店实时价格与可约时段展示";
      } catch (err) {
        error.value = err instanceof Error ? err.message : "门店详情加载失败";
      }
    }
    function openBooking(roomId) {
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.booking}?store_id=${encodeURIComponent(storeId.value)}&room_id=${encodeURIComponent(roomId)}`);
    }
    function showRouteHint() {
      var _a;
      if (!((_a = storeDetail.value) == null ? void 0 : _a.address)) {
        utils_navigation.showToast("当前门店地址还未补充完整");
        return;
      }
      utils_navigation.showToast(`请根据门店地址到店：${storeDetail.value.address}`);
    }
    function openWifiHint() {
      utils_navigation.showToast(`WiFi：${wifiName.value}，密码：${wifiPassword.value}`);
    }
    function toggleAvailableRooms() {
      onlyAvailable.value = !onlyAvailable.value;
    }
    common_vendor.onLoad((query) => {
      storeId.value = utils_query.readQueryValue(query, "store_id") || storeContextStore.currentStoreId;
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.storeDetail,
        storeId: storeId.value
      });
      void loadData();
    });
    common_vendor.onMounted(() => {
      if (!storeId.value) {
        storeId.value = utils_h5Query.readH5QueryValue("store_id") || storeContextStore.currentStoreId;
      }
      if (storeId.value && !storeDetail.value) {
        void loadData();
      }
    });
    return (_ctx, _cache) => {
      var _a;
      return common_vendor.e({
        a: common_vendor.t(pageTitle.value),
        b: common_vendor.t(((_a = storeDetail.value) == null ? void 0 : _a.address) || "门店地址待补充"),
        c: common_vendor.o(showRouteHint, "51"),
        d: common_vendor.o(openWifiHint, "ed"),
        e: common_vendor.t(onlyAvailable.value ? "只看空闲" : "查看空闲房间"),
        f: onlyAvailable.value ? 1 : "",
        g: common_vendor.o(toggleAvailableRooms, "f4"),
        h: common_vendor.t(packageSummary.value),
        i: common_vendor.t(roomCards.value.length),
        j: common_vendor.t(availableRoomCount.value),
        k: common_vendor.f(categoryTabs.value, (tabItem, k0, i0) => {
          return {
            a: common_vendor.t(tabItem),
            b: tabItem,
            c: selectedTab.value === tabItem ? 1 : "",
            d: common_vendor.o(($event) => selectedTab.value = tabItem, tabItem)
          };
        }),
        l: error.value
      }, error.value ? {
        m: common_vendor.t(error.value)
      } : !filteredRooms.value.length ? {} : {
        o: common_vendor.f(filteredRooms.value, (item, k0, i0) => {
          return {
            a: item.card.id,
            b: common_vendor.o(($event) => openBooking(item.card.id), item.card.id),
            c: "9b498062-1-" + i0 + ",9b498062-0",
            d: common_vendor.p({
              card: item.card
            })
          };
        })
      }, {
        n: !filteredRooms.value.length,
        p: common_vendor.p({
          title: pageTitle.value,
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-9b498062"]]);
wx.createPage(MiniProgramPage);
