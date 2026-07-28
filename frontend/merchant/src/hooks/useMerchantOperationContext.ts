import { computed } from 'vue';
import type { Store } from '@/api';
import { useBoardStateStore, useMerchantOrderStateStore, useMerchantSessionStore, useMerchantStoreContextStore } from '@/stores';

function getStoreId(store?: Store | null): string {
  return String(store?.storeId || store?.store_id || store?.id || '');
}

export function useMerchantOperationContext() {
  const sessionStore = useMerchantSessionStore();
  const storeContextStore = useMerchantStoreContextStore();
  const boardStore = useBoardStateStore();
  const orderStore = useMerchantOrderStateStore();

  async function syncStore(store: Store | null): Promise<string> {
    sessionStore.setCurrentStore(store);
    storeContextStore.setCurrentStore(store);

    const storeId = getStoreId(store);
    boardStore.setStoreId(storeId);
    orderStore.setStoreId(storeId);

    return storeId;
  }

  async function refreshWorkbench(store?: Store | null): Promise<void> {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);

    if (!storeId) {
      return;
    }

    await syncStore(activeStore || null);
    await boardStore.refresh(storeId, storeContextStore.visibleStores.length || sessionStore.visibleStores.length);
    const orderCount = await orderStore.loadTodayOrderCount(storeId);
    const pendingCount = await orderStore.loadTodayPendingCount(storeId);
    const inUseCount = boardStore.rooms.filter((item) => item.roomState.toUpperCase() === 'IN_USE').length;

    boardStore.updateOrderCount(orderCount);
    boardStore.updateOverviewPending(pendingCount);
    boardStore.syncRoomCount(boardStore.rooms.length, inUseCount);
  }

  async function refreshBoard(store?: Store | null): Promise<void> {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);

    if (!storeId) {
      return;
    }

    await syncStore(activeStore || null);
    await boardStore.refresh(storeId, storeContextStore.visibleStores.length || sessionStore.visibleStores.length);
    const inUseCount = boardStore.rooms.filter((item) => item.roomState.toUpperCase() === 'IN_USE').length;
    boardStore.syncRoomCount(boardStore.rooms.length, inUseCount);
  }

  async function refreshOrders(store?: Store | null): Promise<void> {
    const activeStore = store || storeContextStore.currentStore || sessionStore.currentStore;
    const storeId = getStoreId(activeStore);

    if (!storeId) {
      return;
    }

    await syncStore(activeStore || null);
    await orderStore.loadOrders(storeId);
  }

  async function refreshAfterOrderAction(orderNo?: string, roomId?: string): Promise<void> {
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
    currentStoreId: computed(() => getStoreId(storeContextStore.currentStore || sessionStore.currentStore)),
    syncStore,
    refreshWorkbench,
    refreshBoard,
    refreshOrders,
    refreshAfterOrderAction,
  };
}
