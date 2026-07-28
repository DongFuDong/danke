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
  __name: "store-ranking",
  setup(__props) {
    const statisticStore = stores_statisticState.useStatisticStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshRankings(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      statisticStore.setStoreId(storeId);
      try {
        await statisticStore.loadStatisticBundle(visibleStores.value);
        if (showSuccess) {
          utils_navigation.showToast("门店排行已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门店排行加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshRankings();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function retryLoad() {
      void refreshRankings();
    }
    common_vendor.onShow(() => {
      void refreshRankings();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshRankings(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.statistic")
      }, !common_vendor.unref(hasPagePermission)("page.statistic") ? {
        b: common_vendor.p({
          title: "无法访问门店排行",
          description: "当前账号没有查看门店排行页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "4e"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        f: common_vendor.t(common_vendor.unref(currentStoreSummary).visibleStoreCount),
        g: common_vendor.p({
          title: "排行范围",
          subtitle: common_vendor.unref(statisticStore).rangeText
        }),
        h: common_vendor.unref(statisticStore).loading && common_vendor.unref(statisticStore).rankingRows.length === 0
      }, common_vendor.unref(statisticStore).loading && common_vendor.unref(statisticStore).rankingRows.length === 0 ? {} : common_vendor.unref(statisticStore).error && common_vendor.unref(statisticStore).rankingRows.length === 0 ? {
        j: common_vendor.t(common_vendor.unref(statisticStore).error),
        k: common_vendor.o(retryLoad, "72")
      } : common_vendor.unref(statisticStore).rankingRows.length === 0 ? {} : {
        m: common_vendor.f(common_vendor.unref(statisticStore).rankingRows, (item, index, i0) => {
          return {
            a: common_vendor.t(index + 1),
            b: common_vendor.t(item.name),
            c: common_vendor.t(item.detailText),
            d: common_vendor.t(item.valueText),
            e: item.key
          };
        })
      }, {
        i: common_vendor.unref(statisticStore).error && common_vendor.unref(statisticStore).rankingRows.length === 0,
        l: common_vendor.unref(statisticStore).rankingRows.length === 0,
        n: common_vendor.p({
          title: "门店排行"
        })
      }), {
        o: common_vendor.p({
          title: "门店排行",
          subtitle: "按可见门店的工作台摘要生成当前排行，并支持下拉刷新"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-e88d9a06"]]);
wx.createPage(MiniProgramPage);
