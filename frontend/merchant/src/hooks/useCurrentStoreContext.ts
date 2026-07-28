import { computed } from 'vue';
import { useMerchantSessionStore, useMerchantStoreContextStore } from '@/stores';
import { toCurrentStoreContext } from '@/types';

export function useCurrentStoreContext() {
  const sessionStore = useMerchantSessionStore();
  const storeContextStore = useMerchantStoreContextStore();
  const activeStore = computed(() => storeContextStore.currentStore || sessionStore.currentStore || null);
  const activeVisibleStores = computed(() =>
    storeContextStore.visibleStores.length > 0 ? storeContextStore.visibleStores : sessionStore.visibleStores,
  );

  return {
    currentStore: activeStore,
    visibleStores: activeVisibleStores,
    currentStoreSummary: computed(() => toCurrentStoreContext(activeStore.value, activeVisibleStores.value.length)),
  };
}
