import { defineStore } from 'pinia';
import { walletApi } from '@/api';
import type { WalletFlowItem } from '@/types';
import { toWalletFlowItem } from '@/types';
import type { PaginationMeta } from '@/api/types/common';

interface WalletState {
  storeId: string;
  balanceText: string;
  withdrawBalanceText: string;
  withdrawMinText: string;
  withdrawMaxText: string;
  ledgerItems: WalletFlowItem[];
  withdrawItems: WalletFlowItem[];
  ledgerMeta: PaginationMeta;
  withdrawMeta: PaginationMeta;
  ledgerPage: number;
  withdrawPage: number;
  ledgerPageSize: number;
  withdrawPageSize: number;
  loading: boolean;
  submitting: boolean;
  loadingMoreLedger: boolean;
  loadingMoreWithdraws: boolean;
  error: string;
}

function formatMoney(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value.toFixed(2);
  }
  if (typeof value === 'string' && value.trim() !== '') {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric.toFixed(2) : value;
  }
  return '0.00';
}

export const useWalletStateStore = defineStore('merchant-wallet-state', {
  state: (): WalletState => ({
    storeId: '',
    balanceText: '0.00',
    withdrawBalanceText: '0.00',
    withdrawMinText: '0.00',
    withdrawMaxText: '0.00',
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
    error: '',
  }),
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
    },
    setLedgerPage(page: number) {
      this.ledgerPage = page;
    },
    setWithdrawPage(page: number) {
      this.withdrawPage = page;
    },
    resetPages() {
      this.ledgerPage = 1;
      this.withdrawPage = 1;
    },
    async loadSummary(): Promise<void> {
      const summary = await walletApi.getWalletSummary({}, {
        storeId: this.storeId || undefined,
      });

      this.balanceText = formatMoney(summary.balance);
      this.withdrawBalanceText = formatMoney(summary.withdrawBalance);
      this.withdrawMinText = formatMoney(summary.config?.withdrawMinMoney);
      this.withdrawMaxText = formatMoney(summary.config?.withdrawMaxMoney);
    },
    async loadLedgerPage(page = this.ledgerPage, append = false): Promise<void> {
      const result = await walletApi.listLedger(
        { page, page_size: this.ledgerPageSize },
        { storeId: this.storeId || undefined },
      );

      this.ledgerPage = page;
      this.ledgerMeta = result.meta || {};
      const items = result.items.map((item) => toWalletFlowItem(item));
      this.ledgerItems = append ? [...this.ledgerItems, ...items] : items;
      this.error = '';
    },
    async loadWithdrawPage(page = this.withdrawPage, append = false): Promise<void> {
      const result = await walletApi.listWithdrawRequests(
        { page, page_size: this.withdrawPageSize },
        { storeId: this.storeId || undefined },
      );

      this.withdrawPage = page;
      this.withdrawMeta = result.meta || {};
      const items = result.items.map((item) =>
        toWalletFlowItem({
          ...item,
          type: `提现 ${String(item.status || '')}`,
          amount: item.amount ?? item.money ?? 0,
        }),
      );
      this.withdrawItems = append ? [...this.withdrawItems, ...items] : items;
      this.error = '';
    },
    async loadWalletBundle(): Promise<void> {
      const shouldKeepSummary =
        this.balanceText !== '0.00'
        || this.withdrawBalanceText !== '0.00'
        || this.ledgerItems.length > 0
        || this.withdrawItems.length > 0;
      this.loading = true;
      this.error = '';
      try {
        this.resetPages();
        await Promise.all([
          this.loadSummary(),
          this.loadLedgerPage(1),
          this.loadWithdrawPage(1),
        ]);
      } catch (error) {
        this.error = error instanceof Error ? error.message : '钱包加载失败';
        if (!shouldKeepSummary) {
          this.ledgerItems = [];
          this.withdrawItems = [];
          this.ledgerMeta = {};
          this.withdrawMeta = {};
          this.balanceText = '0.00';
          this.withdrawBalanceText = '0.00';
        }
      } finally {
        this.loading = false;
      }
    },
    async loadMoreLedger(): Promise<void> {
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
    async loadMoreWithdraws(): Promise<void> {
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
    async submitWithdraw(payload: Record<string, unknown>): Promise<void> {
      this.submitting = true;
      try {
        await walletApi.createWithdrawRequest(payload, {
          storeId: this.storeId || undefined,
        });
        await this.loadWalletBundle();
      } finally {
        this.submitting = false;
      }
    },
  },
});
