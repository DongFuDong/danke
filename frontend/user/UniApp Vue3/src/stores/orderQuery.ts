import { defineStore } from 'pinia';
import { readStorage, writeStorage } from '@/utils/storage';

const ORDER_QUERY_STORAGE_KEY = 'supereggshell-user-order-query';

interface OrderQueryState {
  status: string;
  keyword: string;
  page: number;
  pageSize: number;
  recentOrderNos: string[];
  detailCacheKey: string;
}

const defaultState: OrderQueryState = {
  status: '',
  keyword: '',
  page: 1,
  pageSize: 10,
  recentOrderNos: [],
  detailCacheKey: '',
};

export const useOrderQueryStore = defineStore('user-order-query', {
  state: (): OrderQueryState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<OrderQueryState>(ORDER_QUERY_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setQuery(payload: Partial<OrderQueryState>) {
      Object.assign(this, payload);
      this.persist();
    },
    rememberOrder(orderNo: string) {
      this.recentOrderNos = [orderNo, ...this.recentOrderNos.filter((item) => item !== orderNo)].slice(0, 20);
      this.detailCacheKey = `order:${orderNo}`;
      this.persist();
    },
    reset() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      writeStorage(ORDER_QUERY_STORAGE_KEY, {
        status: this.status,
        keyword: this.keyword,
        page: this.page,
        pageSize: this.pageSize,
        recentOrderNos: this.recentOrderNos,
        detailCacheKey: this.detailCacheKey,
      });
    },
  },
});
