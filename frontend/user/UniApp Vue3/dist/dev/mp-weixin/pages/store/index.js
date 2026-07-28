"use strict";
const common_vendor = require("../../common/vendor.js");
const api_storeApi = require("../../api/storeApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_location = require("../../stores/location.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  (PageErrorState + StoreCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageErrorState = () => "../../components/PageErrorState.js";
const StoreCard = () => "../../components/StoreCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const locationStore = stores_location.useLocationStore();
    const storeContextStore = stores_storeContext.useStoreContextStore();
    const keyword = common_vendor.ref("");
    const storeCards = common_vendor.ref([]);
    const loading = common_vendor.ref(false);
    const error = common_vendor.ref("");
    const cityName = common_vendor.computed(() => storeContextStore.currentCityName || locationStore.cityName || "选择城市");
    const heroStore = common_vendor.computed(() => storeCards.value[0] || null);
    async function loadStores() {
      loading.value = true;
      error.value = "";
      try {
        const response = await api_storeApi.storeApi.list({
          keyword: keyword.value || void 0,
          latitude: locationStore.latitude ?? void 0,
          longitude: locationStore.longitude ?? void 0,
          page: 1,
          page_size: 12
        });
        storeCards.value = response.items.map(types_userViews.toStoreCard);
      } catch (err) {
        error.value = err instanceof Error ? err.message : "门店列表加载失败";
      } finally {
        loading.value = false;
      }
    }
    function openDetail(card) {
      storeContextStore.setCurrentStore(card);
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.storeDetail}?store_id=${encodeURIComponent(card.id)}`);
    }
    function handleConsult() {
      if (heroStore.value) {
        openDetail(heroStore.value);
        return;
      }
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.contentFaq);
    }
    function openCitySelector() {
      utils_navigation.showToast("城市切换能力将在后续版本补齐，当前默认使用已定位城市");
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.store,
        storeId: storeContextStore.currentStoreId
      });
      void loadStores();
    });
    return (_ctx, _cache) => {
      var _a, _b;
      return common_vendor.e({
        a: common_vendor.t(cityName.value),
        b: common_vendor.o(openCitySelector, "8e"),
        c: common_vendor.o(loadStores, "c7"),
        d: keyword.value,
        e: common_vendor.o(($event) => keyword.value = $event.detail.value, "ef"),
        f: (_a = heroStore.value) == null ? void 0 : _a.cover
      }, ((_b = heroStore.value) == null ? void 0 : _b.cover) ? {
        g: heroStore.value.cover
      } : {}, {
        h: common_vendor.o(handleConsult, "17"),
        i: error.value
      }, error.value ? {
        j: common_vendor.p({
          title: "门店加载失败",
          description: error.value
        })
      } : !loading.value && !storeCards.value.length ? {} : {
        l: common_vendor.f(storeCards.value, (card, k0, i0) => {
          return {
            a: card.id,
            b: common_vendor.o(($event) => openDetail(card), card.id),
            c: "10f33383-2-" + i0 + ",10f33383-0",
            d: common_vendor.p({
              card
            })
          };
        })
      }, {
        k: !loading.value && !storeCards.value.length,
        m: common_vendor.p({
          title: "门店选择",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-10f33383"]]);
wx.createPage(MiniProgramPage);
