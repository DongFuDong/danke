"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_statisticState = require("../../stores/statisticState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "orders",
  setup(__props) {
    const statisticStore = stores_statisticState.useStatisticStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const orderCharts = common_vendor.computed(
      () => statisticStore.charts.filter((item) => item.key === "order-status" || item.key === "daily-revenue")
    );
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function loadStatistics() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      statisticStore.setStoreId(storeId);
      await statisticStore.loadStatisticBundle(visibleStores.value);
    }
    async function refreshStatistics(showSuccess = false) {
      try {
        await loadStatistics();
        if (showSuccess && !statisticStore.error) {
          utils_navigation.showToast("订单统计已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单统计加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshStatistics();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    common_vendor.onShow(() => {
      void refreshStatistics();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshStatistics(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.statistic")
      }, !common_vendor.unref(hasPagePermission)("page.statistic") ? {
        b: common_vendor.p({
          title: "无法访问订单统计",
          description: "当前账号没有查看订单统计页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "8a"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(statisticStore).rangeText),
        f: common_vendor.t(common_vendor.unref(statisticStore).lastLoadedAt ? common_vendor.unref(statisticStore).lastLoadedAt.replace("T", " ").slice(0, 16) : "暂无"),
        g: common_vendor.p({
          title: "统计范围",
          subtitle: `${common_vendor.unref(currentStoreSummary).storeName || "当前门店"} / ${common_vendor.unref(statisticStore).rangeText}`
        }),
        h: common_vendor.unref(statisticStore).loading && common_vendor.unref(statisticStore).orderStatusRows.length === 0
      }, common_vendor.unref(statisticStore).loading && common_vendor.unref(statisticStore).orderStatusRows.length === 0 ? {} : common_vendor.unref(statisticStore).error && common_vendor.unref(statisticStore).orderStatusRows.length === 0 ? {
        j: common_vendor.t(common_vendor.unref(statisticStore).error),
        k: common_vendor.o(($event) => refreshStatistics(), "b6")
      } : common_vendor.unref(statisticStore).orderStatusRows.length === 0 ? {} : {
        m: common_vendor.f(common_vendor.unref(statisticStore).orderStatusRows, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.valueText),
            c: item.key
          };
        })
      }, {
        i: common_vendor.unref(statisticStore).error && common_vendor.unref(statisticStore).orderStatusRows.length === 0,
        l: common_vendor.unref(statisticStore).orderStatusRows.length === 0,
        n: common_vendor.p({
          title: "订单状态分布"
        }),
        o: orderCharts.value.length === 0
      }, orderCharts.value.length === 0 ? {} : {
        p: common_vendor.f(orderCharts.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.summaryText),
            c: common_vendor.f(item.points, (point, k1, i1) => {
              return {
                a: common_vendor.t(point.label),
                b: common_vendor.t(point.valueText),
                c: `${item.key}-${point.label}`
              };
            }),
            d: item.key
          };
        })
      }, {
        q: common_vendor.p({
          title: "订单统计图表"
        })
      }), {
        r: common_vendor.p({
          title: "订单统计",
          subtitle: "订单状态分布、营收对比和当前门店的主路径统计"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-f8b547ce"]]);
wx.createPage(MiniProgramPage);
