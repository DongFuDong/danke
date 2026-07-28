"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantOperationNavigation = require("../../utils/merchantOperationNavigation.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_boardState = require("../../stores/boardState.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + WorkbenchMetricCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const WorkbenchMetricCard = () => "../../components/WorkbenchMetricCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const boardStore = stores_boardState.useBoardStateStore();
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const { currentStoreSummary, visibleStores, currentStore } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { refreshWorkbench, syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const operationSections = common_vendor.computed(
      () => {
        var _a, _b, _c;
        return utils_merchantOperationNavigation.buildMerchantOperationSections({
          menuPermissions: ((_a = sessionStore.session) == null ? void 0 : _a.menuPermissions) || [],
          pagePermissions: ((_b = sessionStore.session) == null ? void 0 : _b.pagePermissions) || [],
          actionPermissions: ((_c = sessionStore.session) == null ? void 0 : _c.actionPermissions) || []
        });
      }
    );
    const summaryCards = common_vendor.computed(() => {
      var _a;
      return ((_a = boardStore.overview) == null ? void 0 : _a.cards) || [];
    });
    const marketingEntries = common_vendor.computed(
      () => operationSections.value.flatMap((section) => section.entries).filter((entry) => ["卡券配置", "充值管理", "活动配置", "消息提醒"].some((keyword) => entry.title.includes(keyword))).slice(0, 4)
    );
    const storeEntries = common_vendor.computed(
      () => operationSections.value.flatMap((section) => section.entries).filter((entry) => [
        utils_merchantRoutes.MERCHANT_APP_ROUTES.storeProfile,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.storeIndex,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.storePricing,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.collabVisitors,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.cleaning,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.storeRooms,
        utils_merchantRoutes.MERCHANT_APP_ROUTES.device
      ].includes(entry.route)).slice(0, 8)
    );
    function entryLabel(title) {
      return title.slice(0, 4);
    }
    async function loadWorkbench() {
      await refreshWorkbench(currentStore.value);
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshWorkbench(store);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "工作台刷新失败");
      }
    }
    function handleMenuRoute(route) {
      if (route === utils_merchantRoutes.MERCHANT_APP_ROUTES.home || route === utils_merchantRoutes.MERCHANT_APP_ROUTES.board || route === utils_merchantRoutes.MERCHANT_APP_ROUTES.order || route === utils_merchantRoutes.MERCHANT_APP_ROUTES.me) {
        utils_navigation.switchTab(route);
        return;
      }
      utils_navigation.navigateTo(route);
    }
    common_vendor.onShow(() => {
      void loadWorkbench().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "工作台加载失败");
      });
    });
    return (_ctx, _cache) => {
      var _a, _b, _c, _d, _e, _f;
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.home")
      }, !common_vendor.unref(hasPagePermission)("page.home") ? {
        b: common_vendor.p({
          title: "无法访问首页",
          description: "当前账号没有查看首页工作台的权限。"
        })
      } : {
        c: common_vendor.o(handleSelectStore, "d1"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(((_a = summaryCards.value[0]) == null ? void 0 : _a.value) || "0.00"),
        f: common_vendor.t(((_b = summaryCards.value[0]) == null ? void 0 : _b.title) || "流水（元）"),
        g: common_vendor.t(((_c = summaryCards.value[0]) == null ? void 0 : _c.subtitle) || "金额统计汇总"),
        h: common_vendor.t(((_d = summaryCards.value[1]) == null ? void 0 : _d.value) || "0.00"),
        i: common_vendor.t(((_e = summaryCards.value[1]) == null ? void 0 : _e.title) || "实收（元）"),
        j: common_vendor.t(((_f = summaryCards.value[1]) == null ? void 0 : _f.subtitle) || "支付渠道实收汇总"),
        k: common_vendor.f(summaryCards.value.slice(2, 4), (item, k0, i0) => {
          return {
            a: item.key,
            b: "2c5296db-3-" + i0 + ",2c5296db-0",
            c: common_vendor.p({
              title: item.title,
              value: item.value,
              subtitle: item.subtitle,
              trend: item.trend,
              tone: item.tone
            })
          };
        }),
        l: common_vendor.f(marketingEntries.value, (entry, k0, i0) => {
          return {
            a: common_vendor.t(entryLabel(entry.title)),
            b: common_vendor.t(entry.title),
            c: entry.key,
            d: common_vendor.o(($event) => handleMenuRoute(entry.route), entry.key)
          };
        }),
        m: common_vendor.f(storeEntries.value, (entry, k0, i0) => {
          return {
            a: common_vendor.t(entryLabel(entry.title)),
            b: common_vendor.t(entry.title),
            c: entry.key,
            d: common_vendor.o(($event) => handleMenuRoute(entry.route), entry.key)
          };
        })
      }, {
        n: common_vendor.p({
          title: "首页",
          ["show-back"]: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-2c5296db"]]);
wx.createPage(MiniProgramPage);
