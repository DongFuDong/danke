"use strict";
const common_vendor = require("../common/vendor.js");
const utils_storage = require("../utils/storage.js");
const ORDER_QUERY_STORAGE_KEY = "supereggshell-user-order-query";
const defaultState = {
  status: "",
  keyword: "",
  page: 1,
  pageSize: 10,
  recentOrderNos: [],
  detailCacheKey: ""
};
const useOrderQueryStore = common_vendor.defineStore("user-order-query", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(ORDER_QUERY_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setQuery(payload) {
      Object.assign(this, payload);
      this.persist();
    },
    rememberOrder(orderNo) {
      this.recentOrderNos = [orderNo, ...this.recentOrderNos.filter((item) => item !== orderNo)].slice(0, 20);
      this.detailCacheKey = `order:${orderNo}`;
      this.persist();
    },
    reset() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      utils_storage.writeStorage(ORDER_QUERY_STORAGE_KEY, {
        status: this.status,
        keyword: this.keyword,
        page: this.page,
        pageSize: this.pageSize,
        recentOrderNos: this.recentOrderNos,
        detailCacheKey: this.detailCacheKey
      });
    }
  }
});
exports.useOrderQueryStore = useOrderQueryStore;
