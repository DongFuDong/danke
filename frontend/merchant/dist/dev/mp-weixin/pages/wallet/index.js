"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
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
  __name: "index",
  setup(__props) {
    const walletStore = stores_walletState.useWalletStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const latestLedgerRows = common_vendor.computed(() => walletStore.ledgerItems.slice(0, 5));
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function loadWallet() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      walletStore.setStoreId(storeId);
      await walletStore.loadWalletBundle();
    }
    async function refreshWallet(showSuccess = false) {
      try {
        await loadWallet();
        if (showSuccess && !walletStore.error) {
          utils_navigation.showToast("余额信息已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "钱包加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshWallet();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    common_vendor.onShow(() => {
      void refreshWallet();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshWallet(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.wallet")
      }, !common_vendor.unref(hasPagePermission)("page.wallet") ? {
        b: common_vendor.p({
          title: "无法访问钱包",
          description: "当前账号没有查看钱包页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "f0"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(walletStore).balanceText),
        f: common_vendor.t(common_vendor.unref(walletStore).withdrawBalanceText),
        g: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        h: common_vendor.t(common_vendor.unref(walletStore).withdrawMinText),
        i: common_vendor.t(common_vendor.unref(walletStore).withdrawMaxText),
        j: common_vendor.p({
          title: "账户摘要"
        }),
        k: common_vendor.unref(walletStore).loading && latestLedgerRows.value.length === 0
      }, common_vendor.unref(walletStore).loading && latestLedgerRows.value.length === 0 ? {} : latestLedgerRows.value.length === 0 ? {} : {
        m: common_vendor.f(latestLedgerRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.createdAt),
            b: common_vendor.t(item.typeText),
            c: common_vendor.t(item.amountText),
            d: item.id
          };
        })
      }, {
        l: latestLedgerRows.value.length === 0,
        n: common_vendor.p({
          title: "余额流水"
        }),
        o: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_merchantRoutes.MERCHANT_APP_ROUTES).walletWithdraw), "c8"),
        p: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_merchantRoutes.MERCHANT_APP_ROUTES).walletLedger), "e6"),
        q: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_merchantRoutes.MERCHANT_APP_ROUTES).walletWithdrawRecords), "7e")
      }), {
        r: common_vendor.p({
          title: "余额管理"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-9914b066"]]);
wx.createPage(MiniProgramPage);
