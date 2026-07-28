"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_statisticState = require("../../stores/statisticState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + WorkbenchMetricCard + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const WorkbenchMetricCard = () => "../../components/WorkbenchMetricCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const statisticStore = stores_statisticState.useStatisticStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const presetOptions = [
      { key: "today", label: "今日" },
      { key: "yesterday", label: "昨天" },
      { key: "this-week", label: "本周" },
      { key: "this-month", label: "本月" }
    ];
    const topRankingRows = common_vendor.computed(() => statisticStore.rankingRows.slice(0, 5));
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
          utils_navigation.showToast("营收统计已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "营收统计加载失败");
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
    async function handlePresetChange(preset) {
      statisticStore.setPreset(preset);
      try {
        await refreshStatistics();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "营收统计加载失败");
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
          title: "无法访问流水统计",
          description: "当前账号没有查看统计页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "aa"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.f(presetOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: common_vendor.unref(statisticStore).selectedPreset === item.key ? 1 : "",
            d: common_vendor.o(($event) => handlePresetChange(item.key), item.key)
          };
        }),
        f: common_vendor.f(common_vendor.unref(statisticStore).summaryCards.slice(0, 4), (item, k0, i0) => {
          return {
            a: item.key,
            b: "3e5830cd-4-" + i0 + ",3e5830cd-3",
            c: common_vendor.p({
              title: item.title,
              value: item.value,
              subtitle: item.subtitle,
              trend: item.trend,
              tone: item.tone
            })
          };
        }),
        g: common_vendor.p({
          title: "经营统计",
          subtitle: `${common_vendor.unref(currentStoreSummary).storeName || "当前门店"} / ${common_vendor.unref(statisticStore).rangeText}`
        }),
        h: topRankingRows.value.length === 0
      }, topRankingRows.value.length === 0 ? {} : {
        i: common_vendor.f(topRankingRows.value, (item, index, i0) => {
          return {
            a: common_vendor.t(index + 1),
            b: common_vendor.t(item.name),
            c: common_vendor.t(item.detailText),
            d: common_vendor.t(item.valueText),
            e: item.key
          };
        })
      }, {
        j: common_vendor.p({
          title: "门店排行"
        })
      }), {
        k: common_vendor.p({
          title: "流水统计"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-3e5830cd"]]);
wx.createPage(MiniProgramPage);
