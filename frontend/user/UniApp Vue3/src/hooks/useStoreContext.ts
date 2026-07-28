import { computed } from 'vue';
import { useStoreContextStore } from '@/stores';

export function useStoreContext() {
  const storeContextStore = useStoreContextStore();

  return {
    currentStore: computed(() => storeContextStore.currentStore),
    currentStoreId: computed(() => storeContextStore.currentStoreId),
    currentStoreName: computed(() => storeContextStore.currentStoreName),
    recentStoreIds: computed(() => storeContextStore.recentStoreIds),
  };
}
