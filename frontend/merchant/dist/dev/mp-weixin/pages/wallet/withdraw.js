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
  __name: "withdraw",
  setup(__props) {
    const walletStore = stores_walletState.useWalletStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const form = common_vendor.reactive({
      amount: "",
      remark: ""
    });
    const withdrawMin = common_vendor.computed(() => Number(walletStore.withdrawMinText || "0"));
    const withdrawMax = common_vendor.computed(() => Number(walletStore.withdrawMaxText || "0"));
    const withdrawBalance = common_vendor.computed(() => Number(walletStore.withdrawBalanceText || "0"));
    const canSubmit = common_vendor.computed(
      () => hasActionPermission("finance.withdraw.create") || hasActionPermission("wallet.withdraw.create") || hasActionPermission("store.update")
    );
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
          utils_navigation.showToast("提现信息已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "钱包信息加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function submitWithdraw() {
      const amount = Number(form.amount);
      if (!Number.isFinite(amount) || amount <= 0) {
        utils_navigation.showToast("请输入有效提现金额");
        return;
      }
      if (withdrawMin.value > 0 && amount < withdrawMin.value) {
        utils_navigation.showToast(`单笔提现金额至少 ¥${walletStore.withdrawMinText}`);
        return;
      }
      if (withdrawMax.value > 0 && amount > withdrawMax.value) {
        utils_navigation.showToast(`单笔提现金额最多为 ¥${walletStore.withdrawMaxText}`);
        return;
      }
      if (withdrawBalance.value > 0 && amount > withdrawBalance.value) {
        utils_navigation.showToast("提现金额不能超过当前可提现余额");
        return;
      }
      try {
        await walletStore.submitWithdraw({
          amount,
          money: amount,
          remark: form.remark,
          store_id: currentStoreSummary.value.storeId
        });
        utils_navigation.showToast("提现申请已提交");
        form.amount = "";
        form.remark = "";
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "提现申请失败");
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
          title: "无法访问提现申请",
          description: "当前账号没有查看提现页面的权限。"
        })
      } : {
        c: common_vendor.o(handleSelectStore, "4a"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(common_vendor.unref(walletStore).withdrawBalanceText),
        f: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        g: common_vendor.t(common_vendor.unref(walletStore).withdrawMinText),
        h: common_vendor.t(common_vendor.unref(walletStore).withdrawMaxText),
        i: form.amount,
        j: common_vendor.o(($event) => form.amount = $event.detail.value, "e2"),
        k: form.remark,
        l: common_vendor.o(($event) => form.remark = $event.detail.value, "60"),
        m: common_vendor.unref(walletStore).submitting || !canSubmit.value,
        n: common_vendor.o(submitWithdraw, "2f"),
        o: common_vendor.p({
          title: "提交提现"
        })
      }, {
        p: common_vendor.p({
          title: "提现申请"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-ad113cb7"]]);
wx.createPage(MiniProgramPage);
