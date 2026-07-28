"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_storeConfigState = require("../../stores/storeConfigState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const storeConfigStore = stores_storeConfigState.useStoreConfigStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const navItems = [
      { title: "门店资料", route: utils_merchantRoutes.MERCHANT_APP_ROUTES.storeProfile, description: "门店名称、地址、联系方式、媒体" },
      { title: "营业状态", route: utils_merchantRoutes.MERCHANT_APP_ROUTES.storeBusiness, description: "营业状态、营业时间与校验" },
      { title: "房间列表", route: utils_merchantRoutes.MERCHANT_APP_ROUTES.storeRooms, description: "房型、房间状态与基础摘要" },
      { title: "价格规则", route: utils_merchantRoutes.MERCHANT_APP_ROUTES.storePricing, description: "套餐价和分时规则摘要" }
    ];
    const profile = common_vendor.computed(() => storeConfigStore.profile);
    const roomCount = common_vendor.computed(() => `${storeConfigStore.rooms.length} 间`);
    const pricingCount = common_vendor.computed(() => `${storeConfigStore.pricingCards.length} 条`);
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function loadBundle() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      storeConfigStore.setStoreId(storeId);
      await storeConfigStore.loadStoreBundle(storeId);
    }
    async function refreshBundle(showSuccess = false) {
      try {
        await loadBundle();
        if (showSuccess && !storeConfigStore.error) {
          utils_navigation.showToast("门店配置已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门店配置加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshBundle();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function retryLoad() {
      void refreshBundle();
    }
    common_vendor.onShow(() => {
      void refreshBundle();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshBundle(true);
    });
    return (_ctx, _cache) => {
      var _a, _b;
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.store")
      }, !common_vendor.unref(hasPagePermission)("page.store") ? {
        b: common_vendor.p({
          title: "无法访问门店配置",
          description: "当前账号没有查看门店配置页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "db"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(((_a = profile.value) == null ? void 0 : _a.storeName) || common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        f: common_vendor.t(((_b = profile.value) == null ? void 0 : _b.businessStatusText) || common_vendor.unref(currentStoreSummary).storeStatus || "-"),
        g: common_vendor.t(roomCount.value),
        h: common_vendor.t(pricingCount.value),
        i: common_vendor.p({
          title: "当前门店",
          subtitle: "门店资料、状态、房间和价格规则统一跟随当前门店"
        }),
        j: common_vendor.f(navItems, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.description),
            c: item.route,
            d: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(item.route), item.route)
          };
        }),
        k: common_vendor.p({
          title: "配置入口"
        }),
        l: common_vendor.unref(storeConfigStore).loading
      }, common_vendor.unref(storeConfigStore).loading ? {} : common_vendor.unref(storeConfigStore).error ? {
        n: common_vendor.t(common_vendor.unref(storeConfigStore).error),
        o: common_vendor.o(retryLoad, "57")
      } : {}, {
        m: common_vendor.unref(storeConfigStore).error,
        p: common_vendor.p({
          title: "加载状态"
        })
      }), {
        q: common_vendor.p({
          title: "门店配置",
          subtitle: "按当前门店统一承接资料、营业、房间和价格规则"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-10f33383"]]);
wx.createPage(MiniProgramPage);
