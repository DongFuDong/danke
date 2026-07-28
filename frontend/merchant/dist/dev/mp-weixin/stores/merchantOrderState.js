"use strict";
const common_vendor = require("../common/vendor.js");
const api_merchantOrderApi = require("../api/merchantOrderApi.js");
const api_merchantReservationApi = require("../api/merchantReservationApi.js");
const api_orderPageAdapter = require("../api/orderPageAdapter.js");
const types_mappers = require("../types/mappers.js");
function nowIso() {
  return (/* @__PURE__ */ new Date()).toISOString();
}
function today() {
  const current = /* @__PURE__ */ new Date();
  const year = current.getFullYear();
  const month = `${current.getMonth() + 1}`.padStart(2, "0");
  const day = `${current.getDate()}`.padStart(2, "0");
  return `${year}-${month}-${day}`;
}
function findPendingCount(items) {
  return items.filter((item) => ["待支付", "待使用"].includes(item.statusText)).length;
}
function buildRenewPayload(durationMinutes, roomId) {
  return {
    duration_minutes: durationMinutes,
    duration_seconds: durationMinutes * 60,
    play_time: durationMinutes * 60,
    room_id: roomId || void 0,
    remark: "merchant_order_renew"
  };
}
function buildChangeRoomPayload(targetRoomId) {
  return {
    room_id: targetRoomId,
    target_room_id: targetRoomId,
    targetRoomId,
    remark: "merchant_order_change_room"
  };
}
const useMerchantOrderStateStore = common_vendor.defineStore("merchant-order-state", {
  state: () => ({
    storeId: "",
    filters: api_orderPageAdapter.createMerchantOrderListPageState().filters,
    keyword: "",
    status: "",
    items: [],
    rawItems: [],
    meta: {},
    pendingCount: 0,
    selectedOrderNo: "",
    selectedOrderDetail: null,
    selectedOrderRaw: null,
    loading: false,
    detailLoading: false,
    actionLoading: false,
    error: "",
    detailError: "",
    lastLoadedAt: ""
  }),
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
      this.filters.store_id = storeId || null;
    },
    setStatus(status) {
      this.status = status;
      this.filters.order_status = status || null;
      this.filters.page = 1;
    },
    setKeyword(keyword) {
      this.keyword = keyword;
      this.filters.keyword = keyword || void 0;
      this.filters.page = 1;
    },
    setPage(page) {
      this.filters.page = page;
    },
    resetFilters() {
      this.filters = api_orderPageAdapter.createMerchantOrderListPageState({
        store_id: this.storeId || null
      }).filters;
      this.keyword = "";
      this.status = "";
    },
    async loadOrders(storeId) {
      this.storeId = storeId;
      this.filters.store_id = storeId || null;
      this.loading = true;
      this.error = "";
      try {
        const payload = await api_merchantOrderApi.merchantOrderApi.list({
          ...this.filters,
          store_id: storeId
        });
        this.rawItems = payload.items;
        this.items = payload.items.map((item) => types_mappers.toMerchantOrderCard(item));
        this.meta = payload.meta;
        this.pendingCount = findPendingCount(this.items);
        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : "订单加载失败";
        this.items = [];
        this.rawItems = [];
      } finally {
        this.loading = false;
      }
    },
    async loadTodayPendingCount(storeId) {
      const payload = await api_merchantOrderApi.merchantOrderApi.list({
        store_id: storeId,
        order_status: "PENDING_PAYMENT",
        page: 1,
        page_size: 100,
        date_from: today(),
        date_to: today()
      });
      return payload.meta.total || payload.items.length;
    },
    async loadTodayOrderCount(storeId) {
      const payload = await api_merchantOrderApi.merchantOrderApi.list({
        store_id: storeId,
        page: 1,
        page_size: 100,
        date_from: today(),
        date_to: today()
      });
      return payload.meta.total || payload.items.length;
    },
    async loadOrderDetail(orderNo) {
      this.selectedOrderNo = orderNo;
      this.detailLoading = true;
      this.detailError = "";
      try {
        const detail = await api_merchantOrderApi.merchantOrderApi.detail(orderNo, {
          storeId: this.storeId || void 0
        });
        this.selectedOrderRaw = detail;
        this.selectedOrderDetail = types_mappers.toMerchantOrderDetailView(detail);
      } catch (error) {
        this.detailError = error instanceof Error ? error.message : "订单详情加载失败";
        this.selectedOrderRaw = null;
        this.selectedOrderDetail = null;
      } finally {
        this.detailLoading = false;
      }
    },
    async renewOrder(orderNo, durationMinutes, roomId) {
      this.actionLoading = true;
      try {
        await api_merchantOrderApi.merchantOrderApi.renew(orderNo, buildRenewPayload(durationMinutes, roomId), {
          storeId: this.storeId || void 0
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve()
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async changeRoom(orderNo, targetRoomId) {
      this.actionLoading = true;
      try {
        await api_merchantOrderApi.merchantOrderApi.changeRoom(orderNo, buildChangeRoomPayload(targetRoomId), {
          storeId: this.storeId || void 0
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve()
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async finishOrder(orderNo) {
      this.actionLoading = true;
      try {
        await api_merchantOrderApi.merchantOrderApi.finish(
          orderNo,
          {
            com_close: 1,
            remark: "merchant_order_finish"
          },
          {
            storeId: this.storeId || void 0
          }
        );
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve()
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async cancelReservation(prebookIdOrReservationNo) {
      this.actionLoading = true;
      try {
        await api_merchantReservationApi.merchantReservationApi.cancelReservation(prebookIdOrReservationNo, {}, {
          storeId: this.storeId || void 0
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo ? this.loadOrderDetail(this.selectedOrderNo) : Promise.resolve()
        ]);
      } finally {
        this.actionLoading = false;
      }
    }
  }
});
exports.useMerchantOrderStateStore = useMerchantOrderStateStore;
