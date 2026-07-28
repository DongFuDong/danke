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
  __name: "ledger",
  setup(__props) {
    const walletStore = stores_walletState.useWalletStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const hasMore = common_vendor.computed(() => {
      const totalPages = Number(walletStore.ledgerMeta.total_pages || 0);
      if (!totalPages) {
        return false;
      }
      return walletStore.ledgerPage < totalPages;
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshLedger(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      walletStore.setStoreId(storeId);
      try {
        await Promise.all([walletStore.loadSummary(), walletStore.loadLedgerPage(1)]);
        if (showSuccess) {
          utils_navigation.showToast("余额流水已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "余额流水加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshLedger();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function loadMore() {
      try {
        await walletStore.loadMoreLedger();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "更多流水加载失败");
      }
    }
    function retryLoad() {
      void refreshLedger();
    }
    common_vendor.onShow(() => {
      void refreshLedger();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshLedger(true);
    });
    common_vendor.onReachBottom(() => {
      if (!hasMore.value || walletStore.loading || walletStore.loadingMoreLedger) {
        return;
      }
      void loadMore();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.wallet")
      }, !common_vendor.unref(hasPagePermission)("page.wallet") ? {
        b: common_vendor.p({
          title: "无法访问余额流水",
          description: "当前账号没有查看余额流水页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "ae"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(walletStore).balanceText),
        f: common_vendor.t(common_vendor.unref(walletStore).withdrawBalanceText),
        g: common_vendor.p({
          title: "流水摘要",
          subtitle: common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        }),
        h: common_vendor.unref(walletStore).loading
      }, common_vendor.unref(walletStore).loading ? {} : common_vendor.unref(walletStore).error ? {
        j: common_vendor.t(common_vendor.unref(walletStore).error),
        k: common_vendor.o(retryLoad, "8e")
      } : common_vendor.unref(walletStore).ledgerItems.length === 0 ? {} : {
        m: common_vendor.f(common_vendor.unref(walletStore).ledgerItems, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.typeText),
            b: common_vendor.t(item.amountText),
            c: common_vendor.t(item.remark || "无备注"),
            d: common_vendor.t(item.createdAt),
            e: item.id
          };
        }),
        n: common_vendor.t(common_vendor.unref(walletStore).loadingMoreLedger ? "加载中..." : hasMore.value ? "加载更多" : "没有更多了"),
        o: !hasMore.value || common_vendor.unref(walletStore).loadingMoreLedger,
        p: common_vendor.o(loadMore, "93")
      }, {
        i: common_vendor.unref(walletStore).error,
        l: common_vendor.unref(walletStore).ledgerItems.length === 0,
        q: common_vendor.p({
          title: "余额流水列表"
        })
      }), {
        r: common_vendor.p({
          title: "余额流水",
          subtitle: "余额流水统一消费 WalletFlowItem DTO，并跟随当前门店刷新"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-2a86689e"]]);
wx.createPage(MiniProgramPage);
