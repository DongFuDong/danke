"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_walletState = require("../../stores/walletState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "withdraw-records",
  setup(__props) {
    const walletStore = stores_walletState.useWalletStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const hasMore = common_vendor.computed(() => {
      const totalPages = Number(walletStore.withdrawMeta.total_pages || 0);
      if (!totalPages) {
        return false;
      }
      return walletStore.withdrawPage < totalPages;
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshWithdraws(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      walletStore.setStoreId(storeId);
      try {
        await Promise.all([walletStore.loadSummary(), walletStore.loadWithdrawPage(1)]);
        if (showSuccess) {
          utils_navigation.showToast("提现记录已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "提现记录加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshWithdraws();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function loadMore() {
      try {
        await walletStore.loadMoreWithdraws();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "更多提现记录加载失败");
      }
    }
    function retryLoad() {
      void refreshWithdraws();
    }
    common_vendor.onShow(() => {
      void refreshWithdraws();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshWithdraws(true);
    });
    common_vendor.onReachBottom(() => {
      if (!hasMore.value || walletStore.loading || walletStore.loadingMoreWithdraws) {
        return;
      }
      void loadMore();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.wallet")
      }, !common_vendor.unref(hasPagePermission)("page.wallet") ? {
        b: common_vendor.p({
          title: "无法访问提现记录",
          description: "当前账号没有查看提现记录页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "8a"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(walletStore).withdrawBalanceText),
        f: common_vendor.t(common_vendor.unref(walletStore).withdrawMinText),
        g: common_vendor.t(common_vendor.unref(walletStore).withdrawMaxText),
        h: common_vendor.p({
          title: "提现摘要",
          subtitle: common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        }),
        i: common_vendor.unref(walletStore).loading
      }, common_vendor.unref(walletStore).loading ? {} : common_vendor.unref(walletStore).error ? {
        k: common_vendor.t(common_vendor.unref(walletStore).error),
        l: common_vendor.o(retryLoad, "60")
      } : common_vendor.unref(walletStore).withdrawItems.length === 0 ? {} : {
        n: common_vendor.f(common_vendor.unref(walletStore).withdrawItems, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.typeText),
            b: common_vendor.t(item.amountText),
            c: common_vendor.t(item.remark || "无备注"),
            d: common_vendor.t(item.createdAt),
            e: item.id
          };
        }),
        o: common_vendor.t(common_vendor.unref(walletStore).loadingMoreWithdraws ? "加载中..." : hasMore.value ? "加载更多" : "没有更多了"),
        p: !hasMore.value || common_vendor.unref(walletStore).loadingMoreWithdraws,
        q: common_vendor.o(loadMore, "0a")
      }, {
        j: common_vendor.unref(walletStore).error,
        m: common_vendor.unref(walletStore).withdrawItems.length === 0,
        r: common_vendor.p({
          title: "提现记录列表"
        })
      }), {
        s: common_vendor.p({
          title: "提现记录",
          subtitle: "提现记录跟随当前门店加载，并保留分页和下拉刷新能力"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-25b24081"]]);
wx.createPage(MiniProgramPage);
