"use strict";
const common_vendor = require("../common/vendor.js");
require("../stores/index.js");
const stores_merchantSession = require("../stores/merchantSession.js");
const stores_storeContext = require("../stores/storeContext.js");
const stores_boardState = require("../stores/boardState.js");
const stores_merchantOrderState = require("../stores/merchantOrderState.js");
function getStoreId(store) {
  return String((store == null ? void 0 : store.storeId) || (store == null ? void 0 : store.store_id) || (store == null ? void 0 : store.id) || "");
}
function useMerchantOperationContext() {
  const sessionStore = stores_merchantSession.useMerchantSessionStore();
  const storeContextStore = stores_storeContext.useMerchantStoreContextStore();
  const boardStore = stores_boardState.useBoardStateStore();
  const orderStore = stores_merchantOrderState.useMerchantOrderStateStore();
  async function syncStore(store) {
    sessionStore.setCurrentStore(store);
    storeContextStore.setCurrentStore(store);
    const storeId = getStoreId(store);
    boardStore.setStoreId(storeId);
    orderStore.setStoreId(storeId);
    return storeId;
  }
  async function refreshWorkbench(store) {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);
    if (!storeId) {
      return;
    }
    await syncStore(activeStore || null);
    await boardStore.refresh(storeId, storeContextStore.visibleStores.length || sessionStore.visibleStores.length);
    const orderCount = await orderStore.loadTodayOrderCount(storeId);
    const pendingCount = await orderStore.loadTodayPendingCount(storeId);
    const inUseCount = boardStore.rooms.filter((item) => item.roomState.toUpperCase() === "IN_USE").length;
    boardStore.updateOrderCount(orderCount);
    boardStore.updateOverviewPending(pendingCount);
    boardStore.syncRoomCount(boardStore.rooms.length, inUseCount);
  }
  async function refreshBoard(store) {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);
    if (!storeId) {
      return;
    }
    await syncStore(activeStore || null);
    await boardStore.refresh(storeId, storeContextStore.visibleStores.length || sessionStore.visibleStores.length);
    const inUseCount = boardStore.rooms.filter((item) => item.roomState.toUpperCase() === "IN_USE").length;
    boardStore.syncRoomCount(boardStore.rooms.length, inUseCount);
  }
  async function refreshOrders(store) {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);
    if (!storeId) {
      return;
    }
    await syncStore(activeStore || null);
    await orderStore.loadOrders(storeId);
  }
  async function refreshAfterOrderAction(orderNo, roomId) {
    const activeStore = storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);
    if (!storeId) {
      return;
    }
    await refreshWorkbench(activeStore || null);
    if (roomId) {
      await boardStore.loadRoomDetail(roomId);
    } else if (boardStore.selectedRoomId) {
      await boardStore.loadRoomDetail(boardStore.selectedRoomId);
    }
    if (orderNo) {
      await orderStore.loadOrderDetail(orderNo);
    } else if (orderStore.selectedOrderNo) {
      await orderStore.loadOrderDetail(orderStore.selectedOrderNo);
    }
  }
  return {
    currentStoreId: common_vendor.computed(() => getStoreId(storeContextStore.currentStore || sessionStore.currentStore)),
    syncStore,
    refreshWorkbench,
    refreshBoard,
    refreshOrders,
    refreshAfterOrderAction
  };
}
exports.useMerchantOperationContext = useMerchantOperationContext;
