"use strict";
const common_vendor = require("../common/vendor.js");
const api_walletApi = require("../api/walletApi.js");
const types_mappers = require("../types/mappers.js");
function formatMoney(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return value.toFixed(2);
  }
  if (typeof value === "string" && value.trim() !== "") {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric.toFixed(2) : value;
  }
  return "0.00";
}
const useWalletStateStore = common_vendor.defineStore("merchant-wallet-state", {
  state: () => ({
    storeId: "",
    balanceText: "0.00",
    withdrawBalanceText: "0.00",
    withdrawMinText: "0.00",
    withdrawMaxText: "0.00",
    ledgerItems: [],
    withdrawItems: [],
    ledgerMeta: {},
    withdrawMeta: {},
    ledgerPage: 1,
    withdrawPage: 1,
    ledgerPageSize: 20,
    withdrawPageSize: 20,
    loading: false,
    submitting: false,
    loadingMoreLedger: false,
    loadingMoreWithdraws: false,
    error: ""
  }),
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
    },
    setLedgerPage(page) {
      this.ledgerPage = page;
    },
    setWithdrawPage(page) {
      this.withdrawPage = page;
    },
    resetPages() {
      this.ledgerPage = 1;
      this.withdrawPage = 1;
    },
    async loadSummary() {
      var _a, _b;
      const summary = await api_walletApi.walletApi.getWalletSummary({}, {
        storeId: this.storeId || void 0
      });
      this.balanceText = formatMoney(summary.balance);
      this.withdrawBalanceText = formatMoney(summary.withdrawBalance);
      this.withdrawMinText = formatMoney((_a = summary.config) == null ? void 0 : _a.withdrawMinMoney);
      this.withdrawMaxText = formatMoney((_b = summary.config) == null ? void 0 : _b.withdrawMaxMoney);
    },
    async loadLedgerPage(page = this.ledgerPage, append = false) {
      const result = await api_walletApi.walletApi.listLedger(
        { page, page_size: this.ledgerPageSize },
        { storeId: this.storeId || void 0 }
      );
      this.ledgerPage = page;
      this.ledgerMeta = result.meta || {};
      const items = result.items.map((item) => types_mappers.toWalletFlowItem(item));
      this.ledgerItems = append ? [...this.ledgerItems, ...items] : items;
    },
    async loadWithdrawPage(page = this.withdrawPage, append = false) {
      const result = await api_walletApi.walletApi.listWithdrawRequests(
        { page, page_size: this.withdrawPageSize },
        { storeId: this.storeId || void 0 }
      );
      this.withdrawPage = page;
      this.withdrawMeta = result.meta || {};
      const items = result.items.map(
        (item) => types_mappers.toWalletFlowItem({
          ...item,
          type: `提现 ${String(item.status || "")}`,
          amount: item.amount ?? item.money ?? 0
        })
      );
      this.withdrawItems = append ? [...this.withdrawItems, ...items] : items;
    },
    async loadWalletBundle() {
      this.loading = true;
      this.error = "";
      try {
        this.resetPages();
        await Promise.all([
          this.loadSummary(),
          this.loadLedgerPage(1),
          this.loadWithdrawPage(1)
        ]);
      } catch (error) {
        this.error = error instanceof Error ? error.message : "钱包加载失败";
      } finally {
        this.loading = false;
      }
    },
    async loadMoreLedger() {
      const nextPage = Number(this.ledgerMeta.current_page || this.ledgerPage || 1) + 1;
      const totalPages = Number(this.ledgerMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }
      this.loadingMoreLedger = true;
      try {
        await this.loadLedgerPage(nextPage, true);
      } finally {
        this.loadingMoreLedger = false;
      }
    },
    async loadMoreWithdraws() {
      const nextPage = Number(this.withdrawMeta.current_page || this.withdrawPage || 1) + 1;
      const totalPages = Number(this.withdrawMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }
      this.loadingMoreWithdraws = true;
      try {
        await this.loadWithdrawPage(nextPage, true);
      } finally {
        this.loadingMoreWithdraws = false;
      }
    },
    async submitWithdraw(payload) {
      this.submitting = true;
      try {
        await api_walletApi.walletApi.createWithdrawRequest(payload, {
          storeId: this.storeId || void 0
        });
        await this.loadWalletBundle();
      } finally {
        this.submitting = false;
      }
    }
  }
});
exports.useWalletStateStore = useWalletStateStore;
